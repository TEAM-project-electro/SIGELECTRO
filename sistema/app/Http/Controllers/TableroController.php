<?php

namespace App\Http\Controllers;

use App\Models\ObjetivoGd;
use App\Models\Responsable;
use App\Services\EtlService;
use App\Services\Gestion\AlertasService;
use App\Services\IndicadoresService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TableroController extends Controller
{
    protected IndicadoresService $indicadoresService;
    protected EtlService $etlService;

    public function __construct(IndicadoresService $indicadoresService, EtlService $etlService, private AlertasService $alertasService)
    {
        $this->indicadoresService = $indicadoresService;
        $this->etlService = $etlService;
    }

    /**
     * Muestra el tablero interactivo de seguimiento gerencial.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'modo' => ['nullable', 'string', Rule::in([IndicadoresService::MODO_CORTE_COMUN, IndicadoresService::MODO_ULTIMO_REPORTE])],
            'fecha_corte' => ['nullable', 'date_format:Y-m-d'],
            'id_objetivo' => ['nullable', 'integer', 'exists:objetivo_gd,id_objetivo'],
            'id_responsable' => ['nullable', 'integer', 'exists:responsable,id_responsable'],
            'estado' => ['nullable', 'string', Rule::in(['Pendiente', 'En curso', 'Cerrado'])],
            'q' => ['nullable', 'string', 'max:100'],
            'origen' => ['nullable', 'string', Rule::in(['OPERATIVO', 'DW'])],
        ]);

        $modo = $validated['modo'] ?? IndicadoresService::MODO_CORTE_COMUN;
        $origen = $validated['origen'] ?? 'OPERATIVO';

        // Fechas de corte disponibles en la base de datos
        $fechasCorteDisponibles = DB::table('avance_presupuestal')
            ->select('fecha_reporte', DB::raw('COUNT(*) as total_proyectos'))
            ->groupBy('fecha_reporte')
            ->orderByDesc('fecha_reporte')
            ->get();

        $fechaCortePredeterminada = $fechasCorteDisponibles->first()->fecha_reporte ?? '2024-06-30';
        $fechaCorte = $validated['fecha_corte'] ?? $fechaCortePredeterminada;

        $filtros = [
            'modo' => $modo,
            'fecha_corte' => $fechaCorte,
            'id_objetivo' => $validated['id_objetivo'] ?? null,
            'id_responsable' => $validated['id_responsable'] ?? null,
            'estado' => $validated['estado'] ?? null,
            'q' => $validated['q'] ?? null,
        ];

        // Estado del Data Warehouse y sincronización
        $estadoDw = $this->etlService->estaDesactualizado();

        // 1. Obtención de datos según el origen elegido (A06: Consulta DW filtrada con paridad)
        if ($origen === 'DW') {
            $datos = $this->etlService->consultarDw($filtros);
            $metricasDw = $this->etlService->obtenerMetricas();
            $codigosVisibles = collect($datos['proyectos'])->pluck('codigo_pgd')->all();
            $alertas = collect($metricasDw['alertas'])->filter(fn ($a) => in_array($a->codigo_pgd, $codigosVisibles, true))->values();
            $cortes = DB::connection('dw_lector')->table('fact_avance_proyecto')
                ->whereIn('id_proyecto', collect($datos['proyectos'])->pluck('id_proyecto')->all());
        } else {
            // Cargar datos en vivo desde el motor operativo de la Etapa 10
            $datos = $this->indicadoresService->calcularCartera($filtros);
            $idsVisibles = collect($datos['proyectos'])->pluck('id_proyecto')->all();

            // Obtener alertas de calidad operativa respetando los filtros activos del tablero (P0-2)
            $alertas = $idsVisibles === []
                ? collect()
                : DB::table('hito as h')
                    ->join('proyecto as p', 'h.id_proyecto', '=', 'p.id_proyecto')
                    ->join('responsable as r', 'p.id_responsable', '=', 'r.id_responsable')
                    ->whereIn('p.id_proyecto', $idsVisibles)
                    ->where('h.en_linea_base', 1)
                    ->where('h.fecha_prevista', '<', $fechaCorte)
                    ->where(function ($q) use ($fechaCorte) {
                        $q->whereNull('h.fecha_cierre')->orWhere('h.fecha_cierre', '>', $fechaCorte);
                    })
                    ->select(
                        DB::raw("'Hito vencido' as tipo_alerta"),
                        DB::raw("'ALTA' as severidad"),
                        DB::raw("CONCAT('Hito \"', h.descripcion, '\" venció el ', h.fecha_prevista, ' y sigue sin cierre') as detalle"),
                        'p.codigo_pgd',
                        'p.nombre as proyecto',
                        'r.nombre as responsable'
                    )
                    ->get();

            $cortes = DB::table('avance_presupuestal')->whereIn('id_proyecto', $idsVisibles);
        }

        $evolucion = $this->evolucionComparable(
            $cortes->select('id_proyecto', 'fecha_reporte', 'presupuesto_planificado', 'gasto_acumulado')->get(),
            $modo === IndicadoresService::MODO_CORTE_COMUN ? $fechaCorte : null
        );

        return view('tablero', [
            'usuario' => Auth::user(),
            'datos' => $datos,
            'filtros' => $filtros,
            'origen' => $origen,
            'fechasCorteDisponibles' => $fechasCorteDisponibles,
            'fechaCorteSeleccionada' => $fechaCorte,
            'objetivos' => ObjetivoGd::orderBy('codigo')->get(),
            'responsables' => Responsable::orderBy('nombre')->get(),
            'estadoDw' => $estadoDw,
            'alertas' => $alertas,
            'evolucion' => $evolucion,
            'hoy' => $this->situacionDeHoy(collect($datos['proyectos'])->pluck('id_proyecto')),
        ]);
    }

    /** Alertas y riesgos abiertos a la fecha de hoy (no dependen del corte), solo de los proyectos que muestra el tablero. */
    private function situacionDeHoy(Collection $ids): array
    {
        $resultado = $this->alertasService->generar();
        $alertas = $resultado['alertas']->whereIn('id_proyecto', $ids);
        $riesgos = DB::connection('lector')->table('riesgo_proyecto as g')
            ->join('proyecto as p', 'p.id_proyecto', '=', 'g.id_proyecto')
            ->whereIn('g.id_proyecto', $ids)->where('g.estado', '<>', 'Cerrado')
            ->select('g.id_proyecto', 'g.descripcion', 'g.exposicion', 'p.codigo_pgd')
            ->orderByDesc('g.exposicion')->orderBy('p.codigo_pgd')->get()
            ->each(fn ($g) => $g->nivel = AlertasService::nivelRiesgo((int) $g->exposicion, $resultado['parametros']));

        return [
            'fecha' => $resultado['fecha'],
            'alertas' => $alertas->count(),
            'altas' => $alertas->where('severidad', 'ALTA')->count(),
            'riesgos' => $riesgos,
            'por_nivel' => collect(['Crítico', 'Medio', 'Bajo'])->mapWithKeys(fn ($n) => [$n => $riesgos->where('nivel', $n)->count()])->all(),
        ];
    }

    /**
     * Plan y gasto acumulados de un mismo grupo de proyectos: los que reportan en el corte elegido (o en el último).
     * Solo se usan las fechas en que todos ellos reportaron; sumar grupos distintos haría ver caídas que no existen.
     *
     * @return array{proyectos:int, puntos:array<int, array{fecha:string, plan:float, gasto:float}>}
     */
    private function evolucionComparable(Collection $cortes, ?string $hasta): array
    {
        $porFecha = $cortes->when($hasta, fn ($c) => $c->where('fecha_reporte', '<=', $hasta))->groupBy('fecha_reporte')->sortKeys();
        $grupo = ($hasta ? $porFecha->get($hasta, collect()) : ($porFecha->last() ?? collect()))->pluck('id_proyecto');

        return [
            'proyectos' => $grupo->count(),
            'puntos' => $grupo->isEmpty() ? [] : $porFecha
                ->map(fn ($filas) => $filas->whereIn('id_proyecto', $grupo))
                ->filter(fn ($filas) => $filas->count() === $grupo->count())
                ->map(fn ($filas, $fecha) => [
                    'fecha' => (string) $fecha,
                    'plan' => (float) $filas->sum('presupuesto_planificado'),
                    'gasto' => (float) $filas->sum('gasto_acumulado'),
                ])->values()->all(),
        ];
    }
}
