<?php

namespace App\Services;

use App\Exceptions\OdooException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Trae de Odoo las líneas de compra confirmadas y las compara con lo registrado en el SIG.
 * Las líneas con observaciones se apartan con su motivo; el resto se puede guardar.
 */
class SincronizadorOdooService
{
    public const ORIGEN = 'Odoo (API)';
    private const ULTIMA = 'odoo.ultima_sincronizacion';

    public function __construct(private readonly ClienteOdoo $odoo, private readonly ImportadorOdooService $importador)
    {
    }

    /** @return array{fecha: string, usuario: string, insertadas: int, actualizadas: int}|null */
    public function ultima(): ?array
    {
        return Cache::get(self::ULTIMA);
    }

    /**
     * Lee Odoo y compara, sin guardar nada.
     *
     * @return array{filas: list<array<string, mixed>>, avisos: list<string>, resumen: array<string, int>, huella: string}
     */
    public function previsualizar(): array
    {
        $lineas = $this->odoo->leer('purchase.order.line',
            [['state', 'in', ['purchase', 'done', 'cancel']], ['display_type', '=', false]],
            ['order_id', 'partner_id', 'product_id', 'name', 'product_qty', 'qty_received', 'price_total', 'currency_id', 'state']);
        $ordenes = collect($lineas === [] ? [] : $this->odoo->leer('purchase.order',
            [['id', 'in', array_values(array_unique(array_map(fn ($l) => $l['order_id'][0], $lineas)))]],
            ['name', 'date_order', 'origin', 'partner_ref']))->keyBy('id');

        $proyectos = DB::connection('lector')->table('proyecto')->select('id_proyecto', 'codigo_pgd', 'nombre')->get()->keyBy('codigo_pgd');
        $registradas = DB::connection('lector')->table('abastecimiento_compra')->get();
        $porClave = $registradas->keyBy(fn ($c) => ImportadorOdooService::claveLinea($c->id_externo_linea, $c->orden_compra));

        $filas = $avisos = $vistas = [];
        foreach ($lineas as $linea) {
            $orden = $ordenes[$linea['order_id'][0]] ?? null;
            if ($orden === null) {
                throw new OdooException('Las compras cambiaron en Odoo mientras se leían. Sincronice otra vez.');
            }
            $idExterno = 'purchase.order.line,'.$linea['id'];
            $clave = ImportadorOdooService::claveLinea($idExterno, $orden['name']);
            $existente = $porClave[$clave] ?? null;
            $vistas[$clave] = true;
            if ($linea['state'] === 'cancel') {
                if ($existente) {
                    $avisos[] = "La orden {$orden['name']} ({$existente->producto}) está cancelada en Odoo. Aquí se conserva sin cambios.";
                }
                continue;
            }
            $filas[] = $this->comparar($linea, $orden, $existente->id_externo_linea ?? $idExterno, $existente, $proyectos);
        }

        foreach ($porClave as $clave => $compra) {
            if (! isset($vistas[$clave])) {
                $avisos[] = "La orden {$compra->orden_compra} ({$compra->producto}) está registrada aquí, pero no se encontró en Odoo. Se conserva sin cambios.";
            }
        }

        $resumen = array_merge(['nueva' => 0, 'actualizacion' => 0, 'sin_cambios' => 0, 'error' => 0], array_count_values(array_column($filas, 'estado_validacion')));

        return ['filas' => $filas, 'avisos' => $avisos, 'resumen' => $resumen, 'huella' => hash('sha256', json_encode($filas))];
    }

    /**
     * Vuelve a leer Odoo y guarda solo si coincide con lo que el usuario revisó.
     *
     * @return array{insertadas: int, actualizadas: int, total: int}|null null si Odoo cambió después de la vista previa
     */
    public function confirmar(string $huella, int $idResponsable, string $usuario): ?array
    {
        $previa = $this->previsualizar();
        if (! hash_equals($previa['huella'], $huella)) {
            return null;
        }
        $filas = array_values(array_filter($previa['filas'], fn ($f) => in_array($f['estado_validacion'], ['nueva', 'actualizacion'], true)));
        $resultado = $this->importador->guardar($filas, $idResponsable, self::ORIGEN, 'Sincronización de compras y recepciones con Odoo');
        Cache::forever(self::ULTIMA, ['fecha' => now()->format('Y-m-d H:i'), 'usuario' => $usuario] + $resultado);

        return $resultado;
    }

