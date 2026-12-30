<?php

namespace Tests\Feature;

use App\Models\Proyecto;
use App\Models\Responsable;
use App\Services\ImportadorOdooService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Sincronización de compras por la API de Odoo, con un Odoo simulado que responde como Odoo 16. */
class OdooApiTest extends TestCase
{
    /** @var list<array<string, mixed>> */
    private array $lineas;

    /** @var list<string> */
    private array $metodos = [];

    private bool $conInventario = true;

    /** Campo con lo recibido en stock.move: quantity_done en Odoo 16, quantity desde Odoo 17. */
    private string $recibido = 'quantity_done';

    protected function setUp(): void
    {
        parent::setUp();
        DB::connection('mysql')->table('abastecimiento_compra')->delete();
        config(['odoo.url' => 'http://localhost:8069', 'odoo.base' => 'prueba', 'odoo.usuario' => 'lector', 'odoo.clave' => 'clave-secreta-de-prueba']);
        $this->lineas = [
            $this->linea(1, 'P00001', 'Firewall PROYGD-005', 2, 1, 70800),
            $this->linea(2, 'P00002', 'Servidor de respaldo', 1, 0, 18500),
            $this->linea(3, 'P00003', 'Licencias', 40, 0, 4800),
        ];
    }

    private function linea(int $id, string $orden, string $nombre, float $comprada, float $recibida, float $total, string $estado = 'purchase', string $moneda = 'PEN'): array
    {
        return ['id' => $id, 'order_id' => [$id * 10, $orden], 'partner_id' => [7, 'Proveedor S.A.C.'], 'product_id' => [$id, $nombre], 'name' => $nombre,
            'product_qty' => $comprada, 'qty_received' => $recibida, 'price_total' => $total, 'currency_id' => [1, $moneda], 'state' => $estado, 'date_planned' => '2026-12-20 17:00:00'];
    }

    private function simularOdoo(): void
    {
        Http::fake(['localhost:8069/jsonrpc' => function (Request $r) {
            [$servicio, $metodo, $args] = [$r['params']['service'], $r['params']['method'], $r['params']['args']];
            $this->metodos[] = $servicio === 'object' ? $args[4] : $metodo;

            return Http::response(['jsonrpc' => '2.0', 'id' => 1, 'result' => match (true) {
                $metodo === 'authenticate' => $args[2] === 'clave-secreta-de-prueba' ? 6 : false,
                $metodo === 'version' => ['server_version' => '16.0'],
                $args[4] === 'context_get' => ['lang' => 'es_PE'],
                $args[4] === 'search_count' => count($this->lineas),
                $args[4] === 'fields_get' && $args[3] === 'stock.move' => $this->recibido === 'quantity_done' ? ['quantity_done' => ['type' => 'float']] : [],
                $args[4] === 'fields_get' => $this->conInventario ? ['move_ids' => ['type' => 'one2many']] : [],
                $args[3] === 'stock.move' => $this->movimientos(),
                $args[3] === 'stock.picking' => [
                    ['id' => 50, 'name' => 'WH/IN/00001', 'scheduled_date' => '2026-12-20 17:00:00', 'date_done' => '2026-12-21 02:00:00', 'backorder_id' => false, 'picking_type_code' => 'incoming'],
                    ['id' => 51, 'name' => 'WH/IN/00002', 'scheduled_date' => '2026-12-28 17:00:00', 'date_done' => false, 'backorder_id' => [50, 'WH/IN/00001'], 'picking_type_code' => 'incoming'],
                ],
                $args[3] === 'purchase.order' => array_map(fn ($l) => ['id' => $l['order_id'][0], 'name' => $l['order_id'][1],
                    'date_order' => '2026-12-30 02:00:00', 'payment_term_id' => [3, '30 días'], 'origin' => $l['id'] === 2 ? 'PROYGD-013' : false, 'partner_ref' => false], $this->lineas),
                default => $this->lineas,
            }]);
        }]);
    }

    private function movimientos(): array
    {
        return [
            ['id' => 1, 'purchase_line_id' => [1, 'x'], 'picking_id' => [50, 'WH/IN/00001'], 'product_uom_qty' => 1.0, $this->recibido => 1.0, 'state' => 'done'],
            ['id' => 2, 'purchase_line_id' => [1, 'x'], 'picking_id' => [51, 'WH/IN/00002'], 'product_uom_qty' => 1.0, $this->recibido => 0.0, 'state' => 'assigned'],
        ];
    }

