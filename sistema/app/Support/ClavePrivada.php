<?php

namespace App\Support;

use App\Services\ClavesPublicasLegadas;

/** Condiciones de una contraseña elegida por la propia persona. */
class ClavePrivada
{
    public const MENSAJE = 'La nueva contraseña debe tener entre 12 y 72 caracteres, sin espacios al inicio o final, y no ser una clave demostrativa pública.';

    public static function cumple(string $clave): bool
    {
        return strlen($clave) >= 12 && strlen($clave) <= 72 && $clave === trim($clave)
            && !str_contains($clave, "\0") && !ClavesPublicasLegadas::contiene($clave);
    }
}
