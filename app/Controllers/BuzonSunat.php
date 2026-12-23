<?php

namespace App\Controllers;

/** Vista general del buzón SOL de los clientes. Los datos los trae el robot (proyecto yupana-buzon). */
class BuzonSunat extends BaseController
{
    private const ROLES = ['ADMIN', 'SOCIO', 'CONTADOR', 'ASISTENTE'];

    // Se buscan en el asunto y la etiqueta, sin tildes y en minúsculas.
    private const URGENTE = '/coactiv|embargo|orden(es)? de pago|\bmultas?\b|determinacion|fiscaliza|requerimiento|citacion|\bcartas?\b/';

    // Un buzón leído hace más de estas horas se considera sin revisar.
    private const HORAS_VIGENCIA = 48;

    private const MOTIVOS = [
        'parcial' => 'Se leyó solo una parte del buzón. Entra a SOL para revisarlo completo.',
        'captcha' => 'SUNAT pidió un captcha. Entra a SOL para revisarlo.',
        'ingreso_rechazado' => 'SUNAT no aceptó el ingreso. Revisa el usuario y la clave en Clientes.',
        'ventana_pendiente' => 'SUNAT muestra una ventana por atender. Entra a SOL y ciérrala.',
        'sin_pagina' => 'SUNAT no respondió. Se intentará en la próxima revisión.',
        'sin_respuesta' => 'SUNAT no completó el ingreso. Se intentará en la próxima revisión.',
        'pagina_cambio' => 'No se reconoció la página de SUNAT. Avisa a soporte.',
        'error' => 'Falló la revisión. Se intentará en la próxima.',
    ];

    public function index()
    {
        if (!ClavesSol::autorizado(self::ROLES)) {
            return redirect()->to('/dashboard');
        }
        $clientes = \Config\Database::connect()->query("
            SELECT DISTINCT c.id, c.razon_social FROM clientes c
            JOIN sunat_notificaciones n ON n.cliente_id = c.id
            WHERE c.estado = 'activo' ORDER BY c.razon_social
        ")->getResult();

        return view('buzon_sunat/index', ['clientes' => $clientes, 'puedeEntrar' => ClavesSol::autorizado()]);
    }

    public function listar()
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $db = \Config\Database::connect();
        $estado = $this->request->getGet('estado');
        $bandeja = $this->request->getGet('bandeja');
        $clienteId = (int) $this->request->getGet('cliente');

        $consulta = $db->table('sunat_notificaciones n')
            ->select("n.id, n.cliente_id, n.bandeja, n.fecha, n.asunto, n.etiqueta, n.estado, n.atendida_at, c.razon_social, c.ruc,
                TRIM(CONCAT(COALESCE(u.nombres, ''), ' ', COALESCE(u.apellidos, ''))) AS atendida_por, cr.id IS NOT NULL AS tiene_clave", false)
            ->join('clientes c', "c.id = n.cliente_id AND c.estado = 'activo'")
            ->join('usuarios u', 'u.id = n.atendida_por', 'left')
            ->join('cliente_credenciales cr', "cr.cliente_id = c.id AND cr.tipo = 'sol'", 'left');
        if ($estado !== 'todas') {
            $consulta->where('n.estado', $estado === 'atendida' ? 'atendida' : 'nueva');
        }
        if (in_array($bandeja, ['mensajes', 'notificaciones'], true)) {
            $consulta->where('n.bandeja', $bandeja);
        }
        if ($clienteId) {
            $consulta->where('n.cliente_id', $clienteId);
        }
        $filas = $consulta->orderBy('n.fecha', 'DESC')->get()->getResult();
        foreach ($filas as $f) {
            $f->urgente = $this->esUrgente($f);
            $f->tiene_clave = (bool) $f->tiene_clave;
        }

        $nuevas = $db->query("
            SELECT n.asunto, n.etiqueta FROM sunat_notificaciones n
            JOIN clientes c ON c.id = n.cliente_id AND c.estado = 'activo'
            WHERE n.estado = 'nueva'
        ")->getResult();

        return $this->json([
            'data' => $filas,
            'nuevas' => count($nuevas),
            'urgentes' => count(array_filter($nuevas, fn ($n) => $this->esUrgente($n))),
            'sin_revisar' => $this->sinRevisar(),
            'ultima_revision' => $db->query('SELECT MAX(created_at) AS f FROM sunat_revisiones')->getRow()->f,
        ]);
    }

    /** Marca como atendida, o la devuelve a nueva si se marcó por error. */
    public function atender($id)
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $atendida = $this->request->getPost('atendida') === '1';
        $db = \Config\Database::connect();
        $db->table('sunat_notificaciones')
            ->where('id', (int) $id)
            ->where('estado', $atendida ? 'nueva' : 'atendida')
            ->update([
                'estado' => $atendida ? 'atendida' : 'nueva',
                'atendida_por' => $atendida ? session('user_id') : null,
                'atendida_at' => $atendida ? date('Y-m-d H:i:s') : null,
            ]);
        if (!$db->affectedRows()) {
            return $this->json(['success' => false, 'message' => 'Otra persona ya la cambió. Actualiza la lista.'], 409);
        }

        return $this->json(['success' => true]);
    }

    // Clientes con clave cuya última revisión falló, quedó incompleta, es antigua o no existe.
    private function sinRevisar(): array
    {
        $clientes = \Config\Database::connect()->query("
            SELECT c.id, c.razon_social, r.resultado, r.created_at
            FROM clientes c
            JOIN cliente_credenciales cr ON cr.cliente_id = c.id AND cr.tipo = 'sol'
            LEFT JOIN sunat_revisiones r ON r.id = (SELECT MAX(r2.id) FROM sunat_revisiones r2 WHERE r2.cliente_id = c.id)
            WHERE c.estado = 'activo' AND c.tipo = 'contable'
            ORDER BY c.razon_social
        ")->getResult();

        $limite = date('Y-m-d H:i:s', time() - self::HORAS_VIGENCIA * 3600);
        $pendientes = [];
        foreach ($clientes as $c) {
            if (!$c->resultado) {
                $motivo = 'Todavía no se ha revisado.';
            } elseif ($c->resultado !== 'ok') {
                $motivo = self::MOTIVOS[$c->resultado] ?? self::MOTIVOS['error'];
            } elseif ($c->created_at < $limite) {
                $motivo = 'La última revisión es del ' . date('d/m/Y H:i', strtotime($c->created_at)) . '.';
            } else {
                continue;
            }
            $pendientes[] = ['id' => (int) $c->id, 'cliente' => $c->razon_social, 'motivo' => $motivo];
        }

        return $pendientes;
    }

    private function esUrgente(object $n): bool
    {
        $texto = strtr(mb_strtolower($n->asunto . ' ' . $n->etiqueta), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u']);

        return (bool) preg_match(self::URGENTE, $texto);
    }

    private function rechazo()
    {
        if (!$this->request->isAJAX() || !ClavesSol::autorizado(self::ROLES)) {
            return $this->json(['success' => false, 'message' => 'No tienes permiso para ver el buzón.'], 403);
        }

        return null;
    }

    private function json(array $datos, int $estado = 200)
    {
        return $this->response->setStatusCode($estado)->setHeader('Cache-Control', 'no-store')->setJSON($datos);
    }
}
