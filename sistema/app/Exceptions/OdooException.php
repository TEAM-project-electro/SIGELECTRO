<?php

namespace App\Exceptions;

use RuntimeException;

/** Fallo al hablar con Odoo. El mensaje está escrito para el usuario y nunca incluye la clave. */
class OdooException extends RuntimeException
{
}
