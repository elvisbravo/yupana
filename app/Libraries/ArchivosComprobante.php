<?php

namespace App\Libraries;

/**
 * PDF, XML y CDR de los comprobantes. Se guardan en writable/ (fuera de la carpeta pública) y se entregan por
 * uploads/comprobantes/{archivo} a quien tiene sesión y puede ver al cliente, o por un enlace firmado que vence.
 */
class ArchivosComprobante
{
    public const PREFIJO = 'uploads/comprobantes/';

    /** Guarda el archivo y devuelve la ruta que va en la base de datos. */
    public static function guardar(string $nombre, string $contenido): string
    {
        $carpeta = WRITEPATH . self::PREFIJO;
        if (!is_dir($carpeta)) {
            mkdir($carpeta, 0755, true);
        }
        if (file_put_contents($carpeta . $nombre, $contenido) === false) {
            throw new \RuntimeException('No se pudo guardar el archivo del comprobante: ' . $nombre);
        }
        // Copia de cuando se guardaban en la carpeta pública: queda reemplazada por la nueva.
        if (is_file(FCPATH . self::PREFIJO . $nombre)) {
            unlink(FCPATH . self::PREFIJO . $nombre);
        }

        return self::PREFIJO . $nombre;
    }

    /** Ruta en disco, o null si no existe. Busca también en la carpeta pública, por si aún no se movieron. */
    public static function ruta(string $nombre): ?string
    {
        if (!preg_match('/^[A-Za-z0-9\-]+\.(pdf|xml|zip)$/', $nombre)) {
            return null;
        }
        foreach ([WRITEPATH, FCPATH] as $base) {
            if (is_file($base . self::PREFIJO . $nombre)) {
                return $base . self::PREFIJO . $nombre;
            }
        }

        return null;
    }

    /** Ruta con firma y vencimiento, para quien no tiene sesión. El nombre del archivo queda al final. */
    public static function firmar(?string $url, int $segundos): ?string
    {
        if (!$url) {
            return null;
        }
        $nombre = basename($url);
        $vence = time() + $segundos;

        return self::PREFIJO . $vence . '-' . self::firma($nombre, $vence) . '/' . $nombre;
    }

    public static function firmaValida(string $permiso, string $nombre): bool
    {
        return preg_match('/^(\d{10})-([a-f0-9]{64})$/', $permiso, $m)
            && (int) $m[1] >= time()
            && hash_equals(self::firma($nombre, (int) $m[1]), $m[2]);
    }

    private static function firma(string $nombre, int $vence): string
    {
        $clave = config('Encryption')->key ?: (string) env('CRON_API_TOKEN');
        if ($clave === '') {
            throw new \RuntimeException('Falta encryption.key en .env para firmar los enlaces de comprobantes.');
        }

        return hash_hmac('sha256', 'comprobante|' . $nombre . '|' . $vence, $clave);
    }
}
