<?php

namespace App\Controllers;

/**
 * API privada para el robot que revisa el buzón SOL (proyecto yupana-buzon).
 * Protegida por BuzonTokenFilter.
 */
class ApiBuzon extends BaseController
{
    private const RESULTADOS = ['ok', 'parcial', 'captcha', 'ingreso_rechazado', 'ventana_pendiente', 'sin_pagina', 'sin_respuesta', 'pagina_cambio', 'error'];

    // Hasta la primera revisión completa, lo anterior a estos días entra como historial y no como nuevo.
    private const DIAS_INICIALES = 30;

    /**
     * Clientes contables activos con clave SOL. No incluye la clave.
     * clave_rechazada: SUNAT no la aceptó y nadie la cambió desde entonces; insistir puede bloquear al usuario.
     */
    public function clientes()
    {
        $clientes = \Config\Database::connect()->query("
            SELECT c.id, c.ruc, c.razon_social,
                (SELECT MAX(r.created_at) FROM sunat_revisiones r WHERE r.cliente_id = c.id AND r.resultado = 'ok') AS ultima_ok,
                COALESCE((SELECT r.resultado = 'ingreso_rechazado' AND r.created_at >= cr.updated_at
                    FROM sunat_revisiones r WHERE r.cliente_id = c.id ORDER BY r.id DESC LIMIT 1), 0) AS clave_rechazada
            FROM clientes c
            JOIN cliente_credenciales cr ON cr.cliente_id = c.id AND cr.tipo = 'sol'
            WHERE c.estado = 'activo' AND c.tipo = 'contable' AND CHAR_LENGTH(c.ruc) = 11
            ORDER BY c.razon_social
        ")->getResult();

        return $this->json(['success' => true, 'clientes' => $clientes]);
    }

    /** Usuario y clave de un solo cliente, justo antes de entrar. Queda registrado. */
    public function clave($clienteId)
    {
        $db = \Config\Database::connect();
        $credencial = $db->query("
            SELECT c.ruc, cr.usuario, cr.clave_cifrada
            FROM clientes c
            JOIN cliente_credenciales cr ON cr.cliente_id = c.id AND cr.tipo = 'sol'
            WHERE c.id = ? AND c.estado = 'activo' AND c.tipo = 'contable'
        ", [(int) $clienteId])->getRow();
        if (!$credencial) {
            return $this->json(['success' => false, 'message' => 'El cliente no tiene clave SOL registrada.'], 404);
        }

        try {
            $clave = service('encrypter')->decrypt(base64_decode($credencial->clave_cifrada));
        } catch (\Exception $e) {
            return $this->json(['success' => false, 'message' => 'No se pudo descifrar la clave.'], 500);
        }

        $db->table('cliente_credenciales_accesos')->insert([
            'cliente_id' => (int) $clienteId,
            'tipo' => 'sol',
            'accion' => 'robot',
            'usuario_id' => null,
            'ip' => $this->request->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->json(['success' => true, 'ruc' => $credencial->ruc, 'usuario' => $credencial->usuario, 'clave' => $clave]);
    }

    /** Guarda lo leído por el robot (solo lo que no estaba) y el resultado de la revisión. */
    public function resultado($clienteId)
    {
        $clienteId = (int) $clienteId;
        $db = \Config\Database::connect();
        try {
            $datos = $this->request->getJSON(true);
        } catch (\Exception $e) {
            $datos = null;
        }
        $resultado = $datos['resultado'] ?? '';
        if (!in_array($resultado, self::RESULTADOS, true)) {
            return $this->json(['success' => false, 'message' => 'Resultado no válido.'], 422);
        }
        if (!$db->table('clientes')->where('id', $clienteId)->countAllResults()) {
            return $this->json(['success' => false, 'message' => 'Cliente no encontrado.'], 404);
        }

        $ahora = date('Y-m-d H:i:s');
        $limite = date('Y-m-d H:i:s', strtotime('-' . self::DIAS_INICIALES . ' days'));
        $filas = [];
        $repetidas = [];
        foreach (['mensajes', 'notificaciones'] as $bandeja) {
            foreach ($datos['bandejas'][$bandeja] ?? [] as $m) {
                $fecha = $this->fecha((string) ($m['fecha'] ?? ''));
                $asunto = mb_substr(trim((string) ($m['asunto'] ?? '')), 0, 500);
                if (!$fecha || $asunto === '') {
                    return $this->json(['success' => false, 'message' => 'Hay un elemento sin fecha o asunto válidos.'], 422);
                }
                // Dos avisos iguales en el mismo segundo se distinguen por su orden.
                $base = $bandeja . '|' . $fecha . '|' . $asunto;
                $orden = $repetidas[$base] = ($repetidas[$base] ?? 0) + 1;
                $filas[] = [
                    'cliente_id' => $clienteId,
                    'bandeja' => $bandeja,
                    'fecha' => $fecha,
                    'asunto' => $asunto,
                    'etiqueta' => mb_substr(trim((string) ($m['etiqueta'] ?? '')), 0, 100) ?: null,
                    'leido_sunat' => isset($m['leido']) ? (int) $m['leido'] : null,
                    'huella' => sha1($base . '|' . $orden),
                    'created_at' => $ahora,
                ];
            }
        }

        $db->transStart();
        $primera = !$db->table('sunat_revisiones')->where('cliente_id', $clienteId)->where('resultado', 'ok')->countAllResults();
        $nuevas = 0;
        foreach ($filas as $fila) {
            $guardada = $db->table('sunat_notificaciones')->select('id')
                ->where('cliente_id', $clienteId)->where('huella', $fila['huella'])->get()->getRow();
            if ($guardada) {
                $db->table('sunat_notificaciones')->where('id', $guardada->id)
                    ->update(['leido_sunat' => $fila['leido_sunat'], 'etiqueta' => $fila['etiqueta']]);
                continue;
            }
            $fila['estado'] = $primera && $fila['fecha'] < $limite ? 'historial' : 'nueva';
            $db->table('sunat_notificaciones')->insert($fila);
            $nuevas += $fila['estado'] === 'nueva' ? 1 : 0;
        }
        $db->table('sunat_revisiones')->insert([
            'cliente_id' => $clienteId,
            'resultado' => $resultado,
            'detalle' => mb_substr((string) ($datos['detalle'] ?? ''), 0, 255) ?: null,
            'nuevas' => $nuevas,
            'created_at' => $ahora,
        ]);
        $db->transComplete();
        if (!$db->transStatus()) {
            return $this->json(['success' => false, 'message' => 'No se pudo guardar el resultado.'], 500);
        }

        return $this->json(['success' => true, 'nuevas' => $nuevas]);
    }

    private function fecha(string $texto): ?string
    {
        foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y'] as $formato) {
            $fecha = \DateTime::createFromFormat('!' . $formato, $texto);
            if ($fecha && $fecha->format($formato) === $texto) {
                return $fecha->format('Y-m-d H:i:s');
            }
        }

        return null;
    }

    private function json(array $datos, int $estado = 200)
    {
        return $this->response->setStatusCode($estado)->setHeader('Cache-Control', 'no-store')->setJSON($datos);
    }
}
