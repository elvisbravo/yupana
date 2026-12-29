<?php

namespace App\Controllers;

use App\Models\CarteraModel;

class CuentasPorCobrar extends BaseController
{
    // Facturas, boletas y notas de débito generan deuda; las notas de crédito no.
    private const TIPOS_COBRABLES = "'01','03','08'";
    private const ESTADOS_EXCLUIDOS = "'anulado','baja','rechazado'";

    public function index()
    {
        return view('cuentas_por_cobrar/index');
    }

    public function listar()
    {
        $db = \Config\Database::connect();
        $ambiente = $this->ambienteSunat();

        $sql = "
            SELECT cl.id, cl.ruc, cl.razon_social, cl.tipo, c.moneda,
                   SUM(c.total - COALESCE(p.pagado, 0) > 0.005) AS facturas_pendientes,
                   SUM(c.total) AS facturado,
                   SUM(COALESCE(p.pagado, 0)) AS pagado,
                   SUM(c.total - COALESCE(p.pagado, 0)) AS saldo,
                   MIN(CASE WHEN c.total - COALESCE(p.pagado, 0) > 0.005 THEN c.fecha_emision END) AS mas_antigua,
                   GROUP_CONCAT(DISTINCT CASE WHEN c.total - COALESCE(p.pagado, 0) > 0.005 THEN c.periodo END ORDER BY c.periodo SEPARATOR ',') AS periodos_adeudados,
                   (SELECT MAX(pg.fecha_pago) FROM pagos pg
                      JOIN comprobantes_emitidos ce ON ce.id = pg.comprobante_id
                     WHERE pg.activo = 1 AND ce.cliente_id = cl.id) AS ultimo_pago
            FROM comprobantes_emitidos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id AND tc.codigo IN (" . self::TIPOS_COBRABLES . ")
            JOIN clientes cl ON cl.id = c.cliente_id
            LEFT JOIN (
                SELECT comprobante_id, SUM(monto) AS pagado
                FROM pagos WHERE activo = 1 AND comprobante_id IS NOT NULL
                GROUP BY comprobante_id
            ) p ON p.comprobante_id = c.id
            WHERE c.estado_sunat NOT IN (" . self::ESTADOS_EXCLUIDOS . ")
        ";
        $params = [$ambiente];
        $sql .= ' AND c.tipo_envio_sunat = ? AND ' . CarteraModel::condicion('cl.id');
        // Los clientes de facturación (compradores ocasionales) solo figuran mientras tengan saldo pendiente.
        $sql .= ' GROUP BY cl.id, cl.ruc, cl.razon_social, cl.tipo, c.moneda';
        $sql .= " HAVING cl.tipo = 'contable' OR saldo > 0.005";
        $sql .= ' ORDER BY saldo DESC, cl.razon_social';

        $rows = $db->query($sql, $params)->getResult();

        // Clientes activos sin facturas en este ambiente: se muestran sin deuda.
        $conFacturas = array_unique(array_map(fn ($r) => (int) $r->id, $rows));
        $sinFacturas = $db->query("
            SELECT cl.id, cl.ruc, cl.razon_social
            FROM clientes cl
            WHERE cl.estado = 'activo' AND cl.tipo = 'contable' AND " . CarteraModel::condicion('cl.id') . ($conFacturas ? ' AND cl.id NOT IN (' . implode(',', $conFacturas) . ')' : '') . "
            ORDER BY cl.razon_social
        ")->getResult();

        $data = [];
        foreach ($rows as $r) {
            $dias = $r->mas_antigua ? (int) floor((time() - strtotime($r->mas_antigua)) / 86400) : null;
            $data[] = [
                esc($r->razon_social) . ($r->tipo === 'facturacion' ? ' <span class="badge badge-soft-info ms-1">Facturación</span>' : ''),
                $r->ruc ?? '—',
                $this->periodosAdeudados($r->periodos_adeudados),
                (int) $r->facturas_pendientes,
                number_format($r->facturado, 2),
                number_format($r->pagado, 2),
                number_format($r->saldo, 2),
                $r->moneda,
                $this->badgeAntiguedad($dias),
                $r->ultimo_pago ?: '—',
                '<a class="btn btn-sm btn-soft-primary" href="' . base_url('cobros/cuentas/cliente/' . $r->id) . '">Ver cuenta</a>',
            ];
        }

        foreach ($sinFacturas as $r) {
            $data[] = [
                esc($r->razon_social),
                $r->ruc ?? '—',
                '—',
                0,
                '0.00',
                '0.00',
                '0.00',
                'PEN',
                '<span class="badge badge-soft-secondary">Sin deuda</span>',
                '—',
                '<a class="btn btn-sm btn-soft-primary" href="' . base_url('cobros/cuentas/cliente/' . $r->id) . '">Ver cuenta</a>',
            ];
        }

        // Orden de trabajo: por último dígito del RUC (0 al 9), luego por razón social; sin RUC al final.
        $digito = static function (array $fila): int {
            $ruc = (string) $fila[1];
            $ultimo = substr($ruc, -1);
            return ctype_digit($ultimo) ? (int) $ultimo : 10;
        };
        usort($data, static fn ($a, $b) => $digito($a) <=> $digito($b) ?: strcasecmp($a[0], $b[0]));

        return $this->response->setJSON(['data' => $data]);
    }

    public function cliente($clienteId)
    {
        $db = \Config\Database::connect();
        $cliente = $db->table('clientes')->where('id', (int) $clienteId)->get()->getRow();
        if (!$cliente || !CarteraModel::puedeVer($cliente->id)) {
            return redirect()->to('/cobros/cuentas');
        }

        $ambiente = $this->ambienteSunat();
        $filtroAmbiente = ' AND c.tipo_envio_sunat = ' . $db->escape($ambiente);

        $facturas = $db->query("
            SELECT c.id, c.serie, c.numero, c.fecha_emision, c.periodo, c.moneda, c.total, c.estado_sunat, c.estado_pago,
                   COALESCE(p.pagado, 0) AS pagado
            FROM comprobantes_emitidos c
            JOIN tipos_comprobante tc ON tc.id = c.tipo_comprobante_id AND tc.codigo IN (" . self::TIPOS_COBRABLES . ")
            LEFT JOIN (
                SELECT comprobante_id, SUM(monto) AS pagado
                FROM pagos WHERE activo = 1 AND comprobante_id IS NOT NULL
                GROUP BY comprobante_id
            ) p ON p.comprobante_id = c.id
            WHERE c.cliente_id = ? AND c.estado_sunat NOT IN (" . self::ESTADOS_EXCLUIDOS . ")" . $filtroAmbiente . "
            ORDER BY c.fecha_emision DESC, c.id DESC
        ", [$cliente->id])->getResult();

        $pagos = $db->query("
            SELECT pg.fecha_pago, pg.monto, pg.moneda, pg.numero_operacion, pg.banco, mp.nombre AS metodo_nombre,
                   c.serie, c.numero
            FROM pagos pg
            JOIN comprobantes_emitidos c ON c.id = pg.comprobante_id
            JOIN metodos_pago mp ON mp.id = pg.metodo_pago_id
            WHERE pg.activo = 1 AND c.cliente_id = ?" . $filtroAmbiente . "
            ORDER BY pg.fecha_pago DESC, pg.id DESC
        ", [$cliente->id])->getResult();

        $resumen = [];
        foreach ($facturas as $f) {
            $f->saldo = round((float) $f->total - (float) $f->pagado, 2);
            $f->dias = $f->saldo > 0.005 ? (int) floor((time() - strtotime($f->fecha_emision)) / 86400) : null;
            $m = $f->moneda;
            $resumen[$m] ??= ['facturado' => 0.0, 'pagado' => 0.0, 'saldo' => 0.0];
            $resumen[$m]['facturado'] += (float) $f->total;
            $resumen[$m]['pagado'] += (float) $f->pagado;
            $resumen[$m]['saldo'] += $f->saldo;
        }

        return view('cuentas_por_cobrar/cliente', [
            'cliente' => $cliente,
            'facturas' => $facturas,
            'pagos' => $pagos,
            'resumen' => $resumen,
            'ambiente' => $ambiente,
            'metodos' => $db->table('metodos_pago')->where('activo', 1)->orderBy('nombre')->get()->getResult(),
            'badgeAntiguedad' => fn ($dias) => $this->badgeAntiguedad($dias),
        ]);
    }

    private const MESES_CORTOS = [
        '01' => 'Ene', '02' => 'Feb', '03' => 'Mar', '04' => 'Abr', '05' => 'May', '06' => 'Jun',
        '07' => 'Jul', '08' => 'Ago', '09' => 'Set', '10' => 'Oct', '11' => 'Nov', '12' => 'Dic',
    ];

    // "2026-08,2026-09" => "Ago 2026, Set 2026"
    private function periodosAdeudados(?string $periodos): string
    {
        if (!$periodos) {
            return '—';
        }
        $etiquetas = [];
        foreach (explode(',', $periodos) as $periodo) {
            [$anio, $mes] = array_pad(explode('-', $periodo), 2, '');
            $etiquetas[] = (self::MESES_CORTOS[$mes] ?? $mes) . ' ' . $anio;
        }
        return esc(implode(', ', $etiquetas));
    }

    // Sin plazos de pago: la antigüedad se mide en días desde la emisión de la factura impaga más antigua.
    private function badgeAntiguedad(?int $dias): string
    {
        if ($dias === null) {
            return '<span class="badge badge-soft-success">Al día</span>';
        }
        $clase = $dias > 30 ? 'badge-soft-danger' : ($dias > 7 ? 'badge-soft-warning' : 'badge-soft-info');
        return '<span class="badge ' . $clase . '">' . $dias . ' días</span>';
    }
}