    private function admin(): Responsable
    {
        return Responsable::findOrFail(1);
    }

    private function sincronizarYGuardar(): void
    {
        $previa = $this->actingAs($this->admin())->post('/abastecimiento/sincronizar')->assertOk();
        $this->post('/abastecimiento/sincronizar/confirmar', ['huella' => $previa->viewData('odoo')['huella']])
            ->assertRedirect(route('abastecimiento.importar'))->assertSessionHas('success');
    }

    public function test_sincroniza_aparta_lo_no_asignado_y_no_duplica(): void
    {
        $this->simularOdoo();
        $this->actingAs($this->admin())->post('/abastecimiento/sincronizar')->assertOk()
            ->assertSee('Guardar 2 compras')->assertSee('Falta el código del proyecto')->assertDontSee('clave-secreta-de-prueba');
        $this->assertDatabaseCount('abastecimiento_compra', 0);

        $this->sincronizarYGuardar();
        $this->assertDatabaseCount('abastecimiento_compra', 2);
        // El proyecto se toma del documento de origen y la fecha UTC de Odoo pasa a la de Lima.
        $this->assertDatabaseHas('abastecimiento_compra', ['orden_compra' => 'P00002', 'fecha_orden' => '2026-12-29',
            'id_proyecto' => Proyecto::where('codigo_pgd', '013')->value('id_proyecto'), 'archivo_origen' => 'Odoo (API)']);

        $this->post('/abastecimiento/sincronizar')->assertOk()->assertSee('No hay cambios por guardar')->assertDontSee('Guardar 2');

        $this->lineas[0]['qty_received'] = 2.0;
        $this->post('/abastecimiento/sincronizar')->assertSee('Recibida: de 1.00 a 2.00');
        $this->sincronizarYGuardar();
        $this->assertDatabaseCount('abastecimiento_compra', 2);
        $this->assertDatabaseHas('abastecimiento_compra', ['orden_compra' => 'P00001', 'saldo_pendiente' => 0]);
        // Solo lectura: ningún método de escritura llega a Odoo.
        $this->assertSame([], array_values(array_diff(array_unique($this->metodos), ['authenticate', 'context_get', 'fields_get', 'search_read'])));
    }

    public function test_la_recepcion_se_rastrea_hasta_su_orden_en_la_ficha(): void
    {
        $this->travelTo('2026-12-30 12:00:00');
        $this->simularOdoo();
        $this->actingAs($this->admin());
        $this->sincronizarYGuardar();
        $ficha = route('proyectos.show', Proyecto::where('codigo_pgd', '005')->firstOrFail());
        $this->get($ficha)->assertSeeInOrder(['P00001', 'Pago: 30 días', '50 %', 'Entrega atrasada', 'prevista para el 20/12/2026',
            'WH/IN/00001', 'el 20/12/2026', 'WH/IN/00002', 'por validar, para el 28/12/2026', 'resto de WH/IN/00001']);

        // Un CSV de respaldo actualiza cantidades sin borrar lo que trajo la API.
        app(ImportadorOdooService::class)->confirmarDesdeCsv("ID externo,Referencia de pedido,Descripción,Cantidad,Cantidad recibida,Total\n"
            .'__export__.purchase_order_line_1_ab12cd34,P00001,Firewall PROYGD-005,2,2,70800', 1);
        $this->get($ficha)->assertSee('Recibido completo')->assertSee('WH/IN/00002')->assertSee('Pago: 30 días');
    }

    public function test_lee_lo_recibido_con_el_campo_de_odoo_17_en_adelante(): void
    {
        $this->recibido = 'quantity';
        $this->simularOdoo();
        $this->sincronizarYGuardar();
        $recepciones = json_decode((string) DB::table('abastecimiento_compra')->where('orden_compra', 'P00001')->value('recepciones'), true);
        $this->assertSame(['1.00', '1.00'], array_column($recepciones, 'cantidad'));
        Http::assertSent(function (Request $r) {
            $args = $r['params']['args'];

            return ($args[3] ?? '') === 'stock.move' && $args[4] === 'search_read' && ((array) $args[6])['fields'][3] === 'quantity';
        });
    }

