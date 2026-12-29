<?php

namespace App\Controllers;

use App\Models\CarteraModel;

class Comprobantes extends BaseController
{
    public function index()
    {
        return redirect()->to('/comprobantes/ventas');
    }

    public function ventas()
    {
        $db = \Config\Database::connect();
        $data['tipos'] = $db->query("SELECT id, nombre, abreviatura FROM tipos_comprobante WHERE activo = 1 ORDER BY id")->getResult();
        // Solo los comprobantes del ambiente (prueba/produccion) de la sede configurada.
        $ambiente = $this->ambienteSunat();
        $data['ambiente'] = $ambiente;
        $data['anios'] = $db->query("SELECT DISTINCT YEAR(fecha_emision) as anio FROM comprobantes_emitidos WHERE tipo_envio_sunat = ? ORDER BY anio DESC", [$ambiente])->getResult();
        $data['periodos'] = $db->query("SELECT DISTINCT periodo FROM comprobantes_emitidos WHERE periodo IS NOT NULL AND tipo_envio_sunat = ? ORDER BY periodo DESC", [$ambiente])->getResult();

        // Por defecto se muestra el período y el año actuales (hora de Lima), aunque aún no tengan comprobantes.
        $ahora = new \DateTime('now', new \DateTimeZone('America/Lima'));
        $data['periodoActual'] = $ahora->format('Y-m');
        $data['anioActual'] = (int) $ahora->format('Y');
        if (!in_array($data['periodoActual'], array_column($data['periodos'], 'periodo'), true)) {
            array_unshift($data['periodos'], (object) ['periodo' => $data['periodoActual']]);
        }
        if (!in_array($data['anioActual'], array_map('intval', array_column($data['anios'], 'anio')), true)) {
            array_unshift($data['anios'], (object) ['anio' => $data['anioActual']]);
        }
        return view('comprobantes/ventas', $data);
    }

