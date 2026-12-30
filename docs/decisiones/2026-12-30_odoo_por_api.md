# Decisión: leer las compras de Odoo por su API

Fecha: 30 de diciembre de 2026. Sustituye el punto 2 de [la decisión del 24 de noviembre](2026-11-24_extension_intercambio_odoo.md) (intercambio solo por CSV). Los demás puntos siguen vigentes.

## Motivo

Exportar un CSV de Odoo e importarlo obligaba a elegir columnas, descargar, subir y revisar en cada actualización. El equipo pidió una conexión directa.

## Decisión

1. El Administrador pulsa **Sincronizar con Odoo**. SIGELECTRO lee las líneas de órdenes confirmadas por JSON-RPC, muestra las diferencias y guarda solo al confirmar. Si Odoo cambió entre la revisión y la confirmación, no guarda y muestra la lista nueva.
2. La conexión es de solo lectura. No modifica Odoo, ni los indicadores, ni el presupuesto del SIG.
3. Una línea sin código de proyecto se aparta; no detiene a las demás.
4. La misma línea se reconoce por su número interno y su orden, venga del CSV o de la API, y no se duplica.
5. El CSV queda como respaldo para cuando Odoo no responda.

## Alcance: ERP y SCM

- **ERP (Compras):** orden, proveedor, producto, cantidades, importe, condición de pago y entrega prevista.
- **SCM (Inventario, abastecimiento de entrada):** cantidad recibida, saldo y documentos de recepción de cada línea, con sus entregas parciales y devoluciones. Cada documento se une a su orden por el movimiento de inventario de Odoo.
- **Fuera de alcance:** comercio electrónico. SIGELECTRO es interno y no vende.

## Límites

- No es tiempo real: los datos se actualizan al sincronizar.
- La página publicada solo puede sincronizar con un Odoo accesible por internet con HTTPS.
- JSON-RPC se retirará en Odoo 22; al migrar habrá que cambiar `ClienteOdoo`.
- Comprobado con Odoo Community 16.0 y 20.0. El Odoo del equipo es la versión 20.0.