    public function test_sin_inventario_se_leen_las_compras_y_se_avisa(): void
    {
        $this->conInventario = false;
        $this->simularOdoo();
        $this->actingAs($this->admin())->post('/abastecimiento/sincronizar')->assertSee('Inventario no está instalado')->assertSee('Guardar 2 compras');
    }

    public function test_no_guarda_si_odoo_cambio_despues_de_revisar(): void
    {
        $this->simularOdoo();
        $huella = $this->actingAs($this->admin())->post('/abastecimiento/sincronizar')->viewData('odoo')['huella'];
        $this->lineas[0]['price_total'] = 99999.0;
        $this->post('/abastecimiento/sincronizar/confirmar', ['huella' => $huella])->assertOk()->assertSee('Odoo cambió mientras usted revisaba');
        $this->assertDatabaseCount('abastecimiento_compra', 0);
    }

    public function test_csv_y_api_reconocen_la_misma_linea(): void
    {
        $this->simularOdoo();
        $csv = "ID externo,Referencia de pedido,Fecha de orden,Proveedor,Producto,Descripción,Cantidad,Cantidad recibida,Total\n"
            ."__export__.purchase_order_line_1_ab12cd34,P00001,2026-12-29,Proveedor S.A.C.,Firewall PROYGD-005,Firewall PROYGD-005,2,1,70800";
        $importador = app(ImportadorOdooService::class);
        $importador->confirmarDesdeCsv($csv, 1);
        // La reconoce y solo le agrega lo que el CSV no trae: entrega, pago y recepciones.
        $previa = $this->actingAs($this->admin())->post('/abastecimiento/sincronizar')->viewData('odoo');
        $this->assertSame(['nueva' => 1, 'actualizacion' => 1, 'sin_cambios' => 0, 'error' => 1], $previa['resumen']);

        DB::connection('mysql')->table('abastecimiento_compra')->delete();
        $this->sincronizarYGuardar();
        $this->assertSame(['insertadas' => 0, 'actualizadas' => 1, 'total' => 1], $importador->confirmarDesdeCsv($csv, 1));
        $this->assertDatabaseCount('abastecimiento_compra', 2);
    }

    public function test_canceladas_y_otras_monedas_se_avisan(): void
    {
        $this->simularOdoo();
        $this->actingAs($this->admin());
        $this->sincronizarYGuardar();
        $this->lineas[0]['state'] = 'cancel';
        $this->lineas[1]['currency_id'] = [2, 'USD'];
        $this->post('/abastecimiento/sincronizar')->assertSee('está cancelada en Odoo')->assertSee('El importe está en USD');
        array_shift($this->lineas);
        $this->post('/abastecimiento/sincronizar')->assertSee('no se encontró en Odoo');
        $this->assertDatabaseHas('abastecimiento_compra', ['orden_compra' => 'P00001']);
    }

    public function test_fallos_de_conexion_se_explican_sin_mostrar_la_clave(): void
    {
        $this->simularOdoo();
        $this->actingAs($this->admin());
        $this->post('/abastecimiento/probar')->assertSessionHas('success', 'Conexión correcta con Odoo 16.0: 3 líneas de compra confirmadas.');

        config(['odoo.clave' => 'incorrecta']);
        $this->post('/abastecimiento/probar')->assertSessionHasErrors(['odoo' => 'Odoo rechazó el usuario o la clave de API. Revise ODOO_USUARIO y ODOO_CLAVE_API.']);
        config(['odoo.url' => 'http://odoo.ejemplo.com']);
        $this->post('/abastecimiento/sincronizar')->assertSessionHasErrors(['odoo' => 'Un Odoo en internet debe usar https, para que la clave viaje cifrada.']);
        config(['odoo.url' => '']);
        $this->get('/abastecimiento/importar')->assertOk()->assertSee('Falta configurar la conexión')->assertDontSee('Sincronizar con Odoo');
    }

    public function test_solo_el_administrador_sincroniza(): void
    {
        $this->simularOdoo();
        foreach ([2, 4] as $id) {
            foreach (['probar', 'sincronizar', 'sincronizar/confirmar'] as $ruta) {
                $this->actingAs(Responsable::findOrFail($id))->post("/abastecimiento/{$ruta}")->assertForbidden();
            }
        }
        $this->assertSame([], $this->metodos);
    }
}