    public function listar()
    {
        $db = \Config\Database::connect();
        $tipo = $this->request->getGet('tipo');
        $periodo = $this->request->getGet('periodo');
        $anio = $this->request->getGet('anio');
        $origen = $this->request->getGet('origen');
        // Sin indicar ambiente, se usa el de la sede configurada.
        $tipoEnvio = $this->request->getGet('tipo_envio') ?: $this->ambienteSunat();

        $sql = "
            SELECT c.*, tc.nombre as tipo_nombre, tc.abreviatura, tc.codigo as tipo_codigo, cl.razon_social, cl.ruc,
                   (SELECT COALESCE(SUM(p.monto), 0) FROM pagos p WHERE p.comprobante_id = c.id AND p.activo = 1) AS pagado
            FROM comprobantes_emitidos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id
            LEFT JOIN clientes cl ON cl.id = c.cliente_id
            WHERE " . CarteraModel::condicion('c.cliente_id') . "
        ";
        $params = [];
        if ($tipo) { $sql .= " AND c.tipo_comprobante_id = ?"; $params[] = $tipo; }
        if ($periodo) { $sql .= " AND c.periodo = ?"; $params[] = $periodo; }
        if ($anio) { $sql .= " AND YEAR(c.fecha_emision) = ?"; $params[] = $anio; }
        if ($origen) { $sql .= " AND c.origen = ?"; $params[] = $origen; }
        if ($tipoEnvio) { $sql .= " AND c.tipo_envio_sunat = ?"; $params[] = $tipoEnvio; }
        $sql .= " ORDER BY c.fecha_emision DESC, c.id DESC LIMIT 1000";

        $rows = $db->query($sql, $params)->getResult();

        $badges = [
            'aceptado'  => 'badge-soft-success',
            'pendiente' => 'badge-soft-warning',
            'rechazado' => 'badge-soft-danger',
            'anulado'   => 'badge-soft-secondary',
            'enviado'   => 'badge-soft-info',
            'baja'      => 'badge-soft-dark',
        ];
        $pagoBadges = [
            'pagado'    => 'badge-soft-success',
            'parcial'   => 'badge-soft-warning',
            'no_pagado' => 'badge-soft-danger',
        ];

        $tiposSoportados = ['01', '03', '07', '08'];

        $data = [];
        foreach ($rows as $r) {
            $sunatBadge = '<span class="badge ' . ($badges[$r->estado_sunat] ?? 'badge-soft-secondary') . '">' . ucfirst($r->estado_sunat) . '</span>';
            $pagoBadge = '<span class="badge ' . ($pagoBadges[$r->estado_pago] ?? 'badge-soft-secondary') . '">' . ucfirst(str_replace('_', ' ', $r->estado_pago)) . '</span>';

            $archivos = '';
            if (!empty($r->pdf_url)) {
                $archivos .= '<a class="btn btn-sm btn-soft-danger" href="' . base_url($r->pdf_url) . '" target="_blank" title="Ver PDF">PDF</a> ';
            }
            if (!empty($r->xml_url)) {
                $archivos .= '<a class="btn btn-sm btn-soft-secondary" href="' . base_url($r->xml_url) . '" download title="Descargar XML">XML</a> ';
            }
            if (!empty($r->cdr_url)) {
                $archivos .= '<a class="btn btn-sm btn-soft-secondary" href="' . base_url($r->cdr_url) . '" download title="Descargar CDR">CDR</a>';
            }

            $acciones = '<div class="dropdown">'
                . '<button class="btn btn-sm btn-soft-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i data-lucide="more-horizontal" style="width:14px;height:14px;"></i></button>'
                . '<ul class="dropdown-menu dropdown-menu-end">';
            if (in_array($r->estado_sunat, ['pendiente', 'rechazado'], true) && in_array($r->tipo_codigo, $tiposSoportados, true)) {
                $titulo = $r->sunat_mensaje ? esc($r->sunat_mensaje, 'attr') : 'Enviar a SUNAT';
                $acciones .= '<li><a class="dropdown-item enviar-sunat" href="#" data-id="' . $r->id . '" title="' . $titulo . '">'
                    . '<i data-lucide="send" class="me-2" style="width:14px;height:14px;"></i>Enviar a SUNAT</a></li>';
            }
            if (in_array($r->tipo_codigo, ['01', '03'], true) && $r->estado_sunat === 'aceptado') {
                $acciones .= '<li><a class="dropdown-item" href="' . base_url('comprobantes/nota-credito/' . $r->id) . '">'
                    . '<i data-lucide="file-plus" class="me-2" style="width:14px;height:14px;"></i>Generar nota de crédito</a></li>';
            } else {
                $acciones .= '<li><a class="dropdown-item disabled" href="#" aria-disabled="true" tabindex="-1" title="Solo disponible para facturas/boletas aceptadas">'
                    . '<i data-lucide="file-plus" class="me-2" style="width:14px;height:14px;"></i>Generar nota de crédito</a></li>';
            }
            $saldo = round((float) $r->total - (float) $r->pagado, 2);
            $anulado = in_array($r->estado_sunat, ['anulado', 'baja'], true);
            if (!$anulado && $saldo > 0) {
                $acciones .= '<li><a class="dropdown-item registrar-pago" href="#" data-id="' . $r->id . '">'
                    . '<i data-lucide="banknote" class="me-2" style="width:14px;height:14px;"></i>Registrar pago</a></li>';
            }
            $acciones .= '<li><a class="dropdown-item ver-pagos" href="#" data-id="' . $r->id . '">'
                . '<i data-lucide="receipt" class="me-2" style="width:14px;height:14px;"></i>Ver pagos</a></li>';
            $acciones .= '<li><a class="dropdown-item disabled" href="#" aria-disabled="true" tabindex="-1" title="Próximamente">'
                . '<i data-lucide="ban" class="me-2" style="width:14px;height:14px;"></i>Anular comprobante</a></li>';
            $acciones .= '</ul></div>';

            // Presentación compacta (Facturas generadas): iconos de archivos y menú ⋮ (con Cobrar).
            $cuadro = 'width:30px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center;font-size:16px;';
            $archivoIcono = static function (?string $url, string $color, string $icono, string $titulo, bool $descarga) use ($cuadro): string {
                if (empty($url)) {
                    return '<span class="btn btn-sm btn-outline-secondary disabled" style="' . $cuadro . 'border-style:dashed;opacity:.45;" title="' . $titulo . ' no disponible">'
                        . '<i class="ti ' . $icono . '"></i></span>';
                }
                return '<a class="btn btn-sm btn-soft-' . $color . '" style="' . $cuadro . '" href="' . base_url($url) . '"'
                    . ($descarga ? ' download' : ' target="_blank"') . ' title="' . $titulo . '"><i class="ti ' . $icono . '"></i></a>';
            };
            $archivosIconos = '<div class="d-flex gap-1">'
                . $archivoIcono($r->pdf_url, 'danger', 'ti-file-type-pdf', 'Ver PDF', false)
                . $archivoIcono($r->xml_url, 'info', 'ti-code', 'Descargar XML', true)
                . $archivoIcono($r->cdr_url, 'success', 'ti-certificate', 'Descargar CDR', true)
                . '</div>';

            $menu = '';
            if (!$anulado && $saldo > 0.005) {
                $menu .= '<li><a class="dropdown-item registrar-pago" href="#" data-id="' . $r->id . '"><i class="ti ti-cash me-2"></i>Cobrar</a></li>';
            }
            $menu .= '<li><a class="dropdown-item ver-pagos" href="#" data-id="' . $r->id . '"><i class="ti ti-receipt me-2"></i>Ver pagos</a></li>';
            if (in_array($r->estado_sunat, ['pendiente', 'rechazado'], true) && in_array($r->tipo_codigo, $tiposSoportados, true)) {
                $titulo = $r->sunat_mensaje ? esc($r->sunat_mensaje, 'attr') : 'Enviar a SUNAT';
                $menu .= '<li><a class="dropdown-item enviar-sunat" href="#" data-id="' . $r->id . '" title="' . $titulo . '"><i class="ti ti-send me-2"></i>Enviar a SUNAT</a></li>';
            }
            if (in_array($r->tipo_codigo, ['01', '03'], true) && $r->estado_sunat === 'aceptado') {
                $menu .= '<li><a class="dropdown-item" href="' . base_url('comprobantes/nota-credito/' . $r->id) . '"><i class="ti ti-file-plus me-2"></i>Generar nota de crédito</a></li>';
            } else {
                $menu .= '<li><a class="dropdown-item disabled" href="#" aria-disabled="true" tabindex="-1" title="Solo disponible para facturas/boletas aceptadas"><i class="ti ti-file-plus me-2"></i>Generar nota de crédito</a></li>';
            }
            $menu .= '<li><a class="dropdown-item disabled" href="#" aria-disabled="true" tabindex="-1" title="Próximamente"><i class="ti ti-ban me-2"></i>Anular comprobante</a></li>';

            $accionesCompactas = '<div class="d-flex align-items-center justify-content-end">'
                . '<div class="dropdown"><button type="button" class="btn btn-sm btn-soft-secondary drop-arrow-none" style="' . $cuadro . '" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Más acciones">'
                . '<i class="ti ti-dots-vertical"></i></button><ul class="dropdown-menu dropdown-menu-end">' . $menu . '</ul></div></div>';

            $sunatBadgeConMensaje = '<span class="badge ' . ($badges[$r->estado_sunat] ?? 'badge-soft-secondary') . '"'
                . ($r->sunat_mensaje ? ' title="' . esc($r->sunat_mensaje, 'attr') . '"' : '') . '>' . ucfirst($r->estado_sunat) . '</span>';

            $data[] = [
                numero_comprobante($r->serie, $r->numero),
                esc($r->tipo_nombre),
                $r->fecha_emision,
                $r->periodo,
                esc($r->razon_social ?? '—'),
                $r->ruc ?? '—',
                number_format($r->subtotal, 2),
                number_format($r->igv, 2),
                number_format($r->total, 2),
                $r->moneda,
                $sunatBadge,
                $pagoBadge,
                esc($r->observaciones ?? '—'),
                $archivos ?: '—',
                $acciones,
                number_format($anulado ? 0 : max($saldo, 0), 2),
                substr((string) $r->created_at, 11, 5), // hora de emisión (HH:MM, hora de Lima)
                $archivosIconos,
                $accionesCompactas,
                $sunatBadgeConMensaje,
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    public function crear()
    {
        $db = \Config\Database::connect();
        $data['tipos'] = $db->query("SELECT id, nombre, abreviatura FROM tipos_comprobante WHERE activo = 1 ORDER BY id")->getResult();
        $data['clientes'] = $db->query("SELECT id, ruc, razon_social, direccion FROM clientes WHERE estado = 'activo' AND " . CarteraModel::condicion('id') . " ORDER BY razon_social")->getResult();
        $data['monedas'] = ['PEN', 'USD'];
        $data['sedes'] = $db->table('sedes')->where('empresa_id', 1)->where('activo', 1)->orderBy('nombre')->get()->getResult();
        $data['metodos'] = $db->table('metodos_pago')->where('activo', 1)->orderBy('nombre')->get()->getResult();
        return view('comprobantes/crear', $data);
    }

    public function obtenerCliente()
    {
        $id = $this->request->getGet('id');
        if (!$id) return $this->response->setJSON(['error' => 'ID requerido']);

        $db = \Config\Database::connect();
        $cliente = $db->query("
            SELECT c.*, rt.nombre as regimen_nombre
            FROM clientes c
            LEFT JOIN regimenes_tributarios rt ON rt.id = c.regimen_actual_id
            WHERE c.id = ?
        ", [$id])->getRow();
        if (!$cliente || !CarteraModel::puedeVer($cliente->id)) return $this->response->setJSON(['error' => 'Cliente no encontrado']);

        $servicios = $db->query("
            SELECT sc.id, ts.nombre as servicio, ts.id as tipo_servicio_id,
                   ts.codigo_sunat, ts.unidad_medida, ts.tipo_afectacion_igv,
                   COALESCE(tm.monto, 0) as monto,
                   COALESCE(tm.moneda, 'PEN') as moneda
            FROM servicios_contratados sc
            JOIN tipos_servicio ts ON ts.id = sc.tipo_servicio_id
            LEFT JOIN tarifas_mensuales tm ON tm.cliente_id = sc.cliente_id
                AND tm.servicio_contratado_id = sc.id
                AND tm.fecha_fin IS NULL AND tm.activo = 1
            WHERE sc.cliente_id = ? AND sc.activo = 1
        ", [$id])->getResult();

        return $this->response->setJSON([
            'cliente' => $cliente,
            'servicios' => $servicios,
        ]);
    }

    public function guardar()
    {
        $db = \Config\Database::connect();
        $data = $this->request->getPost();

        $rules = [
            'sede_id' => 'required|integer',
            'tipo_comprobante_id' => 'required|integer',
            'cliente_id' => 'required|integer',
            'fecha_emision' => 'required|valid_date[Y-m-d]',
            'moneda' => 'permit_empty|in_list[PEN,USD]',
            'tasa_igv' => 'permit_empty|in_list[0,18]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }

        $fallo = fn (string $mensaje) => $this->response->setJSON(['success' => false, 'message' => $mensaje]);

        $hoy = (new \DateTime('now', new \DateTimeZone('America/Lima')))->format('Y-m-d');

        $tipo = $db->table('tipos_comprobante')->where('id', $data['tipo_comprobante_id'])->get()->getRow();
        if (!$tipo || !in_array($tipo->codigo, ['01', '03'], true)) {
            return $fallo('Desde aquí solo se emiten facturas y boletas (las notas de crédito se generan desde el comprobante original).');
        }

        // SUNAT: la factura se informa dentro de los 3 días calendario de su emisión y la boleta (resumen diario) dentro de 7.
        $diasMaximos = $tipo->codigo === '01' ? 3 : 7;
        $fechaMinima = (new \DateTime($hoy))->modify("-{$diasMaximos} days")->format('Y-m-d');
        if ($data['fecha_emision'] > $hoy) {
            return $fallo('La fecha de emisión no puede ser futura.');
        }
        if ($data['fecha_emision'] < $fechaMinima) {
            return $fallo(sprintf(
                'La fecha de emisión de %s no puede ser anterior a %d días (SUNAT): el mínimo es %s.',
                $tipo->codigo === '01' ? 'una factura' : 'una boleta',
                $diasMaximos,
                date('d-m-Y', strtotime($fechaMinima))
            ));
        }

        // Período del servicio (mes que se factura); por defecto, el mes de emisión.
        $periodo = trim((string) ($data['periodo'] ?? '')) ?: date('Y-m', strtotime($data['fecha_emision']));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)
            || $periodo > (new \DateTime($hoy))->modify('+1 year')->format('Y-m')
            || $periodo < (new \DateTime($hoy))->modify('-5 years')->format('Y-m')) {
            return $fallo('El período del servicio no es válido (use mes y año, por ejemplo 2026-10).');
        }

        $cliente = $db->table('clientes')->where('id', $data['cliente_id'])->get()->getRow();
        if (!$cliente || !CarteraModel::puedeVer($cliente->id)) {
            return $fallo('Seleccione un cliente registrado (use el botón + para agregarlo con su RUC).');
        }
        if ($tipo->codigo === '01' && empty($cliente->ruc)) {
            return $fallo('La factura requiere un cliente con RUC.');
        }

        $sede = $db->table('sedes')->where('id', $data['sede_id'])->where('activo', 1)->get()->getRow();
        if (!$sede) {
            return $fallo('La sede seleccionada no es válida.');
        }
        $tipoEnvio = $sede->tipo_envio ?? 'prueba';

        // Los importes los calcula el servidor a partir de los ítems; no se confía en los totales del navegador.
        $tasa = (float) ($data['tasa_igv'] ?? 0);
        $items = [];
        $subtotal = $igv = 0.0;
        foreach ((array) json_decode($data['detalle'] ?? '[]', true) as $i => $item) {
            $descripcion = trim((string) ($item['descripcion'] ?? ''));
            $cantidad = (float) ($item['cantidad'] ?? 0);
            $precio = (float) ($item['precio_unitario'] ?? -1);
            if ($descripcion === '' || $cantidad <= 0 || $precio < 0) {
                return $fallo('Ítem ' . ($i + 1) . ': descripción, cantidad (mayor a 0) y precio son obligatorios.');
            }

            $afectacion = $tasa > 0
                ? '10'
                : (in_array($item['tipo_afectacion'] ?? '', ['20', '30'], true) ? $item['tipo_afectacion'] : '20');
            $base = round($precio * $cantidad, 2);

            $items[] = [
                'codigo' => $item['codigo'] ?? 'P001',
                'descripcion' => $descripcion,
                'unidad' => $item['unidad'] ?? 'ZZ',
                'cantidad' => $cantidad,
                'precio_unitario' => $precio,
                'tipo_afectacion' => $afectacion,
                'total' => $base,
            ];
            $subtotal += $base;
            $igv += $afectacion === '10' ? round($base * $tasa / 100, 2) : 0.0;
        }
        if (!$items) {
            return $fallo('Agregue al menos un ítem al comprobante.');
        }
        $subtotal = round($subtotal, 2);
        $igv = round($igv, 2);
        $total = round($subtotal + $igv, 2);

        // "Ya pagó": se registra un pago por el total del comprobante (método y fecha). Se valida antes de guardar nada.
        $pago = null;
        if (!empty($data['registrar_pago'])) {
            $metodo = $db->table('metodos_pago')->where('id', (int) ($data['pago_metodo_id'] ?? 0))->where('activo', 1)->get()->getRow();
            $fechaPago = trim((string) ($data['pago_fecha'] ?? '')) ?: $hoy;

            if (!$metodo) {
                return $fallo('Seleccione el método de pago.');
            }
            if (!\DateTime::createFromFormat('Y-m-d', $fechaPago) || $fechaPago > $hoy) {
                return $fallo('La fecha de pago no es válida ni puede ser futura.');
            }
            if ($total <= 0) {
                return $fallo('El comprobante no tiene un total a pagar.');
            }
            $pago = [
                'metodo_pago_id' => $metodo->id,
                'fecha_pago' => $fechaPago,
                'monto' => $total,
            ];
        }

        $db->transStart();

        // La serie y el número los asigna el servidor, de las series activas del ambiente de la sede.
        $serie = trim((string) ($data['serie'] ?? ''));
        $correlativo = $db->query("
            SELECT * FROM correlativos
            WHERE sede_id = ? AND tipo_comprobante_id = ? AND activo = 1 AND tipo_envio = ?" . ($serie !== '' ? ' AND serie = ?' : '') . "
            ORDER BY serie ASC LIMIT 1 FOR UPDATE
        ", $serie !== '' ? [$sede->id, $tipo->id, $tipoEnvio, $serie] : [$sede->id, $tipo->id, $tipoEnvio])->getRow();

        if (!$correlativo) {
            $db->transComplete();
            return $fallo("No hay una serie activa para este tipo de comprobante en el ambiente {$tipoEnvio} de la sede.");
        }

        $numero = (int) $correlativo->correlativo_actual;
        $db->query('UPDATE correlativos SET correlativo_actual = correlativo_actual + 1 WHERE id = ?', [$correlativo->id]);

        $db->table('comprobantes_emitidos')->insert([
            'tipo_comprobante_id' => $tipo->id,
            'cliente_id' => $cliente->id,
            'sede_id' => $sede->id,
            'serie' => $correlativo->serie,
            'numero' => str_pad((string) $numero, 8, '0', STR_PAD_LEFT),
            'fecha_emision' => $data['fecha_emision'],
            'fecha_vencimiento' => $data['fecha_emision'],
            'forma_pago' => 'CONTADO',
            'periodo' => $periodo,
            'moneda' => $data['moneda'] ?? 'PEN',
            'subtotal' => $subtotal,
            'igv' => $igv,
            'total' => $total,
            'estado_sunat' => 'pendiente',
            'estado_pago' => 'no_pagado',
            'observaciones' => trim((string) ($data['observaciones'] ?? '')) ?: null,
            'detalle' => json_encode($items),
            'origen' => 'manual',
            'usuario_id' => session('user_id'),
            'tipo_envio_sunat' => $tipoEnvio,
            // Los comprobantes de prueba no deben llegar a clientes reales por WhatsApp.
            'enviado_whatsapp' => $tipoEnvio === 'produccion' ? 'NO' : 'PRUEBA',
        ]);
        $comprobanteId = $db->insertID();

        if ($pago) {
            $db->table('pagos')->insert($pago + [
                'comprobante_id' => $comprobanteId,
                'moneda' => $data['moneda'] ?? 'PEN',
                'usuario_id' => session('user_id'),
            ]);
            $db->table('comprobantes_emitidos')->where('id', $comprobanteId)
                ->update(['estado_pago' => 'pagado']);
        }

        $db->transComplete();
        if ($db->transStatus() === false) {
            return $fallo('No se pudo guardar el comprobante (posible número duplicado); revise los correlativos.');
        }

        $envio = (new \App\Libraries\SunatClient())->enviar($comprobanteId);
        try {
            (new \App\Libraries\ComprobantePdf())->generar($comprobanteId);
        } catch (\Throwable $e) {
            log_message('error', 'No se pudo generar el PDF del comprobante ' . $comprobanteId . ': ' . $e->getMessage());
        }

        $guardado = $db->table('comprobantes_emitidos')->where('id', $comprobanteId)->get()->getRow();

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Comprobante creado correctamente.',
            'id' => $comprobanteId,
            'comprobante' => numero_comprobante($guardado->serie, $guardado->numero),
            'total' => $guardado->total,
            'moneda' => $guardado->moneda,
            'ambiente' => $tipoEnvio,
            'estado_pago' => $guardado->estado_pago,
            'sunat' => $envio,
            'pdf_url' => $guardado->pdf_url ? base_url($guardado->pdf_url) : null,
        ]);
    }

    private function puedeVerComprobante(int $id): bool
    {
        $c = \Config\Database::connect()->table('comprobantes_emitidos')->select('cliente_id')->where('id', $id)->get()->getRow();

        return !$c || CarteraModel::puedeVer($c->cliente_id);
    }

    public function enviarSunat($id)
    {
        if (!$this->puedeVerComprobante((int) $id)) {
            return $this->response->setJSON(['success' => false, 'mensaje' => 'Comprobante no encontrado.']);
        }

        $resultado = (new \App\Libraries\SunatClient())->enviar((int) $id);

        return $this->response->setJSON($resultado);
    }

    public function regenerarPdf($id)
    {
        if (!$this->puedeVerComprobante((int) $id)) {
            return $this->response->setJSON(['success' => false, 'mensaje' => 'Comprobante no encontrado.']);
        }

        try {
            $resultado = (new \App\Libraries\ComprobantePdf())->generar((int) $id);
        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'success' => false,
                'mensaje' => 'No se pudo generar el PDF: ' . $e->getMessage(),
            ]);
        }

        return $this->response->setJSON($resultado);
    }

    public function guardarClienteRapido()
    {
        $db = \Config\Database::connect();
        $data = $this->request->getPost();

        if (empty($data['ruc']) || empty($data['razon_social'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'RUC y Razón Social son requeridos.']);
        }
        if (!preg_match('/^\d{11}$/', $data['ruc'])) {
            return $this->response->setJSON(['success' => false, 'message' => 'El RUC debe tener 11 dígitos numéricos.']);
        }

        $existe = $db->table('clientes')->where('ruc', $data['ruc'])->get()->getRow();
        if ($existe && !CarteraModel::puedeVer($existe->id)) {
            return $this->response->setJSON(['success' => false, 'message' => 'Ese RUC ya está registrado y no es de tu cartera. Pide que te lo asignen.']);
        }
        if ($existe) {
            return $this->response->setJSON([
                'success' => true,
                'cliente' => ['id' => $existe->id, 'razon_social' => $existe->razon_social, 'ruc' => $existe->ruc],
            ]);
        }

        $insert = [
            'ruc' => $data['ruc'],
            'razon_social' => $data['razon_social'],
            'email' => ($data['email'] ?? '') ?: null,
            // Datos que trae la consulta de RUC (padrón de SUNAT), si se usó.
            'direccion' => trim((string) ($data['direccion'] ?? '')) ?: null,
            'ubigeo_id' => !empty($data['ubigeo_id']) && $db->table('ubigeos')->where('id', $data['ubigeo_id'])->countAllResults() ? (int) $data['ubigeo_id'] : null,
            'fecha_alta' => date('Y-m-d'),
            'estado' => 'activo',
            'tipo' => 'facturacion', // comprador registrado al emitirle un comprobante; no es cliente contable
            'usuario_registro_id' => session('user_id'),
        ];

        $db->table('clientes')->insert($insert);
        $id = $db->insertID();

        return $this->response->setJSON([
            'success' => true,
            'cliente' => [
                'id' => $id,
                'razon_social' => $data['razon_social'],
                'ruc' => $data['ruc'],
            ],
        ]);
    }

    public function tiposPorSede()
    {
        $sedeId = $this->request->getGet('sede_id');
        if (!$sedeId) return $this->response->setJSON([]);

        $db = \Config\Database::connect();
        $rows = $db->query("
            SELECT DISTINCT tc.id, tc.nombre, tc.abreviatura
            FROM correlativos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id
            JOIN sedes s ON s.id = c.sede_id
            WHERE c.sede_id = ? AND c.activo = 1 AND c.tipo_envio = s.tipo_envio
            ORDER BY tc.id
        ", [$sedeId])->getResult();

        return $this->response->setJSON($rows);
    }

    public function obtenerCorrelativo()
    {
        $sedeId = $this->request->getGet('sede_id');
        $tipoId = $this->request->getGet('tipo_comprobante_id');

        if (!$sedeId || !$tipoId) {
            return $this->response->setJSON([]);
        }

        $db = \Config\Database::connect();
        // Solo las series del ambiente (prueba/produccion) que tiene configurado la sede.
        $rows = $db->query("
            SELECT c.*
            FROM correlativos c
            JOIN sedes s ON s.id = c.sede_id
            WHERE c.sede_id = ? AND c.tipo_comprobante_id = ? AND c.activo = 1 AND c.tipo_envio = s.tipo_envio
            ORDER BY c.serie
        ", [$sedeId, $tipoId])->getResult();

        return $this->response->setJSON($rows);
    }

    public function notaCredito($id)
    {
        $db = \Config\Database::connect();
        $comprobante = $db->query("
            SELECT c.*, tc.nombre as tipo_nombre, tc.codigo as tipo_codigo, cl.razon_social, cl.ruc
            FROM comprobantes_emitidos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id
            LEFT JOIN clientes cl ON cl.id = c.cliente_id
            WHERE c.id = ?
        ", [$id])->getRow();

        if (!$comprobante || !CarteraModel::puedeVer($comprobante->cliente_id) || !in_array($comprobante->tipo_codigo, ['01', '03'], true) || $comprobante->estado_sunat !== 'aceptado') {
            return redirect()->to('/comprobantes/ventas');
        }

        $data['comprobante'] = $comprobante;
        $data['items'] = json_decode($comprobante->detalle ?? '[]', true) ?: [];
        $data['motivos'] = $db->table('motivos_nota_credito')->where('activo', 1)->orderBy('codigo')->get()->getResult();

        return view('comprobantes/nota_credito', $data);
    }

    public function guardarNotaCredito()
    {
        $db = \Config\Database::connect();
        $data = $this->request->getPost();

        $rules = [
            'comprobante_referencia_id' => 'required|integer',
            'motivo_nota_credito_id' => 'required|integer',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }

        $original = $db->query("
            SELECT c.*, tc.codigo as tipo_codigo
            FROM comprobantes_emitidos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id
            WHERE c.id = ?
        ", [$data['comprobante_referencia_id']])->getRow();

        if (!$original || !CarteraModel::puedeVer($original->cliente_id) || !in_array($original->tipo_codigo, ['01', '03'], true) || $original->estado_sunat !== 'aceptado') {
            return $this->response->setJSON(['success' => false, 'message' => 'El comprobante original no es válido para generar una nota de crédito.']);
        }

        $motivo = $db->table('motivos_nota_credito')->where('id', $data['motivo_nota_credito_id'])->where('activo', 1)->get()->getRow();
        if (!$motivo) {
            return $this->response->setJSON(['success' => false, 'message' => 'Motivo no válido.']);
        }

        $tipoNC = $db->table('tipos_comprobante')->where('codigo', '07')->get()->getRow();
        if (!$tipoNC) {
            return $this->response->setJSON(['success' => false, 'message' => 'No existe el tipo de comprobante "Nota de Crédito" en el catálogo.']);
        }

        $sede = $original->sede_id ? $db->table('sedes')->where('id', $original->sede_id)->get()->getRow() : null;
        $tipoEnvio = $sede->tipo_envio ?? 'prueba';

        // SUNAT: la serie de la nota empieza con F si afecta una factura y con B si afecta una boleta.
        $prefijoSerie = $original->tipo_codigo === '01' ? 'F' : 'B';

        $db->transStart();

        $correlativo = $db->query("
            SELECT * FROM correlativos
            WHERE sede_id = ? AND tipo_comprobante_id = ? AND activo = 1
              AND tipo_envio = ? AND serie LIKE ?
            ORDER BY serie ASC LIMIT 1 FOR UPDATE
        ", [$original->sede_id, $tipoNC->id, $tipoEnvio, $prefijoSerie . '%'])->getRow();

        if (!$correlativo) {
            $db->transComplete();
            return $this->response->setJSON([
                'success' => false,
                'message' => "No hay una serie activa de Nota de Crédito que empiece con '{$prefijoSerie}' para el ambiente {$tipoEnvio} en la sede del comprobante original.",
            ]);
        }

        $numero = (int) $correlativo->correlativo_actual;
        $db->query('UPDATE correlativos SET correlativo_actual = correlativo_actual + 1 WHERE id = ?', [$correlativo->id]);

        $fechaEmision = (new \DateTime('now', new \DateTimeZone('America/Lima')))->format('Y-m-d');

        $db->table('comprobantes_emitidos')->insert([
            'cliente_id' => $original->cliente_id,
            'comprobante_referencia_id' => $original->id,
            'motivo_nota_credito_id' => $motivo->id,
            'sede_id' => $original->sede_id,
            'tipo_comprobante_id' => $tipoNC->id,
            'serie' => $correlativo->serie,
            'numero' => str_pad((string) $numero, 8, '0', STR_PAD_LEFT),
            'fecha_emision' => $fechaEmision,
            'fecha_vencimiento' => $fechaEmision,
            'forma_pago' => 'CONTADO',
            'periodo' => date('Y-m', strtotime($fechaEmision)),
            'moneda' => $original->moneda,
            'subtotal' => $original->subtotal,
            'igv' => $original->igv,
            'total' => $original->total,
            'detalle' => $original->detalle,
            'estado_sunat' => 'pendiente',
            'estado_pago' => 'no_pagado',
            'origen' => 'manual',
            'usuario_id' => session('user_id'),
            'tipo_envio_sunat' => $tipoEnvio,
            'enviado_whatsapp' => $tipoEnvio === 'produccion' ? 'NO' : 'PRUEBA',
        ]);

        $comprobanteId = $db->insertID();
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No se pudo generar la nota de crédito (posible número duplicado); revisar correlativos.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Nota de crédito generada correctamente.',
            'id' => $comprobanteId,
        ]);
    }
}
