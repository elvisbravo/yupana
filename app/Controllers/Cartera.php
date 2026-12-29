<?php

namespace App\Controllers;

use App\Models\CarteraModel;

/** Reparto de los clientes entre las personas del estudio. */
class Cartera extends BaseController
{
    private const ROLES = ['ADMIN', 'SOCIO'];

    public function index()
    {
        if (!ClavesSol::autorizado(self::ROLES)) {
            return redirect()->to('/home');
        }

        return view('cartera/index', ['restringida' => CarteraModel::activada()]);
    }

    public function datos()
    {
        return $this->rechazo() ?? $this->json(['success' => true] + $this->estado());
    }

    public function asignar()
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $ids = array_values(array_unique(array_map('intval', (array) $this->request->getPost('clientes'))));
        $tipo = $this->request->getPost('tipo');
        $usuarioId = (int) $this->request->getPost('usuario_id');
        $model = new CarteraModel();

        if (!in_array($tipo, ['responsable', 'apoyo'], true)) {
            return $this->error('Elige si será responsable o apoyo.');
        }
        if (!$ids || array_diff($ids, array_map('intval', array_column($model->clientes(), 'id')))) {
            return $this->error('Marca al menos un cliente contable activo.');
        }
        if (!$this->puedeRecibir($model, $usuarioId, $tipo)) {
            return $this->error('Esa persona no puede ser ' . $tipo . '.');
        }
        $cambios = $model->asignar($ids, $usuarioId, $tipo, (int) session('user_id'));

        return $this->json(['success' => true, 'cambios' => $cambios] + $this->estado());
    }

    public function quitar()
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $cambios = (new CarteraModel())->quitar(
            (int) $this->request->getPost('cliente_id'),
            (int) $this->request->getPost('usuario_id'),
            (int) session('user_id')
        );

        return $this->json(['success' => true, 'cambios' => $cambios] + $this->estado());
    }

    public function pasar()
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $de = (int) $this->request->getPost('de');
        $a = (int) $this->request->getPost('a');
        $model = new CarteraModel();
        if (!$de || $de === $a) {
            return $this->error('Elige dos personas distintas.');
        }
        if (!$this->puedeRecibir($model, $a, 'responsable')) {
            return $this->error('Esa persona no puede ser responsable.');
        }
        $cambios = $model->pasar($de, $a, (int) session('user_id'));

        return $this->json(['success' => true, 'cambios' => $cambios] + $this->estado());
    }

    /** Enciende o apaga "cada uno ve solo sus clientes". */
    public function restringir()
    {
        if ($error = $this->rechazo()) {
            return $error;
        }
        $activa = $this->request->getPost('activa') === '1' ? 1 : 0;
        \Config\Database::connect()->query('UPDATE empresa SET cartera_restringida = ? ORDER BY id LIMIT 1', [$activa]);

        return $this->json(['success' => true, 'activa' => (bool) $activa] + $this->estado());
    }

    private function puedeRecibir(CarteraModel $model, int $usuarioId, string $tipo): bool
    {
        foreach ($model->personas() as $p) {
            if ((int) $p->id === $usuarioId) {
                return $p->estado === 'activo' && ($tipo === 'apoyo' || in_array($p->rol, CarteraModel::ROLES_RESPONSABLE, true));
            }
        }

        return false;
    }

    private function estado(): array
    {
        $model = new CarteraModel();
        $asignado = $model->porCliente();

        return [
            'personas' => array_map(fn ($p) => [
                'id' => (int) $p->id,
                'nombre' => $p->nombre,
                'rol' => $p->rol_nombre,
                'activo' => $p->estado === 'activo',
                'responsable' => in_array($p->rol, CarteraModel::ROLES_RESPONSABLE, true),
            ], $model->personas()),
            'clientes' => array_map(fn ($c) => [
                'id' => (int) $c->id,
                'ruc' => (string) $c->ruc,
                'nombre' => (string) $c->razon_social,
                'responsable' => isset($asignado[$c->id]['responsable']) ? (int) $asignado[$c->id]['responsable']->usuario_id : null,
                'apoyos' => array_map(fn ($f) => (int) $f->usuario_id, $asignado[$c->id]['apoyos'] ?? []),
            ], $model->clientes()),
        ];
    }

    private function rechazo()
    {
        if (!$this->request->isAJAX() || !ClavesSol::autorizado(self::ROLES)) {
            return $this->error('No tienes permiso para repartir la cartera.', 403);
        }

        return null;
    }

    private function error(string $mensaje, int $estado = 422)
    {
        return $this->json(['success' => false, 'message' => $mensaje], $estado);
    }

    private function json(array $datos, int $estado = 200)
    {
        return $this->response->setStatusCode($estado)->setHeader('Cache-Control', 'no-store')->setJSON($datos);
    }
}
