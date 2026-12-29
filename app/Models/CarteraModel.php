<?php

namespace App\Models;

use CodeIgniter\Model;

/** Quién lleva a cada cliente: un responsable y varios apoyos. Los cambios cierran la fila anterior y conservan el historial. */
class CarteraModel extends Model
{
    public const ROLES_RESPONSABLE = ['ADMIN', 'SOCIO', 'CONTADOR'];

    protected $table      = 'cliente_responsables';
    protected $returnType = 'object';

    // Ven todos los clientes aunque la restricción esté encendida.
    public const ROLES_VEN_TODO = ['ADMIN', 'SOCIO'];

    /** ¿Está encendido "cada uno ve solo sus clientes"? */
    public static function activada(): bool
    {
        $empresa = \Config\Database::connect()->query('SELECT * FROM empresa ORDER BY id LIMIT 1')->getRow();

        return (bool) ($empresa->cartera_restringida ?? 0);
    }

    /** ¿La persona de la sesión ve solo sus clientes? */
    public static function restringe(): bool
    {
        $rol = \Config\Database::connect()->table('roles')->select('codigo')->where('id', (int) session('rol_id'))->get()->getRow();

        return !($rol && in_array($rol->codigo, self::ROLES_VEN_TODO, true)) && self::activada();
    }

