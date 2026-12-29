<?php

namespace App\Controllers;

use App\Models\CarteraModel;
use CodeIgniter\Database\RawSql;

/** Buzón SOL de los clientes. Los datos los trae el robot (proyecto yupana-buzon). */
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

    /** Clientes con su resumen; al entrar a uno se ven sus notificaciones y mensajes. */
    public function index()
    {
        if (!ClavesSol::autorizado(self::ROLES)) {
            return redirect()->to('/home');
        }
        $clientes = $this->clientes();

        return view('buzon_sunat/index', [
            'clientes' => $clientes,
            'totales' => [
                'todos' => count($clientes),
                'urgentes' => count(array_filter($clientes, fn ($c) => $c->urgentes > 0)),
                'novedades' => count(array_filter($clientes, fn ($c) => $c->nuevas > 0)),
                'sin_revisar' => count(array_filter($clientes, fn ($c) => $c->motivo !== null)),
            ],
        ]);
    }

    public function cliente($id)
    {
        if (!ClavesSol::autorizado(self::ROLES)) {
            return redirect()->to('/home');
        }
        $cliente = $this->clientes((int) $id)[0] ?? null;
        if (!$cliente) {
            return redirect()->to('/buzon-sunat');
        }

        return view('buzon_sunat/cliente', [
            'cliente' => $cliente,
            'puedeEntrar' => $cliente->tiene_clave && ClavesSol::autorizado(),
        ]);
    }

    public function listar($clienteId)
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $filas = \Config\Database::connect()->table('sunat_notificaciones n')
            ->select("n.id, n.bandeja, n.fecha, n.asunto, n.etiqueta, n.estado, n.atendida_at,
                TRIM(CONCAT(COALESCE(u.nombres, ''), ' ', COALESCE(u.apellidos, ''))) AS atendida_por", false)
            ->join('clientes c', "c.id = n.cliente_id AND c.estado = 'activo'")
            ->join('usuarios u', 'u.id = n.atendida_por', 'left')
            ->where('n.cliente_id', (int) $clienteId)
            ->where(new RawSql(CarteraModel::condicion('n.cliente_id')))
            ->orderBy('n.fecha', 'DESC')->orderBy('n.id', 'DESC')
            ->get()->getResult();
        foreach ($filas as $f) {
            $f->urgente = $this->esUrgente($f);
        }

        return $this->json(['data' => $filas]);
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
            ->where(new RawSql(CarteraModel::condicion('cliente_id')))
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

    // Clientes con clave SOL o con avisos guardados: primero los urgentes, luego los que tienen novedades.
    private function clientes(?int $id = null): array
    {
        $db = \Config\Database::connect();
        $clientes = $db->query("
            SELECT c.id, c.razon_social, c.ruc, cr.id IS NOT NULL AS tiene_clave, r.resultado, r.created_at AS revisado_at
            FROM clientes c
            LEFT JOIN cliente_credenciales cr ON cr.cliente_id = c.id AND cr.tipo = 'sol'
            LEFT JOIN sunat_revisiones r ON r.id = (SELECT MAX(r2.id) FROM sunat_revisiones r2 WHERE r2.cliente_id = c.id)
            WHERE c.estado = 'activo'
                AND ((cr.id IS NOT NULL AND c.tipo = 'contable')
                    OR EXISTS (SELECT 1 FROM sunat_notificaciones n WHERE n.cliente_id = c.id))
                AND " . CarteraModel::condicion('c.id') . ($id ? ' AND c.id = ' . $id : '') . "
            ORDER BY c.razon_social
        ")->getResult();

        $nuevas = [];
        $consulta = $db->table('sunat_notificaciones')->select('cliente_id, bandeja, asunto, etiqueta')->where('estado', 'nueva');
        if ($id) {
            $consulta->where('cliente_id', $id);
        }
        foreach ($consulta->get()->getResult() as $n) {
            $nuevas[$n->cliente_id][] = $n;
        }

        $limite = date('Y-m-d H:i:s', time() - self::HORAS_VIGENCIA * 3600);
        foreach ($clientes as $c) {
            $suyas = $nuevas[$c->id] ?? [];
            $c->tiene_clave = (bool) $c->tiene_clave;
            $c->nuevas = count($suyas);
            $c->urgentes = count(array_filter($suyas, fn ($n) => $this->esUrgente($n)));
            $c->notificaciones = count(array_filter($suyas, fn ($n) => $n->bandeja === 'notificaciones'));
            $c->mensajes = $c->nuevas - $c->notificaciones;
            $c->motivo = $this->motivoSinRevisar($c, $limite);
        }
        usort($clientes, fn ($a, $b) => [$b->urgentes > 0, $b->nuevas > 0, $b->motivo !== null] <=> [$a->urgentes > 0, $a->nuevas > 0, $a->motivo !== null]);

        return $clientes;
    }

    // Por qué no se puede confiar en que el buzón esté al día; null si la última revisión fue completa y reciente.
    private function motivoSinRevisar(object $c, string $limite): ?string
    {
        if (!$c->tiene_clave) {
            return 'Ya no tiene clave SOL registrada. Agrégala en Clientes.';
        }
        if (!$c->resultado) {
            return 'Todavía no se ha revisado.';
        }
        if ($c->resultado !== 'ok') {
            return self::MOTIVOS[$c->resultado] ?? self::MOTIVOS['error'];
        }

        return $c->revisado_at < $limite ? 'La última revisión es antigua.' : null;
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
