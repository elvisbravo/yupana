<?php

namespace App\Controllers;

use App\Models\ClienteModel;

class Clientes extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $data['regimenes'] = $db->table('regimenes_tributarios')->where('activo', 1)->get()->getResult();
        $data['ubigeos'] = $db->table('ubigeos')->where('activo', 1)->orderBy('departamento, provincia, distrito')->get()->getResult();

        $data['puedeVerClaves'] = ClavesSol::autorizado();

        return view('clientes/index', $data);
    }

    public function listar()
    {
        $db = \Config\Database::connect();

        // Por defecto solo los clientes contables; "facturacion" son compradores registrados al emitirles un comprobante.
        $tipo = $this->request->getGet('tipo');
        $filtroTipo = in_array($tipo, ['facturacion', 'todos'], true) ? $tipo : 'contable';
        $condicionTipo = $filtroTipo === 'todos' ? '' : ' AND c.tipo = ' . $db->escape($filtroTipo);

        $clientes = $db->query("
            SELECT c.*,
                tm.monto AS tarifa_monto,
                tm.fecha_inicio AS tarifa_fecha_inicio,
                tm.moneda AS tarifa_moneda
            FROM clientes c
            LEFT JOIN tarifas_mensuales tm ON tm.cliente_id = c.id AND tm.activo = 1
                AND tm.fecha_inicio = (
                    SELECT MAX(tm2.fecha_inicio)
                    FROM tarifas_mensuales tm2
                    WHERE tm2.cliente_id = c.id AND tm2.activo = 1
                        AND tm2.fecha_inicio <= CURDATE()
                        AND (tm2.fecha_fin IS NULL OR tm2.fecha_fin >= CURDATE())
                )
            WHERE c.estado = 'activo'" . $condicionTipo . "
            ORDER BY c.created_at DESC
        ")->getResult();

        $regimenes = $db->table('regimenes_tributarios')->where('activo', 1)->get()->getResult();
        $mapa = [];
        foreach ($regimenes as $r) {
            $mapa[$r->id] = $r->nombre;
        }

        // Claves SOL: solo para los roles autorizados (se marca quienes aun no la tienen registrada).
        $puedeVerClaves = ClavesSol::autorizado();
        $conClave = $puedeVerClaves
            ? array_flip(array_column($db->table('cliente_credenciales')->select('cliente_id')->where('tipo', 'sol')->get()->getResultArray(), 'cliente_id'))
            : [];

        $data = [];
        foreach ($clientes as $c) {
            $nombre = esc($c->razon_social);
            $esFacturacion = $c->tipo === 'facturacion';
            if ($esFacturacion) {
                $nombre .= ' <span class="badge badge-soft-info ms-1">Facturación</span>';
            }

            $estados = ['activo' => 'success', 'inactivo' => 'secondary', 'suspendido' => 'warning', 'baja' => 'danger'];
            $estadoClase = $estados[$c->estado] ?? 'secondary';
            $estadoHtml = '<span class="badge badge-soft-' . $estadoClase . '">' . ucfirst($c->estado) . '</span>';

            $tarifaHtml = '—';
            if ($c->tarifa_monto) {
                $tarifaHtml = '<span class="badge badge-soft-success">' . number_format($c->tarifa_monto, 2) . '</span>';
            }

            $acciones = '<div class="dropdown">'
                . '<button class="btn btn-sm btn-soft-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i data-lucide="more-horizontal" style="width:14px;height:14px;"></i></button>'
                . '<ul class="dropdown-menu dropdown-menu-end">'
                . '<li><a class="dropdown-item editar-cliente" href="#" data-id="' . $c->id . '"><i data-lucide="pencil" class="me-2" style="width:14px;height:14px;"></i>Editar</a></li>'
                . ($esFacturacion
                    ? '<li><a class="dropdown-item convertir-cliente" href="#" data-id="' . $c->id . '"><i data-lucide="user-check" class="me-2" style="width:14px;height:14px;"></i>Convertir en cliente contable</a></li>'
                    : '<li><a class="dropdown-item regimen-cliente" href="#" data-id="' . $c->id . '"><i data-lucide="shield" class="me-2" style="width:14px;height:14px;"></i>Régimen Tributario</a></li>')
                . ($puedeVerClaves && !$esFacturacion && isset($conClave[$c->id])
                    ? '<li><a class="dropdown-item entrar-sol-cliente" href="#" data-id="' . $c->id . '"><i data-lucide="log-in" class="me-2" style="width:14px;height:14px;"></i>Entrar a SOL</a></li>'
                    : '')
                . ($puedeVerClaves && !$esFacturacion
                    ? '<li><a class="dropdown-item claves-sol-cliente" href="#" data-id="' . $c->id . '"><i data-lucide="key-round" class="me-2" style="width:14px;height:14px;"></i>Claves SOL</a></li>'
                    : '')
                . '<li><hr class="dropdown-divider"></li>'
                . '<li><a class="dropdown-item text-danger eliminar-cliente" href="#" data-id="' . $c->id . '"><i data-lucide="trash-2" class="me-2" style="width:14px;height:14px;"></i>Eliminar</a></li>'
                . '</ul></div>';

            // Columna SOL: el botón aparece solo si hay clave registrada; vacío significa que falta.
            $solHtml = $puedeVerClaves && !$esFacturacion && isset($conClave[$c->id])
                ? '<button type="button" class="btn btn-sm btn-soft-success text-nowrap entrar-sol-cliente" data-id="' . $c->id . '" title="Entrar a SUNAT SOL"><i class="ti ti-login me-1"></i>Entrar</button>'
                : '';

            $data[] = [
                $c->ruc ?: '—',
                $nombre,
                esc($c->telefono ?: '—'),
                $tarifaHtml,
                esc($mapa[$c->regimen_actual_id] ?? '—'),
                $estadoHtml,
                $solHtml,
                $acciones,
                $c->id,
            ];
        }

        return $this->response->setJSON(['data' => $data]);
    }

    public function obtener($id)
    {
        $model = new ClienteModel();
        $cliente = $model->find($id);

        if (!$cliente) {
            return $this->response->setJSON(['error' => 'Cliente no encontrado.']);
        }

        $db = \Config\Database::connect();
        $hoy = date('Y-m-d');
        $tarifa = $db->table('tarifas_mensuales')
            ->where('cliente_id', $id)
            ->where('activo', 1)
            ->where('fecha_inicio <=', $hoy)
            ->groupStart()
                ->where('fecha_fin', null)
                ->orWhere('fecha_fin >=', $hoy)
            ->groupEnd()
            ->orderBy('fecha_inicio', 'DESC')
            ->get()->getRow();

        $cliente->monto_mensual = $tarifa ? (float)$tarifa->monto : null;
        $cliente->tarifa_fecha_inicio = $tarifa ? $tarifa->fecha_inicio : null;

        return $this->response->setJSON($cliente);
    }

    public function guardar()
    {
        $model = new ClienteModel();

        // Un RUC que ya existe como cliente de facturación se convierte, no se vuelve a crear.
        $rucNuevo = trim((string) $this->request->getPost('ruc'));
        if ($rucNuevo !== '') {
            $existente = \Config\Database::connect()->table('clientes')->where('ruc', $rucNuevo)->get()->getRow();
            if ($existente && $existente->tipo === 'facturacion') {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Este RUC ya está registrado como cliente de facturación (' . $existente->razon_social . '). Use el filtro "Facturación" y la acción "Convertir en cliente contable".',
                ]);
            }
        }

        if (!$this->validate($model->validationRules, $model->validationMessages)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error de validación.',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $data = $this->request->getPost();
        unset($data['tipo']); // el tipo no se cambia desde el formulario
        $data['usuario_registro_id'] = session('user_id');
        $data['presenta_balance'] = $this->request->getPost('presenta_balance') ? 1 : 0;
        $model->save($data);
        $clienteId = $model->getInsertID();

        $monto = $this->request->getPost('monto_mensual');
        $fechaInicio = $this->request->getPost('tarifa_fecha_inicio') ?: $data['fecha_alta'];

        if ($monto && $clienteId) {
            $db->table('tarifas_mensuales')->insert([
                'cliente_id'  => $clienteId,
                'monto'       => $monto,
                'moneda'      => 'PEN',
                'fecha_inicio' => $fechaInicio,
                'usuario_id'  => session('user_id'),
            ]);
        }

        $regimenId = $data['regimen_actual_id'] ?? null;
        if ($regimenId && $clienteId) {
            $db->table('cliente_regimen_historial')->insert([
                'cliente_id'  => $clienteId,
                'regimen_id'  => $regimenId,
                'fecha_inicio' => $fechaInicio,
                'usuario_id'  => session('user_id'),
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No se pudo registrar el cliente.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Cliente registrado correctamente.',
        ]);
    }

    public function actualizar($id)
    {
        $model = new ClienteModel();

        $cliente = $model->find($id);
        if (!$cliente) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cliente no encontrado.',
            ]);
        }

        $rules = $model->validationRules;
        $rules['ruc'] = 'permit_empty|exact_length[11]|is_unique[clientes.ruc,id,' . $id . ']';
        // Al editar, la fecha de alta no es obligatoria: si llega vacía se conserva la guardada.
        $rules['fecha_alta'] = 'permit_empty|valid_date';

        if (!$this->validate($rules, $model->validationMessages)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Error de validación.',
                'errors'  => $this->validator->getErrors(),
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        // Solo se actualizan los campos que el formulario muestra al editar. Régimen, tipo de renta, balance
        // y tarifa van ocultos (y vacíos) en ese modo: se cambian desde sus propias opciones.
        $data = $this->request->getPost();
        $editables = ['ruc', 'razon_social', 'nombre_comercial', 'email', 'telefono', 'fecha_alta',
            'direccion', 'ubigeo_id', 'referencia', 'observaciones'];
        $update = array_intersect_key($data, array_flip($editables));
        if (empty($update['fecha_alta'])) {
            unset($update['fecha_alta']);
        }
        if (array_key_exists('ubigeo_id', $update) && $update['ubigeo_id'] === '') {
            $update['ubigeo_id'] = null;
        }
        if (!empty($data['regimen_actual_id'])) {
            $update['regimen_actual_id'] = $data['regimen_actual_id'];
        }
        // Ya se validó arriba con las reglas de edición (RUC único excluyendo a este cliente).
        if ($update && $model->skipValidation(true)->update($id, $update) === false) {
            $db->transRollback();
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No se pudo actualizar el cliente.',
                'errors'  => $model->errors(),
            ]);
        }

        $monto = $this->request->getPost('monto_mensual');
        $fechaInicio = $this->request->getPost('tarifa_fecha_inicio');

        if ($monto && $fechaInicio) {
            $fechaCierre = date('Y-m-d', strtotime($fechaInicio . ' -1 day'));
            $db->table('tarifas_mensuales')->where('cliente_id', $id)->where('fecha_fin', null)->update(['fecha_fin' => $fechaCierre]);

            $db->table('tarifas_mensuales')->insert([
                'cliente_id'  => $id,
                'monto'       => $monto,
                'moneda'      => 'PEN',
                'fecha_inicio' => $fechaInicio,
                'usuario_id'  => session('user_id'),
            ]);
        }

        $regimenId = $data['regimen_actual_id'] ?? null;
        if ($regimenId) {
            $db->table('cliente_regimen_historial')->where('cliente_id', $id)->where('fecha_fin', null)->update(['fecha_fin' => date('Y-m-d')]);

            $db->table('cliente_regimen_historial')->insert([
                'cliente_id'  => $id,
                'regimen_id'  => $regimenId,
                'fecha_inicio' => $fechaInicio ?: date('Y-m-d'),
                'usuario_id'  => session('user_id'),
            ]);
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'No se pudo actualizar el cliente.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Cliente actualizado correctamente.',
        ]);
    }

    // Pasa un cliente de facturación (comprador registrado al emitirle un comprobante) a cliente contable.
    public function convertir($id)
    {
        $model = new ClienteModel();
        $cliente = $model->find($id);

        if (!$cliente) {
            return $this->response->setJSON(['success' => false, 'message' => 'Cliente no encontrado.']);
        }
        if ($cliente->tipo === 'contable') {
            return $this->response->setJSON(['success' => true, 'message' => 'El cliente ya es contable.']);
        }

        $model->update($id, ['tipo' => 'contable']);

        return $this->response->setJSON(['success' => true, 'message' => 'Cliente convertido en cliente contable.']);
    }

    public function eliminar($id)
    {
        $model = new ClienteModel();
        $cliente = $model->find($id);

        if (!$cliente) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Cliente no encontrado.',
            ]);
        }

        $model->update($id, ['estado' => 'inactivo', 'usuario_id_eliminado' => session('user_id')]);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Cliente desactivado correctamente.',
        ]);
    }
}