    /** @return array<string, mixed> */
    private function comparar(array $linea, array $orden, string $idExterno, ?object $existente, $proyectos): array
    {
        $codigo = null;
        foreach ([$linea['name'], $orden['origin'], $orden['partner_ref']] as $texto) {
            $codigo ??= preg_match('/PROYGD-\d/i', (string) $texto) ? $this->importador->extraerCodigoProyecto((string) $texto) : null;
        }
        $enSoles = ($linea['currency_id'][1] ?? 'PEN') === 'PEN';
        $fila = [
            'id_externo_linea' => $idExterno,
            'orden_compra' => mb_substr((string) $orden['name'], 0, 40),
            'fecha_orden' => $orden['date_order'] ? Carbon::parse($orden['date_order'], 'UTC')->setTimezone('America/Lima')->format('Y-m-d') : null,
            'proveedor' => mb_substr((string) ($linea['partner_id'][1] ?? ''), 0, 150) ?: 'No especificado',
            'producto' => mb_substr((string) ($linea['product_id'][1] ?? ''), 0, 200) ?: 'No especificado',
            'descripcion' => mb_substr((string) $linea['name'], 0, 255),
            'cantidad_comprada' => round((float) $linea['product_qty'], 2),
            'cantidad_recibida' => round((float) $linea['qty_received'], 2),
            'importe_total' => $enSoles ? round((float) $linea['price_total'], 2) : null,
            'codigo_pgd' => $codigo,
        ];
        $errores = $this->importador->validarFila($fila, $proyectos, []);
        if ($codigo === null) {
            $errores = array_values(array_diff($errores, [ImportadorOdooService::SIN_PROYECTO]));
            array_unshift($errores, 'Falta el código del proyecto. Escriba en Odoo, por ejemplo, PROYGD-005 en la descripción o en el documento de origen.');
        }
        $proyecto = $codigo !== null ? ($proyectos[$codigo] ?? null) : null;
        $fila += [
            'id_proyecto' => $proyecto ? (int) $proyecto->id_proyecto : null,
            'nombre_proyecto' => $proyecto?->nombre,
            'saldo_pendiente' => round($fila['cantidad_comprada'] - $fila['cantidad_recibida'], 2),
            'errores' => $errores,
            'nota' => $enSoles ? null : 'El importe está en '.$linea['currency_id'][1].' y no se guarda, porque el SIG trabaja en soles.',
        ];
        $cambios = $existente ? $this->cambios($existente, $fila) : [];
        $fila['cambios'] = $cambios;
        $fila['estado_validacion'] = match (true) {
            $errores !== [] => 'error',
            $existente === null => 'nueva',
            $cambios !== [] => 'actualizacion',
            default => 'sin_cambios',
        };

        return $fila;
    }

    /** @return list<string> Cambios respecto de lo registrado, listos para mostrar. */
    private function cambios(object $antes, array $ahora): array
    {
        $cambios = [];
        foreach (['cantidad_comprada' => 'Comprada', 'cantidad_recibida' => 'Recibida', 'importe_total' => 'Total S/'] as $campo => $nombre) {
            $previo = $antes->$campo === null ? null : round((float) $antes->$campo, 2);
            if ($previo !== $ahora[$campo]) {
                $cambios[] = $nombre.': de '.($previo === null ? 'sin dato' : number_format($previo, 2)).' a '.($ahora[$campo] === null ? 'sin dato' : number_format($ahora[$campo], 2));
            }
        }
        foreach (['id_proyecto' => 'Proyecto', 'fecha_orden' => 'Fecha', 'proveedor' => 'Proveedor', 'producto' => 'Producto', 'descripcion' => 'Descripción'] as $campo => $nombre) {
            if ((string) $antes->$campo !== (string) $ahora[$campo]) {
                $cambios[] = 'Cambió: '.mb_strtolower($nombre);
            }
        }

        return $cambios;
    }
}
