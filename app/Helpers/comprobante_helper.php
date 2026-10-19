<?php

if (!function_exists('numero_comprobante')) {
    /**
     * Serie y número tal como se muestran en pantalla: F001-344 (sin ceros a la izquierda).
     * El número guardado y el que se envía a SUNAT siguen siendo de 8 dígitos (F001-00000344).
     */
    function numero_comprobante(?string $serie, $numero): string
    {
        $limpio = ltrim((string) $numero, '0');

        return (string) $serie . '-' . ($limpio === '' ? '0' : $limpio);
    }
}
