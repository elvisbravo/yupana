<?php

namespace App\Controllers;

use App\Models\CarteraModel;

class PagosComprobantes extends BaseController
{
    public function listar($comprobanteId)
    {
        $db = \Config\Database::connect();

        $comprobante = $this->obtenerComprobante($db, (int) $comprobanteId);
        if (!$comprobante || !CarteraModel::puedeVer($comprobante->cliente_id)) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Comprobante no encontrado.']);
        }

        $pagos = $db->query("
            SELECT p.id, p.fecha_pago, p.monto, p.moneda, p.numero_operacion, p.banco, p.observaciones, mp.nombre AS metodo_nombre
            FROM pagos p
            JOIN metodos_pago mp ON mp.id = p.metodo_pago_id
            WHERE p.comprobante_id = ? AND p.activo = 1
            ORDER BY p.fecha_pago DESC, p.id DESC
        ", [$comprobante->id])->getResult();

        return $this->response->setJSON([
            'success' => true,
            'comprobante' => $this->resumen($db, $comprobante),
            'pagos' => $pagos,
        ]);
    }

    public function guardar($comprobanteId)
    {
        $db = \Config\Database::connect();
        $post = $this->request->getPost();

        $rules = [
            'metodo_pago_id' => 'required|integer',
            'fecha_pago' => 'required|valid_date[Y-m-d]',
            'monto' => 'required|numeric|greater_than[0]',
            'numero_operacion' => 'permit_empty|max_length[80]',
            'banco' => 'permit_empty|max_length[80]',
        ];
        if (!$this->validate($rules)) {
            return $this->response->setJSON(['success' => false, 'errors' => $this->validator->getErrors()]);
        }

        if ($post['fecha_pago'] > date('Y-m-d')) {
            return $this->response->setJSON(['success' => false, 'message' => 'La fecha de pago no puede ser futura.']);
        }

        $metodo = $db->table('metodos_pago')->where('id', $post['metodo_pago_id'])->where('activo', 1)->get()->getRow();
        if (!$metodo) {
            return $this->response->setJSON(['success' => false, 'message' => 'Método de pago no válido.']);
        }

        $db->transStart();

        // Bloquea el comprobante para que dos pagos simultáneos no sobrepasen el total.
        $comprobante = $db->query('SELECT * FROM comprobantes_emitidos WHERE id = ? FOR UPDATE', [(int) $comprobanteId])->getRow();
        if (!$comprobante || !CarteraModel::puedeVer($comprobante->cliente_id)) {
            $db->transComplete();
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Comprobante no encontrado.']);
        }
        if (in_array($comprobante->estado_sunat, ['anulado', 'baja'], true)) {
            $db->transComplete();
            return $this->response->setJSON(['success' => false, 'message' => 'No se puede registrar pagos en un comprobante anulado o dado de baja.']);
        }

        $saldo = $this->saldo($db, $comprobante);
        $monto = round((float) $post['monto'], 2);
        if ($monto > $saldo + 0.001) {
            $db->transComplete();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'El monto (' . number_format($monto, 2) . ') supera el saldo pendiente (' . number_format($saldo, 2) . ').',
            ]);
        }

        $db->table('pagos')->insert([
            'comprobante_id' => $comprobante->id,
            'metodo_pago_id' => $metodo->id,
            'fecha_pago' => $post['fecha_pago'],
            'monto' => $monto,
            'moneda' => $comprobante->moneda,
            'numero_operacion' => trim($post['numero_operacion'] ?? '') ?: null,
            'banco' => trim($post['banco'] ?? '') ?: null,
            'observaciones' => trim($post['observaciones'] ?? '') ?: null,
            'usuario_id' => session('user_id'),
        ]);

        $this->recalcular($db, $comprobante);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['success' => false, 'message' => 'No se pudo registrar el pago.']);
        }

        return $this->response->setJSON(['success' => true, 'message' => 'Pago registrado correctamente.']);
    }

    public function eliminar($pagoId)
    {
        $db = \Config\Database::connect();

        $pago = $db->table('pagos')->where('id', (int) $pagoId)->where('activo', 1)->where('comprobante_id IS NOT NULL')->get()->getRow();
        if (!$pago) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Pago no encontrado.']);
        }

        $db->transStart();
        $comprobante = $db->query('SELECT * FROM comprobantes_emitidos WHERE id = ? FOR UPDATE', [$pago->comprobante_id])->getRow();
        if (!$comprobante || !CarteraModel::puedeVer($comprobante->cliente_id)) {
            $db->transComplete();
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Pago no encontrado.']);
        }
        $db->table('pagos')->where('id', $pago->id)->update(['activo' => 0]);
        $this->recalcular($db, $comprobante);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON(['success' => false, 'message' => 'No se pudo eliminar el pago.']);
        }

        return $this->response->setJSON(['success' => true, 'message' => 'Pago eliminado correctamente.']);
    }

    private function obtenerComprobante($db, int $id)
    {
        return $db->query("
            SELECT c.*, cl.razon_social
            FROM comprobantes_emitidos c
            LEFT JOIN clientes cl ON cl.id = c.cliente_id
            WHERE c.id = ?
        ", [$id])->getRow();
    }

    private function pagado($db, int $comprobanteId): float
    {
        $row = $db->query('SELECT COALESCE(SUM(monto), 0) AS total FROM pagos WHERE comprobante_id = ? AND activo = 1', [$comprobanteId])->getRow();
        return round((float) $row->total, 2);
    }

    private function saldo($db, $comprobante): float
    {
        return round((float) $comprobante->total - $this->pagado($db, $comprobante->id), 2);
    }

    private function recalcular($db, $comprobante): void
    {
        $pagado = $this->pagado($db, $comprobante->id);
        $total = round((float) $comprobante->total, 2);

        $estado = 'no_pagado';
        if ($pagado > 0) {
            $estado = $pagado + 0.001 >= $total ? 'pagado' : 'parcial';
        }

        $db->table('comprobantes_emitidos')->where('id', $comprobante->id)->update(['estado_pago' => $estado]);
    }

    private function resumen($db, $comprobante): array
    {
        $pagado = $this->pagado($db, $comprobante->id);
        return [
            'id' => (int) $comprobante->id,
            'comprobante' => numero_comprobante($comprobante->serie, $comprobante->numero),
            'cliente' => $comprobante->razon_social,
            'moneda' => $comprobante->moneda,
            'total' => round((float) $comprobante->total, 2),
            'pagado' => $pagado,
            'saldo' => round((float) $comprobante->total - $pagado, 2),
            'estado_pago' => $comprobante->estado_pago,
            'estado_sunat' => $comprobante->estado_sunat,
        ];
    }
}
