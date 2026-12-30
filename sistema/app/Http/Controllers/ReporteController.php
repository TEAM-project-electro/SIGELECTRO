<?php

namespace App\Http\Controllers;

use App\Models\ObjetivoGd;
use App\Models\Responsable;
use App\Services\EtlService;
use App\Services\Gestion\AlertasService;
use App\Services\IndicadoresService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller
{
    protected IndicadoresService $indicadoresService;
    protected EtlService $etlService;

    public function __construct(IndicadoresService $indicadoresService, EtlService $etlService)
    {
        $this->indicadoresService = $indicadoresService;
        $this->etlService = $etlService;
    }

    /** Partes que puede llevar un reporte: clave => [título, descripción, icono, incluida al inicio]. */
    public const SECCIONES = [
        'indicadores' => ['Indicadores principales', 'Avance de hitos, retraso, desviación y monto de la cartera.', 'gauge', true],
        'objetivos' => ['Resumen por objetivo', 'Proyectos, monto y avance de hitos de cada objetivo.', 'target', true],
        'detalle' => ['Detalle por proyecto', 'Una fila por proyecto con hitos, plan, gasto y desviación.', 'table-2', true],
        'vencidos' => ['Hitos vencidos', 'Los hitos de línea base sin cerrar en la fecha evaluada.', 'calendar-clock', false],
        'riesgos' => ['Riesgos abiertos', 'Los riesgos registrados a hoy, del más al menos expuesto.', 'shield-alert', false],
    ];

    /** Paso previo: elegir proyectos, contenido y formato antes de generar. */
    public function index()
    {
        $db = DB::connection('lector');

        return view('reportes.index', [
            'secciones' => self::SECCIONES,
            'fechas' => $db->table('avance_presupuestal')->distinct()->orderByDesc('fecha_reporte')->pluck('fecha_reporte'),
            'objetivos' => ObjetivoGd::orderBy('codigo')->get(),
            'responsables' => Responsable::whereHas('proyectos')->orderBy('nombre')->get(),
            'proyectos' => $db->table('proyecto')->select('estado', 'id_objetivo', 'id_responsable')->get(),
        ]);
    }

    /**
     * Valida y obtiene los datos del reporte garantizando paridad exacta con el tablero.
     */
    protected function obtenerDatosReporte(Request $request): array
    {
        $validated = $request->validate([
            'modo' => ['nullable', 'string', Rule::in([IndicadoresService::MODO_CORTE_COMUN, IndicadoresService::MODO_ULTIMO_REPORTE])],
            'fecha_corte' => ['nullable', 'date_format:Y-m-d'],
            'id_objetivo' => ['nullable', 'integer', 'exists:objetivo_gd,id_objetivo'],
            'id_responsable' => ['nullable', 'integer', 'exists:responsable,id_responsable'],
            'estado' => ['nullable', 'string', Rule::in(['Pendiente', 'En curso', 'Cerrado'])],
            'q' => ['nullable', 'string', 'max:100'],
            'origen' => ['nullable', 'string', Rule::in(['OPERATIVO', 'DW'])],
            'revision_esperada' => ['nullable', 'integer'],
            'secciones' => ['sometimes', 'array', 'min:1'],
            'secciones.*' => ['string', Rule::in(array_keys(self::SECCIONES))],
            'titulo' => ['nullable', 'string', 'max:100'],
            'observaciones' => ['nullable', 'string', 'max:600'],
            'orientacion' => ['nullable', Rule::in(['landscape', 'portrait'])],
            'tinta' => ['nullable', Rule::in(['gris', 'color'])],
        ]);

        $modo = $validated['modo'] ?? IndicadoresService::MODO_CORTE_COMUN;
        $origen = $validated['origen'] ?? 'OPERATIVO';

        $fechaCorte = $validated['fecha_corte'] ?? (DB::table('avance_presupuestal')->max('fecha_reporte') ?? '2024-06-30');

        $filtros = [
            'modo' => $modo,
            'fecha_corte' => $fechaCorte,
            'id_objetivo' => $validated['id_objetivo'] ?? null,
            'id_responsable' => $validated['id_responsable'] ?? null,
            'estado' => $validated['estado'] ?? null,
            'q' => $validated['q'] ?? null,
        ];

        $estadoDw = $this->etlService->estaDesactualizado();

        if ($origen === 'DW') {
            $datos = $this->etlService->consultarDw($filtros);
        } else {
            $datos = $this->indicadoresService->calcularCartera($filtros);
        }

        // Validación de consistencia temporal de revisión
        $revisionActual = (int) $datos['contexto']['revision_datos'];
        $revisionEsperada = $validated['revision_esperada'] ?? null;
        $revisionDiscrepancia = ($revisionEsperada !== null && (int)$revisionEsperada !== $revisionActual);

        // Sin elección previa, el reporte conserva su contenido habitual: indicadores y detalle.
        $secciones = $validated['secciones'] ?? ['indicadores', 'detalle'];
        $proyectos = collect($datos['proyectos']);

        return [
            'secciones' => $secciones,
            'titulo' => $validated['titulo'] ?? null ?: 'Reporte Gerencial de Cartera PGD',
            'observaciones' => $validated['observaciones'] ?? null,
            'orientacion' => $validated['orientacion'] ?? 'landscape',
            'tinta' => $validated['tinta'] ?? 'gris',
            'por_objetivo' => in_array('objetivos', $secciones, true) ? $this->resumenPorObjetivo($proyectos) : collect(),
            'vencidos' => in_array('vencidos', $secciones, true) ? $this->hitosVencidos($proyectos) : collect(),
            'riesgos' => in_array('riesgos', $secciones, true) ? $this->riesgosAbiertos($proyectos) : collect(),
            'por_estado' => $this->porEstado($proyectos),
            'lectura' => $this->lectura($datos['resumen'], $proyectos),
            'filtros_texto' => $this->filtrosEnTexto($filtros),
            'datos' => $datos,
            'filtros' => $filtros,
            'origen' => $origen,
            'revision_actual' => $revisionActual,
            'revision_esperada' => $revisionEsperada,
            'revision_discrepancia' => $revisionDiscrepancia,
            'fecha_emision' => Carbon::now('America/Lima')->format('Y-m-d H:i:s'),
            'usuario_emisor' => Auth::user()->nombre . ' (' . Auth::user()->perfil . ')',
        ];
    }

    /** Proyectos agrupados por estado: primero lo que está en marcha. */
    private function porEstado(Collection $proyectos): Collection
    {
        return collect(['En curso', 'Pendiente', 'Cerrado'])
            ->mapWithKeys(fn ($e) => [$e => $proyectos->where('estado', $e)->sortBy('codigo_pgd')->values()])
            ->filter->isNotEmpty();
    }

    /** Filtros aplicados, con nombres legibles, para que el documento diga qué abarca. */
    private function filtrosEnTexto(array $filtros): array
    {
        return array_values(array_filter([
            $filtros['estado'] ? "estado: {$filtros['estado']}" : null,
            $filtros['id_objetivo'] ? 'objetivo: '.ObjetivoGd::whereKey($filtros['id_objetivo'])->value('codigo') : null,
            $filtros['id_responsable'] ? 'responsable: '.Responsable::whereKey($filtros['id_responsable'])->value('nombre') : null,
            $filtros['q'] ? "contienen «{$filtros['q']}»" : null,
        ]));
    }

    /** Frases que explican los indicadores con los mismos datos del reporte. */
    private function lectura(array $resumen, Collection $proyectos): array
    {
        $frases = [];
        $hitos = $resumen['avance_hitos'];
        if ($hitos['denominador'] > 0) {
            $frases[] = "Se concluyeron {$hitos['numerador']} de {$hitos['denominador']} hitos de línea base ({$hitos['valor_formateado']}).";
        }
        $retrasados = $proyectos->filter(fn ($p) => $p['hitos']['con_retraso'])->pluck('codigo_pgd')->sort()->values();
        if ($retrasados->isNotEmpty()) {
            $frases[] = ($retrasados->count() === 1 ? 'Tiene hitos vencidos el proyecto ' : 'Tienen hitos vencidos los proyectos ').$retrasados->join(', ', ' y ').'.';
        } elseif ($resumen['proyectos_retraso']['denominador'] > 0) {
            $frases[] = 'Ningún proyecto activo tiene hitos vencidos.';
        }
        $d = $resumen['desviacion_presupuestal'];
        if ($d['presupuesto_planificado'] > 0) {
            $diferencia = $d['gasto_acumulado'] - $d['presupuesto_planificado'];
            $frases[] = abs($diferencia) < 0.005
                ? 'El gasto acumulado es igual al planificado.'
                : 'El gasto acumulado es S/ '.number_format(abs($diferencia), 2).($diferencia < 0 ? ' menor' : ' mayor').' que el planificado.';
        }
        $sinRegistro = $proyectos->filter(fn ($p) => !$p['hitos']['evaluable'] && !$p['financiero']['tiene_corte'])->count();
        if ($sinRegistro > 0) {
            $frases[] = $sinRegistro === 1 ? 'Un proyecto no tiene hitos ni cortes en esta fecha.' : "{$sinRegistro} proyectos no tienen hitos ni cortes en esta fecha.";
        }

        return $frases;
    }

    private function resumenPorObjetivo(Collection $proyectos): Collection
    {
        return $proyectos->groupBy(fn ($p) => $p['objetivo']['codigo'])->sortKeys()->map(fn ($ps, $codigo) => [
            'codigo' => $codigo,
            'descripcion' => $ps->first()['objetivo']['descripcion'],
            'proyectos' => $ps->count(),
            'monto' => (float) $ps->sum('monto'),
            'concluidos' => $ps->sum(fn ($p) => $p['hitos']['concluidos_lb']),
            'total' => $ps->sum(fn ($p) => $p['hitos']['total_lb']),
            'vencidos' => $ps->sum(fn ($p) => $p['hitos']['vencidos_lb']),
        ])->values();
    }

    /** Hitos de línea base sin cerrar en la fecha en que se evaluó cada proyecto. */
    private function hitosVencidos(Collection $proyectos): Collection
    {
        $porId = $proyectos->keyBy('id_proyecto');

        return DB::connection('lector')->table('hito')->whereIn('id_proyecto', $porId->keys())->where('en_linea_base', 1)
            ->orderBy('fecha_prevista')->get(['id_proyecto', 'descripcion', 'fecha_prevista', 'fecha_cierre'])
            ->filter(function ($h) use ($porId) {
                $corte = $porId[$h->id_proyecto]['fecha_evaluacion'];
                return $corte && $h->fecha_prevista < $corte && ($h->fecha_cierre === null || $h->fecha_cierre > $corte);
            })
            ->map(function ($h) use ($porId) {
                $p = $porId[$h->id_proyecto];
                return ['codigo' => $p['codigo_pgd'], 'proyecto' => $p['nombre'], 'hito' => $h->descripcion, 'prevista' => $h->fecha_prevista,
                    'dias' => (int) Carbon::parse($h->fecha_prevista)->diffInDays(Carbon::parse($p['fecha_evaluacion'])), 'responsable' => $p['responsable']['nombre']];
            })->values();
    }

    private function riesgosAbiertos(Collection $proyectos): Collection
    {
        $parametros = AlertasService::parametros();

        return DB::connection('lector')->table('riesgo_proyecto as g')
            ->join('proyecto as p', 'p.id_proyecto', '=', 'g.id_proyecto')->join('responsable as r', 'r.id_responsable', '=', 'g.id_responsable')
            ->whereIn('g.id_proyecto', $proyectos->pluck('id_proyecto'))->where('g.estado', '<>', 'Cerrado')
            ->orderByDesc('g.exposicion')->orderBy('p.codigo_pgd')
            ->get(['p.codigo_pgd', 'g.descripcion', 'g.exposicion', 'g.plan_respuesta', 'g.estado', 'r.nombre as dueno'])
            ->each(fn ($g) => $g->nivel = AlertasService::nivelRiesgo((int) $g->exposicion, $parametros));
    }

    /**
     * Muestra la vista web imprimible (preparada para imprimir o guardar como PDF en navegador).
     */
    public function imprimir(Request $request)
    {
        $payload = $this->obtenerDatosReporte($request);

        return view('reportes.imprimir', $payload);
    }

    /**
     * Descarga el reporte consolidado y detallado en formato CSV con codificación UTF-8.
     */
    public function exportarCsv(Request $request): StreamedResponse
    {
        $payload = $this->obtenerDatosReporte($request);
        $datos = $payload['datos'];
        $resumen = $datos['resumen'];
        $contexto = $datos['contexto'];

        $nombreArchivo = 'reporte_sig_electrocentro_' . strtolower($contexto['modo']) . '_' . date('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nombreArchivo}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($payload, $datos, $resumen, $contexto) {
            $file = fopen('php://output', 'w');

            // Insertar BOM UTF-8 para garantizar apertura transparente en Excel
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // 1. Manifiesto y Metadatos Institucionales
            fputcsv($file, ['SIG ELECTROCENTRO S. A. - SEGUIMIENTO DE CARTERA PGD']);
            fputcsv($file, ['Fuente', 'Proyectos y montos del PGD 2023 a 2026. Hitos, cortes y riesgos registrados en SIGELECTRO.']);
            fputcsv($file, ['Título', $this->sanitizarCsv($payload['titulo'])]);
            if ($payload['observaciones']) {
                fputcsv($file, ['Observaciones', $this->sanitizarCsv($payload['observaciones'])]);
            }
            fputcsv($file, ['Fecha de Emisión', $payload['fecha_emision'] . ' (America/Lima)']);
            fputcsv($file, ['Usuario Emisor', $this->sanitizarCsv($payload['usuario_emisor'])]);
            fputcsv($file, ['Modalidad Temporal', $contexto['modo']]);
            fputcsv($file, ['Fecha de Corte / Límite', $contexto['fecha_corte']]);
            fputcsv($file, ['Rango Fechas Efectivas', $contexto['rango_fechas_texto']]);
            fputcsv($file, ['Origen de Datos', $contexto['origen']]);
            fputcsv($file, ['Revisión Técnica', 'v' . $payload['revision_actual']]);
            fputcsv($file, ['Moneda', 'PEN (S/)']);

            if ($payload['revision_discrepancia']) {
                fputcsv($file, ['ADVERTENCIA', "La cartera mutó tras la consulta inicial (Rev. esperada: v{$payload['revision_esperada']} vs v{$payload['revision_actual']})"]);
            }

            fputcsv($file, []); // Línea en blanco

            if (in_array('indicadores', $payload['secciones'], true)) {
                // 2. Resumen de los Cuatro Indicadores Canónicos
                fputcsv($file, ['RESUMEN EJECUTIVO DE INDICADORES (RF04)']);
                fputcsv($file, ['Indicador', 'Valor', 'Unidad', 'Numerador', 'Denominador', 'Cobertura', 'Interpretación']);
                fputcsv($file, [
                    'Avance de Hitos (Línea Base)',
                    $resumen['avance_hitos']['valor_formateado'],
                    '%',
                    $resumen['avance_hitos']['numerador'],
                    $resumen['avance_hitos']['denominador'],
                    $resumen['avance_hitos']['cobertura_proyectos'],
                    'Hitos de línea base concluidos al corte sobre el total de línea base',
                ]);
                fputcsv($file, [
                    'Proyectos con Retraso',
                    $resumen['proyectos_retraso']['valor_formateado'],
                    '%',
                    $resumen['proyectos_retraso']['numerador'],
                    $resumen['proyectos_retraso']['denominador'],
                    $resumen['proyectos_retraso']['cobertura_proyectos'],
                    'Proyectos activos evaluables con al menos un hito de línea base vencido',
                ]);
                fputcsv($file, [
                    'Desviación Presupuestal',
                    $resumen['desviacion_presupuestal']['valor_formateado'],
                    '%',
                    number_format($resumen['desviacion_presupuestal']['gasto_acumulado'], 2, '.', ''),
                    number_format($resumen['desviacion_presupuestal']['presupuesto_planificado'], 2, '.', ''),
                    $resumen['desviacion_presupuestal']['cobertura_proyectos'],
                    'Gasto acumulado vs presupuesto planificado acumulado para cortes elegibles',
                ]);
                fputcsv($file, [
                    'Composición de Estados de Cartera',
                    "En curso: {$resumen['conteo_estados']['En curso']} | Pendiente: {$resumen['conteo_estados']['Pendiente']} | Cerrado: {$resumen['conteo_estados']['Cerrado']}",
                    'Proyectos',
                    $resumen['total_proyectos'],
                    $resumen['total_proyectos'],
                    "Monto total: S/ " . number_format($resumen['monto_total_cartera'], 2, '.', ''),
                    'Distribución de proyectos por estado vigente',
                ]);

                fputcsv($file, []); // Línea en blanco
            }

            if ($payload['por_objetivo']->isNotEmpty()) {
                fputcsv($file, ['RESUMEN POR OBJETIVO']);
                fputcsv($file, ['Código', 'Objetivo', 'Proyectos', 'Monto (S/)', 'Hitos LB Concluidos', 'Hitos LB Totales', 'Hitos LB Vencidos']);
                foreach ($payload['por_objetivo'] as $o) {
                    fputcsv($file, [$o['codigo'], $this->sanitizarCsv($o['descripcion']), $o['proyectos'], number_format($o['monto'], 2, '.', ''), $o['concluidos'], $o['total'], $o['vencidos']]);
                }
                fputcsv($file, []);
            }

            if (in_array('detalle', $payload['secciones'], true)) {
                // 3. Detalle Proyecto por Proyecto
                fputcsv($file, ['DETALLE INDIVIDUAL DE PROYECTOS']);
                fputcsv($file, [
                    'Código PGD',
                    'Nombre del Proyecto',
                    'Objetivo PGD',
                    'Responsable Titular',
                    'Estado Vigente',
                    'Monto Presupuestado (S/)',
                    'Fecha Corte Evaluada',
                    'Hitos LB Concluidos',
                    'Hitos LB Totales',
                    'Avance Hitos (%)',
                    'Con Retraso',
                    'Hitos LB Vencidos',
                    'Presupuesto Planificado (S/)',
                    'Gasto Acumulado (S/)',
                    'Diferencia Financiera (S/)',
                    'Desviación Presupuestal (%)',
                    'Observación Financiera',
                ]);

                foreach ($datos['proyectos'] as $p) {
                    fputcsv($file, [
                        $this->sanitizarCsv($p['codigo_pgd'], true), // Conservar ceros y texto
                        $this->sanitizarCsv($p['nombre']),
                        $this->sanitizarCsv(($p['objetivo']['codigo'] ?? '') . ' - ' . ($p['objetivo']['descripcion'] ?? '')),
                        $this->sanitizarCsv($p['responsable']['nombre']),
                        $p['estado'],
                        number_format($p['monto'], 2, '.', ''),
                        $p['fecha_evaluacion'] ?? 'Sin fecha',
                        $p['hitos']['evaluable'] ? $p['hitos']['concluidos_lb'] : 'No aplica',
                        $p['hitos']['evaluable'] ? $p['hitos']['total_lb'] : 'No aplica',
                        $p['hitos']['evaluable'] ? ($p['hitos']['avance_pct'] !== null ? number_format($p['hitos']['avance_pct'], 2, '.', '') : 'No aplica') : 'Sin línea base',
                        $p['hitos']['evaluable'] ? ($p['hitos']['con_retraso'] ? 'SÍ' : 'NO') : 'No aplica',
                        $p['hitos']['evaluable'] ? $p['hitos']['vencidos_lb'] : 0,
                        $p['financiero']['tiene_corte'] && $p['financiero']['presupuesto_planificado'] !== null ? number_format($p['financiero']['presupuesto_planificado'], 2, '.', '') : 'Sin corte exacto',
                        $p['financiero']['tiene_corte'] && $p['financiero']['gasto_acumulado'] !== null ? number_format($p['financiero']['gasto_acumulado'], 2, '.', '') : 'Sin corte exacto',
                        $p['financiero']['tiene_corte'] && $p['financiero']['diferencia'] !== null ? number_format($p['financiero']['diferencia'], 2, '.', '') : 'Sin corte exacto',
                        $p['financiero']['tiene_corte'] && $p['financiero']['desviacion_pct'] !== null ? number_format($p['financiero']['desviacion_pct'], 2, '.', '') : ($p['financiero']['tiene_corte'] ? 'No aplica' : 'Sin corte exacto'),
                        $p['financiero']['observacion'] ?? 'Corte conforme',
                    ]);
                }
            }

            if ($payload['vencidos']->isNotEmpty()) {
                fputcsv($file, []);
                fputcsv($file, ['HITOS VENCIDOS EN LA FECHA EVALUADA']);
                fputcsv($file, ['Código PGD', 'Proyecto', 'Hito', 'Fecha Prevista', 'Días de Atraso', 'Responsable']);
                foreach ($payload['vencidos'] as $h) {
                    fputcsv($file, [$this->sanitizarCsv($h['codigo'], true), $this->sanitizarCsv($h['proyecto']), $this->sanitizarCsv($h['hito']), $h['prevista'], $h['dias'], $this->sanitizarCsv($h['responsable'])]);
                }
            }

            if ($payload['riesgos']->isNotEmpty()) {
                fputcsv($file, []);
                fputcsv($file, ['RIESGOS ABIERTOS A LA FECHA DE EMISIÓN']);
                fputcsv($file, ['Código PGD', 'Riesgo', 'Nivel', 'Exposición (1 a 25)', 'Plan de Respuesta', 'Dueño', 'Estado']);
                foreach ($payload['riesgos'] as $g) {
                    fputcsv($file, [$this->sanitizarCsv($g->codigo_pgd, true), $this->sanitizarCsv($g->descripcion), $g->nivel, $g->exposicion, $this->sanitizarCsv($g->plan_respuesta), $this->sanitizarCsv($g->dueno), $g->estado]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Mitiga inyección de fórmulas CSV (CSV Injection) sin alterar números legítimos con signo.
     */
    protected function sanitizarCsv(?string $valor, bool $forzarTexto = false): string
    {
        if ($valor === null) {
            return '';
        }

        $trimmed = trim($valor);

        // Si es número entero o decimal válido (incluso negativo como -6.40 o +2.50), no alterar
        if (!$forzarTexto && is_numeric($trimmed)) {
            return $trimmed;
        }

        // Mitigar caracteres peligrosos al inicio para evitar ejecución de fórmulas en Excel (=, +, -, @, \t, \r)
        if ($forzarTexto || preg_match('/^[=\+\-@\t\r]/', $trimmed)) {
            return "'" . $trimmed;
        }

        return $trimmed;
    }
}
