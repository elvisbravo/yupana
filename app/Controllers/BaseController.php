<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        $this->helpers = ['url', 'menu', 'comprobante'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }

    /**
     * Ambiente SUNAT (prueba/produccion) de la sede configurada en facturación automática.
     * Los reportes lo usan para mostrar solo los comprobantes de ese ambiente.
     */
    protected function ambienteSunat(): string
    {
        $sede = \Config\Database::connect()->query('
            SELECT s.tipo_envio
            FROM configuracion_facturacion_automatica cfg
            JOIN sedes s ON s.id = cfg.sede_id
            WHERE cfg.id = 1
        ')->getRow();

        return $sede->tipo_envio ?? 'prueba';
    }
}
