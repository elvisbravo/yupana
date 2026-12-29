<?php

namespace App\Controllers;

class ApiFacturacion extends BaseController
{
    private const MESES = [
        '01' => 'ENERO', '02' => 'FEBRERO', '03' => 'MARZO', '04' => 'ABRIL',
        '05' => 'MAYO', '06' => 'JUNIO', '07' => 'JULIO', '08' => 'AGOSTO',
        '09' => 'SETIEMBRE', '10' => 'OCTUBRE', '11' => 'NOVIEMBRE', '12' => 'DICIEMBRE',
    ];

    public function configuracion()
    {
        $db = \Config\Database::connect();
        $cfg = $db->table('configuracion_facturacion_automatica')->where('id', 1)->get()->getRow();

        if (!$cfg) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Configuración no encontrada.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'activo' => (bool) $cfg->activo,
            'dias_generacion' => array_map('intval', explode(',', $cfg->dias_generacion)),
            'hora_generacion' => $cfg->hora_generacion,
            'sede_id' => (int) $cfg->sede_id,
            'tipo_comprobante_id' => (int) $cfg->tipo_comprobante_id,
            'moneda' => $cfg->moneda,
            'tasa_igv' => (float) $cfg->tasa_igv,
            'ultimo_periodo_generado' => $cfg->ultimo_periodo_generado,
            'ultima_ejecucion' => $cfg->ultima_ejecucion,
        ]);
    }

    public function generar()
    {
        // Generar decenas de comprobantes con PDF (y su envío) supera el tiempo normal de una petición.
        set_time_limit(0);
        ignore_user_abort(true);

        $db = \Config\Database::connect();
        $body = $this->request->getJSON(true) ?? [];
        $hoy = (new \DateTime('now', new \DateTimeZone('America/Lima')))->format('Y-m-d');
        $periodo = $body['periodo'] ?? (new \DateTime('now', new \DateTimeZone('America/Lima')))->format('Y-m');

        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'El período debe tener el formato YYYY-MM.',
            ]);
        }

        $cfg = $db->table('configuracion_facturacion_automatica')->where('id', 1)->get()->getRow();
        if (!$cfg || !$cfg->activo) {
            return $this->response->setStatusCode(409)->setJSON([
                'success' => false,
                'message' => 'La facturación automática no está activa.',
            ]);
        }

        $tipo = $db->table('tipos_comprobante')->where('id', $cfg->tipo_comprobante_id)->get()->getRow();
        if (!$tipo) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => 'El tipo de comprobante configurado ya no existe.',
            ]);
        }

        $sede = $db->table('sedes')->where('id', $cfg->sede_id)->get()->getRow();
        $tipoEnvio = $sede->tipo_envio ?? 'prueba';

        // enviar_sunat=false: solo crea los comprobantes; el envío se hace luego por tandas (enviar-pendientes).
        $enviarSunat = filter_var($body['enviar_sunat'] ?? true, FILTER_VALIDATE_BOOLEAN);

        // La tarifa se evalúa al fin del período: se factura a los clientes cuya tarifa empieza dentro del mes.
        // tarifa_vigente_al=inicio vuelve a la regla anterior (vigente el día 1).
        $tarifaAlInicio = ($body['tarifa_vigente_al'] ?? 'fin') === 'inicio';
        $periodoInicio = $tarifaAlInicio ? $periodo . '-01' : date('Y-m-t', strtotime($periodo . '-01'));

        // Fecha de emisión: el día configurado del período (no el día en que se ejecuta), o fecha_emision explícita.
        $fechaEmision = (string) ($body['fecha_emision'] ?? $this->fechaEmisionDelPeriodo((string) $cfg->dias_generacion, $periodo, $hoy));
        if (!\DateTime::createFromFormat('Y-m-d', $fechaEmision) || substr($fechaEmision, 0, 7) !== $periodo) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'codigo' => 'FECHA_INVALIDA',
                'message' => "La fecha de emisión ({$fechaEmision}) debe ser un día del período {$periodo}.",
            ]);
        }

        // SUNAT: la factura se informa dentro de los 3 días calendario siguientes a su emisión (boleta: 7).
        $diasPlazo = $tipo->codigo === '03' ? 7 : 3;
        $fechaMinima = (new \DateTime($hoy))->modify("-{$diasPlazo} days")->format('Y-m-d');
        if ($fechaEmision > $hoy) {
            return $this->response->setStatusCode(409)->setJSON([
                'success' => false,
                'codigo' => 'FECHA_FUTURA',
                'message' => "La fecha de emisión configurada para {$periodo} ({$fechaEmision}) aún no llega.",
            ]);
        }
        if ($fechaEmision < $fechaMinima) {
            return $this->response->setStatusCode(409)->setJSON([
                'success' => false,
                'codigo' => 'FUERA_DE_PLAZO',
                'message' => "La fecha de emisión {$fechaEmision} está fuera del plazo de SUNAT ({$diasPlazo} días): ya no se puede emitir con esa fecha.",
            ]);
        }

        // Clientes activos con una tarifa mensual vigente a nivel de cliente (servicio_contratado_id IS NULL)
        // para el periodo que se está facturando (no necesariamente la más reciente creada).
        $clientes = $db->query("
            SELECT DISTINCT c.id, c.ruc, c.razon_social, tm.monto
            FROM clientes c
            JOIN tarifas_mensuales tm ON tm.cliente_id = c.id
                AND tm.servicio_contratado_id IS NULL
                AND tm.activo = 1
                AND tm.fecha_inicio = (
                    SELECT MAX(tm2.fecha_inicio)
                    FROM tarifas_mensuales tm2
                    WHERE tm2.cliente_id = c.id AND tm2.servicio_contratado_id IS NULL AND tm2.activo = 1
                        AND tm2.fecha_inicio <= ?
                        AND (tm2.fecha_fin IS NULL OR tm2.fecha_fin >= ?)
                )
            WHERE c.estado = 'activo'
            ORDER BY c.razon_social
        ", [$periodoInicio, $periodoInicio])->getResult();

        $excluidosIds = array_column(
            $db->query('SELECT cliente_id FROM facturacion_automatica_exclusiones')->getResultArray(),
            'cliente_id'
        );

        $generados = [];
        $omitidos = [];

        foreach ($clientes as $cliente) {
            if (in_array($cliente->id, $excluidosIds)) {
                $omitidos[] = [
                    'cliente_id' => $cliente->id,
                    'razon_social' => $cliente->razon_social,
                    'motivo' => 'Cliente excluido de facturación automática.',
                ];
                continue;
            }

            if ($tipo->requiere_ruc && empty($cliente->ruc)) {
                $omitidos[] = [
                    'cliente_id' => $cliente->id,
                    'razon_social' => $cliente->razon_social,
                    'motivo' => 'El cliente no tiene RUC y el tipo de comprobante lo requiere.',
                ];
                continue;
            }

            $yaExiste = $db->query("
                SELECT id FROM comprobantes_emitidos
                WHERE cliente_id = ? AND periodo = ? AND origen = 'cron' AND estado_sunat != 'anulado'
                    AND tipo_envio_sunat = ?
                LIMIT 1
            ", [$cliente->id, $periodo, $tipoEnvio])->getRow();
            if ($yaExiste) {
                $omitidos[] = [
                    'cliente_id' => $cliente->id,
                    'razon_social' => $cliente->razon_social,
                    'motivo' => 'Ya existe un comprobante generado por cron para este período.',
                ];
                continue;
            }

            $monto = (float) $cliente->monto;
            if ($monto <= 0) {
                $omitidos[] = [
                    'cliente_id' => $cliente->id,
                    'razon_social' => $cliente->razon_social,
                    'motivo' => 'El cliente no tiene un monto mensual vigente configurado.',
                ];
                continue;
            }

            $mesAnio = (self::MESES[substr($periodo, 5, 2)] ?? substr($periodo, 5, 2)) . ' ' . substr($periodo, 0, 4);

            $items = [[
                'codigo' => 'P001',
                'descripcion' => "SERVICIO DE ASESORIA CONTABLE EXTERNA MES DE {$mesAnio}",
                'unidad' => 'ZZ',
                'cantidad' => 1,
                'precio_unitario' => $monto,
                // Con IGV 0 el servicio es exonerado (20); con una tasa de IGV es gravado (10).
                'tipo_afectacion' => (float) $cfg->tasa_igv > 0 ? '10' : '20',
                'total' => $monto,
            ]];
            $subtotal = $monto;

            $igv = round($subtotal * ((float) $cfg->tasa_igv / 100), 2);
            $total = round($subtotal + $igv, 2);

            $db->transStart();

            $correlativo = $db->query("
                SELECT * FROM correlativos
                WHERE sede_id = ? AND tipo_comprobante_id = ? AND activo = 1 AND tipo_envio = ?
                ORDER BY serie ASC LIMIT 1 FOR UPDATE
            ", [$cfg->sede_id, $cfg->tipo_comprobante_id, $tipoEnvio])->getRow();

            if (!$correlativo) {
                $db->transComplete();
                $omitidos[] = [
                    'cliente_id' => $cliente->id,
                    'razon_social' => $cliente->razon_social,
                    'motivo' => "No hay un correlativo activo configurado para la sede/tipo seleccionados en el ambiente {$tipoEnvio}.",
                ];
                continue;
            }

            $numero = (int) $correlativo->correlativo_actual;
            $db->query('UPDATE correlativos SET correlativo_actual = correlativo_actual + 1 WHERE id = ?', [$correlativo->id]);

            $db->table('comprobantes_emitidos')->insert([
                'cliente_id' => $cliente->id,
                'sede_id' => $cfg->sede_id,
                'tipo_comprobante_id' => $cfg->tipo_comprobante_id,
                'serie' => $correlativo->serie,
                'numero' => str_pad((string) $numero, 8, '0', STR_PAD_LEFT),
                'fecha_emision' => $fechaEmision,
                'fecha_vencimiento' => $fechaEmision,
                'forma_pago' => 'CONTADO',
                'periodo' => $periodo,
                'moneda' => $cfg->moneda,
                'subtotal' => round($subtotal, 2),
                'igv' => $igv,
                'total' => $total,
                'detalle' => json_encode($items),
                'estado_sunat' => 'pendiente',
                'estado_pago' => 'no_pagado',
                'origen' => 'cron',
                'usuario_id' => null,
                'tipo_envio_sunat' => $tipoEnvio,
                // Los comprobantes de prueba no deben llegar a clientes reales por WhatsApp.
                'enviado_whatsapp' => $tipoEnvio === 'produccion' ? 'NO' : 'PRUEBA',
            ]);

            $comprobanteId = $db->insertID();

            $db->transComplete();

            if ($db->transStatus() === false) {
                $omitidos[] = [
                    'cliente_id' => $cliente->id,
                    'razon_social' => $cliente->razon_social,
                    'motivo' => 'No se pudo generar el comprobante (posible número duplicado); revisar correlativos.',
                ];
                continue;
            }

            $envio = $enviarSunat
                ? (new \App\Libraries\SunatClient())->enviar($comprobanteId)
                : ['estado_sunat' => 'pendiente', 'mensaje' => 'Envío a SUNAT omitido (enviar_sunat=false).'];
            (new \App\Libraries\ComprobantePdf())->generar($comprobanteId);

            $generados[] = [
                'cliente_id' => $cliente->id,
                'razon_social' => $cliente->razon_social,
                'serie' => $correlativo->serie,
                'numero' => str_pad((string) $numero, 8, '0', STR_PAD_LEFT),
                'total' => $total,
                'estado_sunat' => $envio['estado_sunat'] ?? 'pendiente',
                'sunat_mensaje' => $envio['mensaje'] ?? null,
            ];
        }

        $actualizacion = ['ultima_ejecucion' => date('Y-m-d H:i:s')];
        if (!$cfg->ultimo_periodo_generado || $periodo > $cfg->ultimo_periodo_generado) {
            $actualizacion['ultimo_periodo_generado'] = $periodo;
        }
        $db->table('configuracion_facturacion_automatica')->where('id', 1)->update($actualizacion);

        return $this->response->setJSON([
            'success' => true,
            'periodo' => $periodo,
            'fecha_emision' => $fechaEmision,
            'generados' => count($generados),
            'omitidos' => count($omitidos),
            'detalle_generados' => $generados,
            'detalle_omitidos' => $omitidos,
        ]);
    }

    /**
     * Envía a SUNAT los comprobantes pendientes del ambiente de la sede, por tandas (limite, por defecto 20).
     * Solo toma los que aún están dentro del plazo de SUNAT (3 días facturas y notas, 7 boletas).
     * Se puede llamar varias veces: cada llamada continúa con los que quedan.
     */
    public function enviarPendientes()
    {
        set_time_limit(0);
        ignore_user_abort(true);

        $db = \Config\Database::connect();
        $body = $this->request->getJSON(true) ?? [];
        $limite = max(1, min(50, (int) ($body['limite'] ?? 20)));
        $hoy = (new \DateTime('now', new \DateTimeZone('America/Lima')))->format('Y-m-d');

        $cfg = $db->table('configuracion_facturacion_automatica')->where('id', 1)->get()->getRow();
        $sede = $cfg ? $db->table('sedes')->where('id', $cfg->sede_id)->get()->getRow() : null;
        $tipoEnvio = $sede->tipo_envio ?? 'prueba';

        $condicion = "
            FROM comprobantes_emitidos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id
            WHERE c.estado_sunat = 'pendiente' AND c.tipo_envio_sunat = ?
              AND tc.codigo IN ('01', '03', '07')
              AND c.fecha_emision <= ?
              AND c.fecha_emision >= DATE_SUB(?, INTERVAL IF(tc.codigo = '03', 7, 3) DAY)
        ";
        $params = [$tipoEnvio, $hoy, $hoy];

        $ids = array_column($db->query("SELECT c.id {$condicion} ORDER BY c.id LIMIT {$limite}", $params)->getResultArray(), 'id');

        $conteo = ['aceptado' => 0, 'rechazado' => 0, 'pendiente' => 0];
        $detalle = [];
        foreach ($ids as $id) {
            $r = (new \App\Libraries\SunatClient())->enviar((int) $id);
            $estado = $r['estado_sunat'] ?? 'pendiente';
            $clave = in_array($estado, ['aceptado', 'rechazado'], true) ? $estado : 'pendiente';
            $conteo[$clave]++;
            $c = $db->query('SELECT serie, numero FROM comprobantes_emitidos WHERE id = ?', [$id])->getRow();
            $detalle[] = [
                'id' => (int) $id,
                'comprobante' => $c ? numero_comprobante($c->serie, $c->numero) : (string) $id,
                'estado_sunat' => $estado,
                'mensaje' => $r['mensaje'] ?? null,
            ];
        }

        $restantes = (int) $db->query("SELECT COUNT(*) AS n {$condicion}", $params)->getRow()->n;

        return $this->response->setJSON([
            'success' => true,
            'ambiente' => $tipoEnvio,
            'enviados' => count($ids),
            'aceptados' => $conteo['aceptado'],
            'rechazados' => $conteo['rechazado'],
            'sin_respuesta' => $conteo['pendiente'],
            'restantes' => $restantes,
            'detalle' => $detalle,
        ]);
    }

    /**
     * Fecha de emisión de un período: el día configurado de ese mes (ajustado al último día si el mes es más corto).
     * Con varios días configurados, el más reciente que ya llegó; si ninguno llegó, el primero.
     */
    private function fechaEmisionDelPeriodo(string $diasConfigurados, string $periodo, string $hoy): string
    {
        $ultimoDia = (int) date('t', strtotime($periodo . '-01'));
        $dias = array_filter(array_map('intval', explode(',', $diasConfigurados)), fn ($d) => $d >= 1 && $d <= 31);
        if (!$dias) {
            $dias = [1];
        }

        $fechas = array_values(array_unique(array_map(
            fn ($d) => sprintf('%s-%02d', $periodo, min($d, $ultimoDia)),
            $dias
        )));
        sort($fechas);

        $alcanzadas = array_filter($fechas, fn ($f) => $f <= $hoy);

        return $alcanzadas ? max($alcanzadas) : $fechas[0];
    }

    public function pendientesWhatsapp()
    {
        $db = \Config\Database::connect();

        $rows = $db->query("
            SELECT
                c.id, c.serie, c.numero, c.fecha_emision, c.moneda, c.total,
                c.estado_sunat, c.pdf_url,
                cl.id AS cliente_id, cl.ruc AS cliente_ruc,
                cl.razon_social AS cliente_razon_social, cl.telefono AS cliente_telefono
            FROM comprobantes_emitidos c
            LEFT JOIN clientes cl ON cl.id = c.cliente_id
            WHERE c.enviado_whatsapp = 'NO'
              AND c.estado_sunat = 'aceptado' -- solo comprobantes ya aceptados por SUNAT
            ORDER BY c.fecha_emision ASC, c.id ASC
        ")->getResult();

        // El bot descarga el PDF sin sesión: enlace firmado que vence en un día (cada consulta trae uno nuevo).
        foreach ($rows as $r) {
            $r->pdf_url = \App\Libraries\ArchivosComprobante::firmar($r->pdf_url, 86400);
        }

        return $this->response->setJSON([
            'success' => true,
            'total' => count($rows),
            'data' => $rows,
        ]);
    }

    public function marcarEnviadoWhatsapp($id)
    {
        $db = \Config\Database::connect();
        $body = $this->request->getJSON(true) ?? [];
        $valor = strtoupper(trim($body['enviado_whatsapp'] ?? ''));

        if (!in_array($valor, ['SI', 'NO'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => "El campo enviado_whatsapp debe ser 'SI' o 'NO'.",
            ]);
        }

        $comprobante = $db->table('comprobantes_emitidos')->where('id', $id)->get()->getRow();
        if (!$comprobante) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Comprobante no encontrado.',
            ]);
        }

        $db->table('comprobantes_emitidos')->where('id', $id)->update(['enviado_whatsapp' => $valor]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Estado de envío por WhatsApp actualizado.',
            'id' => (int) $id,
            'enviado_whatsapp' => $valor,
        ]);
    }

    public function registrarMensajeWhatsapp()
    {
        $db = \Config\Database::connect();
        $body = $this->request->getJSON(true) ?? [];

        $facturaId = (int) ($body['factura_id'] ?? 0);
        $clienteId = (int) ($body['cliente_id'] ?? 0);
        $telefono = trim((string) ($body['cliente_telefono'] ?? ''));
        $mensaje = trim((string) ($body['mensaje'] ?? ''));
        $enviado = trim((string) ($body['enviado'] ?? ''));

        if ($facturaId <= 0 || $clienteId <= 0 || $telefono === '' || $mensaje === '' || $enviado === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'factura_id, cliente_id, cliente_telefono, mensaje y enviado son obligatorios.',
            ]);
        }

        if (strlen($telefono) > 15) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'cliente_telefono no debe superar los 15 caracteres.',
            ]);
        }

        if (strlen($enviado) > 20) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'enviado no debe superar los 20 caracteres.',
            ]);
        }

        $insert = [
            'factura_id' => $facturaId,
            'cliente_id' => $clienteId,
            'cliente_telefono' => $telefono,
            'mensaje' => $mensaje,
            'enviado' => $enviado,
            'fecha_envio' => $body['fecha_envio'] ?? date('Y-m-d H:i:s'),
        ];

        $db->table('facturas_mensajes_whatsapp')->insert($insert);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Registro de mensaje de WhatsApp guardado correctamente.',
            'id' => $db->insertID(),
        ]);
    }
}
