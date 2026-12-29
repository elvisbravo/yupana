<?php

namespace App\Controllers;

use App\Models\CarteraModel;
use CodeIgniter\Database\RawSql;

class Regimenes extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $data['clientes'] = $db->table('clientes')->where('estado', 'activo')->where('tipo', 'contable')->where(new RawSql(CarteraModel::condicion('id')))->orderBy('razon_social')->get()->getResult();
        return view('regimenes/index', $data);
    }

    public function listar()
    {
        $db = \Config\Database::connect();
        $rows = $db->query("
            SELECT rh.*, cl.razon_social, rt.nombre as regimen_nombre, u.nombres as usuario_nombre
            FROM cliente_regimen_historial rh
            JOIN clientes cl ON cl.id = rh.cliente_id
            JOIN regimenes_tributarios rt ON rt.id = rh.regimen_id
            LEFT JOIN usuarios u ON u.id = rh.usuario_id
            WHERE " . CarteraModel::condicion('rh.cliente_id') . "
            ORDER BY cl.razon_social, rh.fecha_inicio DESC
        ")->getResult();

        $data = [];
        foreach ($rows as $r) {
            $fechaFin = $r->fecha_fin
                ? date('d/m/Y', strtotime($r->fecha_fin))
                : '<span class="badge badge-soft-success">Vigente</span>';

            $data[] = [
                esc($r->razon_social),
                esc($r->regimen_nombre),
                date('d/m/Y', strtotime($r->fecha_inicio)),
                $fechaFin,
                esc($r->motivo ?: '—'),
                esc($r->usuario_nombre ?: '—'),
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }
}
