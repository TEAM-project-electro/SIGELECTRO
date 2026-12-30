<?php

namespace App\Http\Controllers;

use App\Exceptions\OdooException;
use App\Models\AbastecimientoCompra;
use App\Models\Proyecto;
use App\Services\ClienteOdoo;
use App\Services\ImportadorOdooService;
use App\Services\SincronizadorOdooService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AbastecimientoController extends Controller
{
    public function __construct(
        private readonly ImportadorOdooService $importador,
        private readonly SincronizadorOdooService $sincronizador,
        private readonly ClienteOdoo $odoo,
    ) {
    }

    /** Comprueba la conexión sin traer ni guardar compras. */
    public function probar(Request $request): RedirectResponse
    {
        Gate::authorize('import', AbastecimientoCompra::class);
        $destino = redirect()->route('abastecimiento.importar', array_filter(['proyecto' => $request->integer('id_proyecto')]));
        try {
            $prueba = $this->odoo->probar();
        } catch (OdooException $e) {
            return $destino->withErrors(['odoo' => $e->getMessage()]);
        }

        return $destino->with('success', "Conexión correcta con Odoo {$prueba['version']}: {$prueba['lineas']} líneas de compra confirmadas.");
    }

    /** Lee Odoo y muestra qué cambiaría; no guarda nada. */
    public function sincronizar(Request $request): View|RedirectResponse
    {
        Gate::authorize('import', AbastecimientoCompra::class);
        $idProyecto = $request->integer('id_proyecto');
        try {
            return $this->pantalla($idProyecto, ['odoo' => $this->sincronizador->previsualizar()]);
        } catch (OdooException $e) {
            return redirect()->route('abastecimiento.importar', array_filter(['proyecto' => $idProyecto]))->withErrors(['odoo' => $e->getMessage()]);
        }
    }

    public function confirmarSincronizacion(Request $request): View|RedirectResponse
    {
        Gate::authorize('import', AbastecimientoCompra::class);
        $datos = $request->validate(['huella' => ['required', 'string', 'size:64'], 'id_proyecto' => ['nullable', 'integer']]);
        $idProyecto = (int) ($datos['id_proyecto'] ?? 0);
        $volver = redirect()->route('abastecimiento.importar', array_filter(['proyecto' => $idProyecto]));
        try {
            $resumen = $this->sincronizador->confirmar($datos['huella'], (int) Auth::id(), (string) Auth::user()->usuario);
            if ($resumen === null) {
                return $this->pantalla($idProyecto, ['odoo' => $this->sincronizador->previsualizar(), 'cambioEnOdoo' => true]);
            }
        } catch (OdooException $e) {
            return $volver->withErrors(['odoo' => $e->getMessage()]);
        }

        return $volver->with('success', "Compras sincronizadas con Odoo: {$resumen['insertadas']} nuevas y {$resumen['actualizadas']} actualizadas.");
    }

    /** @param array<string, mixed> $datos */
    private function pantalla(int $idProyecto, array $datos = []): View
    {
        return view('abastecimiento.importar', $datos + [
            'proyecto' => $idProyecto ? Proyecto::find($idProyecto) : null,
            'configurado' => $this->odoo->configurado(),
            'ultima' => $this->sincronizador->ultima(),
            'compras' => AbastecimientoCompra::with('proyecto')->orderByDesc('fecha_orden')->orderBy('orden_compra')->get(),
            'odoo' => null,
            'cambioEnOdoo' => false,
            'previsualizacion' => null,
            'contenidoCsvB64' => null,
            'archivoNombre' => null,
        ]);
    }

    public function descargarPlantilla(): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        Gate::authorize('import', AbastecimientoCompra::class);

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'ID externo',
                'Referencia de pedido',
                'Fecha de orden',
                'Proveedor',
                'Producto',
                'Descripción',
                'Cantidad',
                'Cantidad recibida',
                'Total',
            ]);
            fputcsv($out, [
                '__export__.purchase_order_line_1_ejemplo',
                'P00001',
                '2026-11-18',
                'Grupo Electrodata S.A.C.',
                '[FW-001] Firewall de seguridad perimetral',
                '[FW-001] Firewall de seguridad perimetral - Proyecto PROYGD-005',
                '2.00',
                '1.00',
                '70800.00',
            ]);
            fclose($out);
        }, 'plantilla_odoo_abastecimiento.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importar(Request $request): View
    {
        Gate::authorize('import', AbastecimientoCompra::class);

        return $this->pantalla($request->integer('proyecto'));
    }

    public function previsualizar(Request $request): View
    {
        Gate::authorize('import', AbastecimientoCompra::class);

        $request->validate([
            'archivo_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'id_proyecto' => ['nullable', 'integer'],
        ]);

        $archivo = $request->file('archivo_csv');
        $contenido = (string) file_get_contents($archivo->getRealPath());
        $previsualizacion = $this->importador->previsualizarDesdeCsv($contenido);

        return $this->pantalla($request->integer('id_proyecto'), [
            'previsualizacion' => $previsualizacion,
            'contenidoCsvB64' => base64_encode($contenido),
            'archivoNombre' => $archivo->getClientOriginalName(),
        ]);
    }

    public function confirmar(Request $request): RedirectResponse
    {
        Gate::authorize('import', AbastecimientoCompra::class);

        $contenido = '';
        $archivoNombre = $request->input('archivo_nombre');

        if ($request->hasFile('archivo_csv')) {
            $request->validate([
                'archivo_csv' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            ]);
            $archivo = $request->file('archivo_csv');
            $contenido = (string) file_get_contents($archivo->getRealPath());
            $archivoNombre = $archivo->getClientOriginalName();
        } else {
            $request->validate([
                'contenido_csv_b64' => ['required', 'string'],
            ]);
            $decodificado = base64_decode((string) $request->input('contenido_csv_b64'), true);
            $contenido = $decodificado !== false ? $decodificado : '';
        }

        $resumen = $this->importador->confirmarDesdeCsv(
            $contenido,
            (int) Auth::id(),
            $archivoNombre ? mb_substr((string) $archivoNombre, 0, 150) : null
        );

        $destino = $request->integer('id_proyecto')
            ? route('proyectos.show', $request->integer('id_proyecto'))
            : route('proyectos.index');

        return redirect($destino)->with(
            'success',
            "Carga de Odoo confirmada: {$resumen['insertadas']} nuevas, {$resumen['actualizadas']} actualizadas."
        );
    }
}
