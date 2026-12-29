<?php

namespace App\Controllers;

use App\Libraries\ArchivosComprobante;
use App\Models\CarteraModel;

/** Entrega los PDF, XML y CDR. No pasa por el filtro auth: aquí se exige la sesión o un enlace firmado vigente. */
class ArchivosComprobantes extends BaseController
{
    public function ver(string $nombre)
    {
        if (!session('logged_in')) {
            // Un programa no debe recibir la página de login como si fuera el PDF.
            return str_contains($this->request->getHeaderLine('Accept'), 'text/html')
                ? redirect()->to('/login')
                : $this->response->setStatusCode(401)->setBody('Inicia sesión para ver este archivo.');
        }

        $url = ArchivosComprobante::PREFIJO . $nombre;
        $clientes = \Config\Database::connect()->query(
            'SELECT DISTINCT cliente_id FROM comprobantes_emitidos WHERE pdf_url = ? OR xml_url = ? OR cdr_url = ?',
            [$url, $url, $url]
        )->getResult();
        foreach ($clientes as $c) {
            if (!CarteraModel::puedeVer($c->cliente_id)) {
                return $this->noEncontrado();
            }
        }

        return $clientes ? $this->entregar($nombre) : $this->noEncontrado();
    }

    public function firmado(string $permiso, string $nombre)
    {
        return ArchivosComprobante::firmaValida($permiso, $nombre)
            ? $this->entregar($nombre)
            : $this->response->setStatusCode(403)->setBody('El enlace venció o no es válido.');
    }

    private function entregar(string $nombre)
    {
        $ruta = ArchivosComprobante::ruta($nombre);
        if (!$ruta) {
            return $this->noEncontrado();
        }
        $tipos = ['pdf' => 'application/pdf', 'xml' => 'application/xml', 'zip' => 'application/zip'];
        $ext = pathinfo($nombre, PATHINFO_EXTENSION);

        return $this->response
            ->setHeader('Content-Type', $tipos[$ext])
            ->setHeader('Content-Disposition', ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . $nombre . '"')
            ->setHeader('Content-Length', (string) filesize($ruta))
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(file_get_contents($ruta));
    }

    private function noEncontrado()
    {
        return $this->response->setStatusCode(404)->setBody('Archivo no encontrado.');
    }
}
