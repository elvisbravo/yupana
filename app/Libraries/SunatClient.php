<?php

namespace App\Libraries;

use InvalidArgumentException;

class SunatClient
{
    private const RUTAS_POR_CODIGO = [
        '01' => 'factura',
        '03' => 'boleta',
        '07' => 'nota-credito',
        '08' => 'nota-debito',
    ];

    /** Afectaciones soportadas (Catálogo 07): gravado, exonerado e inafecto. */
    private const AFECTACIONES = ['10', '20', '30'];

    /** Tasas de IGV que acepta la API (18 % y las reducidas de restaurantes/hoteles 2026 y 2027). */
    private const TASAS_IGV = [18.0, 10.5, 15.0];

    /** Boleta a cliente sin documento: solo hasta este importe en soles (RS 007-99/SUNAT). */
    private const LIMITE_BOLETA_SIN_DOCUMENTO = 700.0;

    public function enviar(int $comprobanteId): array
    {
        $db = \Config\Database::connect();

        $comprobante = $db->query('SELECT * FROM comprobantes_emitidos WHERE id = ?', [$comprobanteId])->getRow();
        if (!$comprobante) {
            return ['success' => false, 'mensaje' => 'Comprobante no encontrado.'];
        }

        $tipo = $db->table('tipos_comprobante')->where('id', $comprobante->tipo_comprobante_id)->get()->getRow();
        $ruta = self::RUTAS_POR_CODIGO[$tipo->codigo ?? null] ?? null;
        if (!$ruta || $tipo->codigo === '08') {
            return $this->fallar($db, $comprobante, 'Tipo de comprobante no soportado por facturación electrónica.');
        }

        $original = null;
        if ($tipo->codigo === '07') {
            if (!$comprobante->comprobante_referencia_id || !$comprobante->motivo_nota_credito_id) {
                return $this->fallar($db, $comprobante, 'La nota de crédito no tiene comprobante de referencia o motivo asociado.');
            }

            $original = $db->query('
                SELECT c.serie, c.numero, tc.codigo as tipo_codigo
                FROM comprobantes_emitidos c
                JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id
                WHERE c.id = ?
            ', [$comprobante->comprobante_referencia_id])->getRow();
            $motivo = $db->table('motivos_nota_credito')->where('id', $comprobante->motivo_nota_credito_id)->get()->getRow();

            if (!$original || !$motivo) {
                return $this->fallar($db, $comprobante, 'No se pudo obtener el comprobante de referencia o el motivo de la nota de crédito.');
            }
        }

        $cliente = $db->table('clientes')->where('id', $comprobante->cliente_id)->get()->getRow();
        if (!$cliente) {
            return $this->fallar($db, $comprobante, 'El cliente del comprobante no existe.');
        }

        $clienteData = $this->datosCliente($cliente, $comprobante, $tipo->codigo, $original->tipo_codigo ?? null);
        if (is_string($clienteData)) {
            return $this->fallar($db, $comprobante, $clienteData);
        }

        if (!$comprobante->sede_id) {
            return $this->fallar($db, $comprobante, 'El comprobante no tiene una sede asociada.');
        }

        $sede = $db->query('
            SELECT s.*, u.codigo as ubigeo_codigo, u.departamento, u.provincia, u.distrito
            FROM sedes s
            LEFT JOIN ubigeos u ON u.id = s.ubigeo_id
            WHERE s.id = ?
        ', [$comprobante->sede_id])->getRow();
        if (!$sede || !$sede->ubigeo_codigo) {
            return $this->fallar($db, $comprobante, 'La sede emisora no tiene ubigeo configurado.');
        }

        $empresa = $db->table('empresa')->where('id', 1)->get()->getRow();
        if (!$empresa || empty($empresa->usuario_sol) || empty($empresa->password_sol) || empty($empresa->password_certificate)) {
            return $this->fallar($db, $comprobante, 'Faltan credenciales SOL/certificado en la configuración de la empresa.');
        }

        $encrypter = service('encrypter');
        try {
            $passwordSol = $encrypter->decrypt(base64_decode($empresa->password_sol));
            $passwordCertificate = $encrypter->decrypt(base64_decode($empresa->password_certificate));
        } catch (\Exception $e) {
            return $this->fallar($db, $comprobante, 'No se pudo desencriptar las credenciales SUNAT: ' . $e->getMessage());
        }

        $items = json_decode($comprobante->detalle ?? '[]', true) ?: [];
        if (!$items) {
            return $this->fallar($db, $comprobante, 'El comprobante no tiene ítems de detalle.');
        }

        try {
            $importes = $this->calcularImportes($items, $comprobante);
        } catch (InvalidArgumentException $e) {
            return $this->fallar($db, $comprobante, $e->getMessage());
        }

        $emisor = [
            'ruc_emisor' => $empresa->ruc,
            'usuario_sol' => $empresa->usuario_sol,
            'password_sol' => $passwordSol,
            'password_certificate' => $passwordCertificate,
            'razon_social' => $empresa->razon_social,
            'nombre_comercial' => $empresa->nombre_comercial ?: $empresa->razon_social,
            'emisor_direccion' => $sede->direccion ?: $empresa->direccion_fiscal,
            'emisor_ubigueo' => $sede->ubigeo_codigo,
            'emisor_cod_local' => $sede->anexo ?: '0000',
            'emisor_departamento' => $sede->departamento,
            'emisor_provincia' => $sede->provincia,
            'emisor_distrito' => $sede->distrito,
        ];
        $ambiente = $sede->tipo_envio === 'produccion' ? 'PRODUCCION' : 'PRUEBA';

        $detalleComprobante = [
            'ambiente' => $ambiente,
            'serie' => $comprobante->serie,
            'correlativo' => $comprobante->numero,
            'fecha_emision' => $comprobante->fecha_emision,
            'moneda' => $comprobante->moneda,
            'total_letras' => (new NumeroALetras())->convertir((float) $comprobante->total, $comprobante->moneda),
        ] + $importes['cabecera'];

        if ($tipo->codigo === '07') {
            $detalleComprobante += [
                'tip_doc_afectado' => $original->tipo_codigo,
                'num_doc_afectado' => $original->serie . '-' . $original->numero,
                'cod_motivo' => $motivo->codigo,
                'des_motivo' => $motivo->nombre,
            ];
        } else {
            $detalleComprobante['forma_pago'] = $comprobante->forma_pago;
            if ($tipo->codigo === '01') {
                $detalleComprobante['fecha_vencimiento'] = $comprobante->fecha_vencimiento ?: $comprobante->fecha_emision;
            }
        }

        $payload = [
            'emisor' => $emisor,
            'cliente' => $clienteData,
            'detalle_comprobante' => $detalleComprobante,
            'detalle_item' => $importes['items'],
        ];

        $baseUrl = rtrim(env('SUNAT_API_URL', 'http://localhost:9500'), '/');
        $client = \Config\Services::curlrequest(['timeout' => 120]);

        try {
            $response = $client->request('POST', $baseUrl . '/api/' . $ruta, [
                'json' => $payload,
                'http_errors' => false,
                'headers'     => [
                    'X-API-Key' => env('SUNAT_API_KEY'),
                ],
            ]);
        } catch (\Exception $e) {
            return $this->fallar($db, $comprobante, 'Error de conexión con facturación electrónica: ' . $e->getMessage());
        }

        $body = json_decode($response->getBody(), true) ?? [];

        if (empty($body['success'])) {
            // Rechazo de SUNAT (la API responde 400 con el código y el motivo de SUNAT) frente a un error de validación.
            $messages = $body['messages'] ?? [];
            if (!empty($messages['code'])) {
                $motivoRechazo = $messages['code'] . ': ' . ($messages['message'] ?? 'Rechazado por SUNAT.');
                return $this->fallar($db, $comprobante, $motivoRechazo, 'rechazado');
            }

            $mensaje = $messages['message'] ?? $messages['error'] ?? $body['message'] ?? 'Error desconocido al enviar a SUNAT.';
            return $this->fallar($db, $comprobante, $mensaje);
        }

        $estado = strtoupper($body['estado'] ?? '');
        $estadoSunat = match (true) {
            str_contains($estado, 'RECHAZADA') => 'rechazado',
            str_contains($estado, 'SIN CDR') => 'enviado',
            str_contains($estado, 'ACEPTADA') => 'aceptado',
            default => 'pendiente', // EXCEPCION u otro: queda para reintentar
        };

        $update = [
            'estado_sunat' => $estadoSunat,
            'sunat_mensaje' => substr($body['mensaje'] ?? $estado, 0, 500),
        ];

        if (!empty($body['hash'])) {
            $update['hash_cpe'] = $body['hash'];
        }

        $archivoBase = $this->nombreArchivo($comprobante);

        if (!is_dir(FCPATH . 'uploads/comprobantes')) {
            mkdir(FCPATH . 'uploads/comprobantes', 0755, true);
        }

        if (!empty($body['xml'])) {
            $xmlPath = 'uploads/comprobantes/' . $archivoBase . '.xml';
            file_put_contents(FCPATH . $xmlPath, base64_decode($body['xml']));
            $update['xml_url'] = $xmlPath;
        }

        if (!empty($body['cdr'])) {
            $cdrPath = 'uploads/comprobantes/' . $archivoBase . '-cdr.zip';
            file_put_contents(FCPATH . $cdrPath, base64_decode($body['cdr']));
            $update['cdr_url'] = $cdrPath;
        }

        $db->table('comprobantes_emitidos')->where('id', $comprobante->id)->update($update);

        return [
            'success' => $estadoSunat !== 'rechazado',
            'estado_sunat' => $estadoSunat,
            'mensaje' => $update['sunat_mensaje'],
        ];
    }

    /**
     * Datos del cliente para la API. Devuelve un texto con el motivo si no se puede emitir.
     * Sin RUC solo se permite la boleta (o la nota de una boleta) hasta S/ 700, como "sin documento".
     */
    private function datosCliente($cliente, $comprobante, string $tipoCodigo, ?string $tipoOriginal): array|string
    {
        if (!empty($cliente->ruc)) {
            return [
                'cliente_tipo_doc' => '6',
                'cliente_num_doc' => $cliente->ruc,
                'cliente_nombre' => $cliente->razon_social,
            ];
        }

        $esBoleta = $tipoCodigo === '03' || ($tipoCodigo === '07' && $tipoOriginal === '03');
        if (!$esBoleta) {
            return 'El cliente no tiene RUC registrado.';
        }
        if ($comprobante->moneda === 'PEN' && (float) $comprobante->total > self::LIMITE_BOLETA_SIN_DOCUMENTO) {
            return 'El cliente no tiene RUC ni otro documento registrado y la boleta supera S/ 700: SUNAT exige identificarlo.';
        }

        return [
            'cliente_tipo_doc' => '0',
            'cliente_num_doc' => '00000000',
            'cliente_nombre' => $cliente->razon_social ?: 'CLIENTES VARIOS',
        ];
    }

    /**
     * La API ya no calcula: hay que enviar los importes de cada ítem y los totales de la cabecera.
     * El precio guardado en el ítem es el valor unitario SIN IGV. Los importes se redondean a 2 decimales
     * (como exige la API) y se comprueba que cuadren con el subtotal, IGV y total guardados del comprobante.
     *
     * @return array{items: list<array<string, mixed>>, cabecera: array<string, mixed>}
     * @throws InvalidArgumentException con el motivo si no se pueden calcular o no cuadran.
     */
    private function calcularImportes(array $items, $comprobante): array
    {
        // La tasa de IGV se deduce de lo guardado: IGV del comprobante sobre la base gravada.
        $baseGravada = 0.0;
        foreach ($items as $item) {
            if ((string) ($item['tipo_afectacion'] ?? '10') === '10') {
                $baseGravada += round((float) ($item['precio_unitario'] ?? 0) * (float) ($item['cantidad'] ?? 0), 2);
            }
        }

        $tasa = 18.0;
        if ($baseGravada > 0) {
            $calculada = round((float) $comprobante->igv / $baseGravada * 100, 2);
            $tasa = null;
            foreach (self::TASAS_IGV as $permitida) {
                if (abs($calculada - $permitida) <= 0.05) {
                    $tasa = $permitida;
                }
            }
            if ($tasa === null) {
                throw new InvalidArgumentException(sprintf(
                    'Los ítems son gravados (tipo 10) pero el IGV del comprobante (%s) no corresponde a una tasa válida (18 %%, 10.5 %% o 15 %%) sobre la base %s.',
                    number_format((float) $comprobante->igv, 2),
                    number_format($baseGravada, 2)
                ));
            }
        }

        $salida = [];
        $gravada = $exonerada = $inafecta = $igvTotal = 0.0;

        foreach (array_values($items) as $i => $item) {
            $n = $i + 1;
            $afectacion = (string) ($item['tipo_afectacion'] ?? '10');
            if (!in_array($afectacion, self::AFECTACIONES, true)) {
                throw new InvalidArgumentException("Ítem {$n}: tipo de afectación '{$afectacion}' no soportado (solo 10 gravado, 20 exonerado, 30 inafecto).");
            }

            $cantidad = (float) ($item['cantidad'] ?? 0);
            $valorUnitario = (float) ($item['precio_unitario'] ?? 0);
            if ($cantidad <= 0 || $valorUnitario < 0 || empty($item['descripcion'])) {
                throw new InvalidArgumentException("Ítem {$n}: descripción, cantidad (mayor a 0) y precio son obligatorios.");
            }

            $subtotal = round($valorUnitario * $cantidad, 2);
            $igv = $afectacion === '10' ? round($subtotal * $tasa / 100, 2) : 0.0;
            $total = round($subtotal + $igv, 2);

            match ($afectacion) {
                '10' => $gravada += $subtotal,
                '20' => $exonerada += $subtotal,
                '30' => $inafecta += $subtotal,
            };
            $igvTotal += $igv;

            $salida[] = [
                'codigo' => $item['codigo'] ?? 'P001',
                'descripcion' => $item['descripcion'],
                'unidad' => $item['unidad'] ?? 'ZZ',
                'cantidad' => $cantidad,
                'valor_unitario' => $valorUnitario,
                'precio_unitario' => round($total / $cantidad, 10),
                'subtotal' => $subtotal,
                'igv' => $igv,
                'total' => $total,
                'tipo_afectacion' => $afectacion,
            ];
        }

        $gravada = round($gravada, 2);
        $exonerada = round($exonerada, 2);
        $inafecta = round($inafecta, 2);
        $igvTotal = round($igvTotal, 2);
        $total = round($gravada + $exonerada + $inafecta + $igvTotal, 2);

        $guardado = [
            'subtotal' => round((float) $comprobante->subtotal, 2),
            'igv' => round((float) $comprobante->igv, 2),
            'total' => round((float) $comprobante->total, 2),
        ];
        $calculado = ['subtotal' => round($gravada + $exonerada + $inafecta, 2), 'igv' => $igvTotal, 'total' => $total];
        foreach ($guardado as $campo => $valor) {
            if (abs($valor - $calculado[$campo]) > 0.01) {
                throw new InvalidArgumentException(sprintf(
                    'Los importes del comprobante no coinciden con su detalle: %s guardado %s, según los ítems %s.',
                    $campo,
                    number_format($valor, 2),
                    number_format($calculado[$campo], 2)
                ));
            }
        }

        // Solo se informan las bases que existen (la API compara cada total con la suma de sus ítems).
        $cabecera = [];
        if ($gravada > 0) {
            $cabecera['tasa_igv'] = $tasa;
            $cabecera['total_gravada'] = $gravada;
        }
        if ($exonerada > 0) {
            $cabecera['total_exonerada'] = $exonerada;
        }
        if ($inafecta > 0) {
            $cabecera['total_inafecta'] = $inafecta;
        }
        if ($igvTotal > 0) {
            $cabecera['total_igv'] = $igvTotal;
        }
        $cabecera['total'] = $total;

        return ['items' => $salida, 'cabecera' => $cabecera];
    }

    private function fallar($db, $comprobante, string $mensaje, ?string $estado = null): array
    {
        $update = ['sunat_mensaje' => substr($mensaje, 0, 500)];
        if ($estado !== null) {
            $update['estado_sunat'] = $estado;
        }
        $db->table('comprobantes_emitidos')->where('id', $comprobante->id)->update($update);

        return ['success' => false, 'estado_sunat' => $estado ?? $comprobante->estado_sunat, 'mensaje' => $mensaje];
    }

    private function nombreArchivo($comprobante): string
    {
        $limpio = static fn($v) => preg_replace('/[^A-Za-z0-9\-]/', '', (string) $v);
        return $limpio($comprobante->serie) . '-' . $limpio($comprobante->numero);
    }
}
