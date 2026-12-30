<?php

/** Conexión de solo lectura con Odoo por su API externa (JSON-RPC). La clave vive solo en .env. */
return [
    'url' => rtrim((string) env('ODOO_URL', ''), '/'),
    'base' => (string) env('ODOO_BASE', ''),
    'usuario' => (string) env('ODOO_USUARIO', ''),
    'clave' => (string) env('ODOO_CLAVE_API', ''),
    'espera' => (int) env('ODOO_ESPERA', 15),
];