    /**
     * Condición SQL que deja solo los clientes que la persona de la sesión puede ver. $columna es la del id del cliente.
     * Los de tipo facturación (compradores ocasionales) no se reparten: los ven todos.
     */
    public static function condicion(string $columna): string
    {
        if (!self::restringe()) {
            return '1 = 1';
        }

        return $columna . " IN (SELECT car_c.id FROM clientes car_c WHERE car_c.tipo = 'facturacion'
            OR EXISTS (SELECT 1 FROM cliente_responsables car_r
                WHERE car_r.cliente_id = car_c.id AND car_r.hasta IS NULL AND car_r.usuario_id = " . (int) session('user_id') . '))';
    }

    public static function puedeVer($clienteId): bool
    {
        return !self::restringe() || (bool) \Config\Database::connect()
            ->query('SELECT 1 FROM clientes c WHERE c.id = ? AND ' . self::condicion('c.id'), [(int) $clienteId])->getRow();
    }

    /** Id de quien es responsable del cliente (activo), o null. */
    public static function responsableDe($clienteId): ?int
    {
        $fila = $clienteId ? \Config\Database::connect()->query("
            SELECT u.id FROM cliente_responsables cr JOIN usuarios u ON u.id = cr.usuario_id AND u.estado = 'activo'
            WHERE cr.cliente_id = ? AND cr.tipo = 'responsable' AND cr.hasta IS NULL LIMIT 1", [(int) $clienteId])->getRow() : null;

        return $fila ? (int) $fila->id : null;
    }

    /** Quien registra un cliente y ve solo los suyos se queda con él: responsable si su rol lo permite, si no apoyo. */
    public static function asignarAlCreador(int $clienteId): void
    {
        if (!self::restringe() || self::tieneAsignado($clienteId)) {
            return;
        }
        $rol = \Config\Database::connect()->table('roles')->select('codigo')->where('id', (int) session('rol_id'))->get()->getRow();
        $tipo = $rol && in_array($rol->codigo, self::ROLES_RESPONSABLE, true) ? 'responsable' : 'apoyo';
        (new self())->asignar([$clienteId], (int) session('user_id'), $tipo, (int) session('user_id'));
    }

    private static function tieneAsignado(int $clienteId): bool
    {
        return (bool) \Config\Database::connect()->table('cliente_responsables')
            ->where(['cliente_id' => $clienteId, 'usuario_id' => (int) session('user_id')])->where('hasta', null)->countAllResults();
    }

    /** Asignaciones vigentes por cliente: [cliente_id => ['responsable' => fila|null, 'apoyos' => [filas]]]. */
    public function porCliente(): array
    {
        $filas = $this->db->query("
            SELECT cr.cliente_id, cr.usuario_id, cr.tipo, TRIM(CONCAT(u.nombres, ' ', u.apellidos)) AS nombre
            FROM cliente_responsables cr
            JOIN usuarios u ON u.id = cr.usuario_id
            WHERE cr.hasta IS NULL
            ORDER BY nombre
        ")->getResult();

        $mapa = [];
        foreach ($filas as $f) {
            $mapa[$f->cliente_id] ??= ['responsable' => null, 'apoyos' => []];
            if ($f->tipo === 'responsable') {
                $mapa[$f->cliente_id]['responsable'] = $f;
            } else {
                $mapa[$f->cliente_id]['apoyos'][] = $f;
            }
        }

        return $mapa;
    }

    /** Usuarios activos, más los inactivos que todavía tienen clientes (para poder pasar su cartera). */
    public function personas(): array
    {
        return $this->db->query("
            SELECT u.id, TRIM(CONCAT(u.nombres, ' ', u.apellidos)) AS nombre, r.codigo AS rol, r.nombre AS rol_nombre, u.estado
            FROM usuarios u
            JOIN roles r ON r.id = u.rol_id
            WHERE u.estado = 'activo'
                OR EXISTS (SELECT 1 FROM cliente_responsables cr WHERE cr.usuario_id = u.id AND cr.hasta IS NULL)
            ORDER BY FIELD(r.codigo, 'ADMIN', 'SOCIO', 'CONTADOR', 'ASISTENTE', 'PRACT'), nombre
        ")->getResult();
    }

    /** Clientes que entran en la cartera: contables y activos. */
    public function clientes(): array
    {
        return $this->db->table('clientes')->select('id, ruc, razon_social')
            ->where('tipo', 'contable')->where('estado', 'activo')
            ->orderBy('razon_social')->get()->getResult();
    }

    /** Devuelve cuántos clientes cambiaron. */
    public function asignar(array $clienteIds, int $usuarioId, string $tipo, int $por): int
    {
        $this->db->transException(true)->transStart();
        $cambios = 0;
        foreach ($this->bloquear($clienteIds) as $clienteId) {
            $cambios += $this->asignarUno($clienteId, $usuarioId, $tipo, $por);
        }
        $this->db->transComplete();

        return $cambios;
    }

    public function quitar(int $clienteId, int $usuarioId, int $por): int
    {
        return $this->cerrar(['cliente_id' => $clienteId, 'usuario_id' => $usuarioId], $por);
    }

    /** Pasa los clientes de los que una persona es responsable. Sus apoyos no cambian. */
    public function pasar(int $de, int $a, int $por): int
    {
        $this->db->transException(true)->transStart();
        $ids = array_column($this->db->table($this->table)->select('cliente_id')
            ->where(['usuario_id' => $de, 'tipo' => 'responsable'])->where('hasta', null)->get()->getResultArray(), 'cliente_id');
        $cambios = 0;
        foreach ($this->bloquear($ids) as $clienteId) {
            $cambios += $this->asignarUno($clienteId, $a, 'responsable', $por);
        }
        $this->db->transComplete();

        return $cambios;
    }

    /** Bloquea los clientes para que dos personas repartiendo a la vez no dejen dos responsables. */
    private function bloquear(array $ids): array
    {
        if (!$ids) {
            return [];
        }

        return array_map('intval', array_column(
            $this->db->query('SELECT id FROM clientes WHERE id IN ? ORDER BY id FOR UPDATE', [$ids])->getResultArray(),
            'id'
        ));
    }

    private function asignarUno(int $clienteId, int $usuarioId, string $tipo, int $por): int
    {
        $actual = $this->db->table($this->table)->select('tipo')
            ->where(['cliente_id' => $clienteId, 'usuario_id' => $usuarioId])->where('hasta', null)->get()->getRow();
        // Ya lo tiene, o es el responsable y no puede ser además apoyo.
        if ($actual && ($actual->tipo === $tipo || $tipo === 'apoyo')) {
            return 0;
        }
        if ($tipo === 'responsable') {
            $this->cerrar(['cliente_id' => $clienteId, 'tipo' => 'responsable'], $por);
            $this->cerrar(['cliente_id' => $clienteId, 'usuario_id' => $usuarioId], $por);
        }
        $this->db->table($this->table)->insert([
            'cliente_id' => $clienteId, 'usuario_id' => $usuarioId, 'tipo' => $tipo,
            'desde' => date('Y-m-d H:i:s'), 'asignado_por' => $por,
        ]);

        return 1;
    }

    private function cerrar(array $condicion, int $por): int
    {
        $this->db->table($this->table)->where($condicion)->where('hasta', null)
            ->update(['hasta' => date('Y-m-d H:i:s'), 'cerrado_por' => $por]);

        return $this->db->affectedRows();
    }
}
