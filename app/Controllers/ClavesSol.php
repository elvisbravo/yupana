<?php

namespace App\Controllers;

use App\Models\CarteraModel;

/**
 * Usuario y clave SOL de los clientes. La clave se guarda cifrada, solo se entrega a pedido
 * (mostrar o copiar), solo a los roles autorizados, y cada acceso queda registrado.
 */
class ClavesSol extends BaseController
{
    public const ROLES = ['ADMIN', 'SOCIO', 'CONTADOR'];

    /** ¿El rol de la sesión está entre los indicados? Por defecto, los que ven y cambian claves. */
    public static function autorizado(array $roles = self::ROLES): bool
    {
        $rol = \Config\Database::connect()->table('roles')->select('codigo')->where('id', (int) session('rol_id'))->get()->getRow();

        return $rol && in_array($rol->codigo, $roles, true);
    }

    /** Datos para la ventana. Nunca incluye la clave. */
    public function ver($clienteId)
    {
        if ($error = $this->rechazo((int) $clienteId)) {
            return $error;
        }
        $db = \Config\Database::connect();
        $cliente = $db->table('clientes')->select('id, ruc, razon_social')->where('id', (int) $clienteId)->get()->getRow();
        if (!$cliente) {
            return $this->error('Cliente no encontrado.', 404);
        }

        $credencial = $db->query("
            SELECT cr.usuario, cr.updated_at, TRIM(CONCAT(COALESCE(u.nombres, ''), ' ', COALESCE(u.apellidos, ''))) AS actualizado_por
            FROM cliente_credenciales cr
            LEFT JOIN usuarios u ON u.id = cr.usuario_id
            WHERE cr.cliente_id = ? AND cr.tipo = 'sol'
        ", [$cliente->id])->getRow();

        return $this->json([
            'success' => true,
            'cliente' => ['id' => (int) $cliente->id, 'ruc' => $cliente->ruc, 'razon_social' => $cliente->razon_social],
            'tiene_clave' => (bool) $credencial,
            'usuario' => $credencial->usuario ?? '',
            'actualizado_at' => $credencial->updated_at ?? null,
            'actualizado_por' => $credencial->actualizado_por ?? null,
        ]);
    }

    /** Entrega la clave para mostrarla, copiarla o entrar a SOL con la extensión, y lo registra. */
    public function revelar($clienteId)
    {
        if ($error = $this->rechazo((int) $clienteId)) {
            return $error;
        }
        $accion = $this->request->getPost('accion');
        $accion = in_array($accion, ['copiar', 'ingresar'], true) ? $accion : 'ver';
        $db = \Config\Database::connect();
        $credencial = $db->table('cliente_credenciales')->where('cliente_id', (int) $clienteId)->where('tipo', 'sol')->get()->getRow();
        if (!$credencial) {
            return $this->error('Este cliente aún no tiene clave registrada.', 404);
        }

        try {
            $clave = service('encrypter')->decrypt(base64_decode($credencial->clave_cifrada));
        } catch (\Exception $e) {
            return $this->error('No se pudo descifrar la clave: revisa que encryption.key sea la misma con la que se guardó.', 500);
        }

        $respuesta = ['success' => true, 'clave' => $clave];
        if ($accion === 'ingresar') {
            $cliente = $db->table('clientes')->select('ruc')->where('id', (int) $clienteId)->get()->getRow();
            if (!$cliente || strlen((string) $cliente->ruc) !== 11) {
                return $this->error('El cliente no tiene un RUC de 11 dígitos.');
            }
            $respuesta += ['ruc' => $cliente->ruc, 'usuario' => $credencial->usuario];
        }

        $this->registrar((int) $clienteId, $accion);

        return $this->json($respuesta);
    }

    /** Crea o actualiza. Al editar, si la clave llega vacía se conserva la guardada. */
    public function guardar($clienteId)
    {
        if ($error = $this->rechazo((int) $clienteId)) {
            return $error;
        }
        $usuario = trim((string) $this->request->getPost('usuario'));
        $clave = (string) $this->request->getPost('clave');
        $this->olvidarPost();

        $db = \Config\Database::connect();
        if (!$db->table('clientes')->where('id', (int) $clienteId)->countAllResults()) {
            return $this->error('Cliente no encontrado.', 404);
        }
        $actual = $db->table('cliente_credenciales')->where('cliente_id', (int) $clienteId)->where('tipo', 'sol')->get()->getRow();

        if ($usuario === '' || mb_strlen($usuario) > 100) {
            return $this->error('Ingresa el usuario SOL.');
        }
        if (!$actual && $clave === '') {
            return $this->error('Ingresa la clave SOL.');
        }
        if (mb_strlen($clave) > 100) {
            return $this->error('La clave es demasiado larga.');
        }

        $datos = ['usuario' => $usuario, 'usuario_id' => session('user_id'), 'updated_at' => date('Y-m-d H:i:s')];
        if ($clave !== '') {
            $datos['clave_cifrada'] = base64_encode(service('encrypter')->encrypt($clave));
        }

        if ($actual) {
            $db->table('cliente_credenciales')->where('id', $actual->id)->update($datos);
        } else {
            $db->table('cliente_credenciales')->insert($datos + [
                'cliente_id' => (int) $clienteId,
                'tipo' => 'sol',
                'created_at' => $datos['updated_at'],
            ]);
        }
        $this->registrar((int) $clienteId, $actual ? 'editar' : 'crear');

        return $this->json(['success' => true, 'message' => 'Claves guardadas.']);
    }

    // Solo peticiones de la propia aplicación (AJAX), de roles autorizados y sobre clientes que la persona puede ver.
    private function rechazo(int $clienteId)
    {
        if (!$this->request->isAJAX()) {
            return $this->error('Petición no permitida.', 403);
        }
        if (!self::autorizado()) {
            return $this->error('Tu rol no tiene permiso para ver o cambiar claves SOL.', 403);
        }
        if (!CarteraModel::puedeVer($clienteId)) {
            return $this->error('Cliente no encontrado.', 404);
        }

        return null;
    }

    // La clave no debe quedar en el historial de la barra de depuración (writable/debugbar).
    private function olvidarPost(): void
    {
        $_POST = [];
        $this->request->setGlobal('post', []);
        $this->request->setGlobal('request', []);
        service('superglobals')->setPostArray([]);
        service('superglobals')->setRequestArray([]);
    }

    private function registrar(int $clienteId, string $accion): void
    {
        \Config\Database::connect()->table('cliente_credenciales_accesos')->insert([
            'cliente_id' => $clienteId,
            'tipo' => 'sol',
            'accion' => $accion,
            'usuario_id' => session('user_id'),
            'ip' => $this->request->getIPAddress(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function json(array $datos, int $estado = 200)
    {
        return $this->response->setStatusCode($estado)->setHeader('Cache-Control', 'no-store')->setJSON($datos);
    }

    private function error(string $mensaje, int $estado = 422)
    {
        return $this->json(['success' => false, 'message' => $mensaje], $estado);
    }
}
