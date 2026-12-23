<?php

namespace App\Filters;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\Filters\FilterInterface;

/**
 * Acceso del robot del buzón SOL (proyecto yupana-buzon). Como entrega claves, usa un token propio
 * (BUZON_API_TOKEN) y solo acepta peticiones desde las IP permitidas: por defecto, el mismo equipo.
 */
class BuzonTokenFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $esperado = (string) env('BUZON_API_TOKEN');
        $recibido = $request->getHeaderLine('X-Api-Token');
        $ips = array_map('trim', explode(',', (string) env('BUZON_API_IPS', '127.0.0.1,::1')));

        if (strlen($esperado) < 32
            || !hash_equals($esperado, $recibido)
            || !in_array($request->getServer('REMOTE_ADDR'), $ips, true)) {
            return service('response')->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Acceso no autorizado.',
            ]);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
