<?php

namespace App\Commands;

use App\Libraries\ArchivosComprobante;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Se ejecuta una vez en cada servidor: saca los archivos de la carpeta pública. Repetirlo no hace daño. */
class ProtegerComprobantes extends BaseCommand
{
    protected $group       = 'Yupana';
    protected $name        = 'comprobantes:proteger';
    protected $description = 'Mueve los PDF, XML y CDR de public/uploads/comprobantes a writable/uploads/comprobantes.';

    public function run(array $params)
    {
        $origen = FCPATH . ArchivosComprobante::PREFIJO;
        $destino = WRITEPATH . ArchivosComprobante::PREFIJO;
        if (!is_dir($destino)) {
            mkdir($destino, 0755, true);
            // Si se ejecuta como root, la carpeta queda del usuario del servidor web para que pueda seguir guardando.
            if (is_dir($origen) && function_exists('posix_geteuid') && posix_geteuid() === 0) {
                chown($destino, fileowner($origen));
                chgrp($destino, filegroup($origen));
            }
        }

        $movidos = $errores = 0;
        foreach (glob($origen . '*.{pdf,xml,zip}', GLOB_BRACE) ?: [] as $archivo) {
            $nuevo = $destino . basename($archivo);
            if (!file_exists($nuevo) && rename($archivo, $nuevo)) {
                $movidos++;
            } else {
                $errores++;
                CLI::write('No se movió: ' . basename($archivo), 'yellow');
            }
        }
        CLI::write("Archivos movidos: {$movidos}. Sin mover: {$errores}.", $errores ? 'yellow' : 'green');

        return $errores ? EXIT_ERROR : EXIT_SUCCESS;
    }
}
