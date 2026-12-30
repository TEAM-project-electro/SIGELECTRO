@extends('layouts.app')

@section('title', 'Tablero Gerencial')

@section('content')
@php
    $resumen = $datos['resumen'];
    $consulta = array_merge(request()->query(), ['revision_esperada' => $datos['contexto']['revision_datos']]);
    $avanceNum = is_numeric($resumen['avance_hitos']['valor'] ?? null) ? min(100, max(0, (float) $resumen['avance_hitos']['valor'])) : 0;
    $totProy = max(1, (int) $resumen['total_proyectos']);
@endphp

{{-- Encabezado ejecutivo --}}
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-2 mb-1.5">
            <span class="inline-flex items-center px-2 py-0.5 rounded text-2xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                DATOS DEMOSTRATIVOS
            </span>
            <span class="inline-flex items-center gap-1.5 text-xs text-slate-600">
                <span class="w-1.5 h-1.5 rounded-full {{ $origen === 'DW' ? 'bg-brand-600' : 'bg-energy-500' }}" aria-hidden="true"></span>
                <span>{{ $origen === 'DW' ? 'Data Mart Analítico' : 'Base Operativa en Vivo' }}</span>
            </span>
            <span class="text-xs tabular-nums text-slate-500">v{{ $datos['contexto']['revision_datos'] }}</span>
            @if($estadoDw['desactualizado'])
                <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-2xs font-medium text-amber-800">
                    Data Mart desactualizado (v{{ $estadoDw['revision_dw'] }})
                    @if(Auth::user()->esAdmin())
                        <button type="button" onclick="ejecutarRecargaEtl()" class="underline font-semibold text-brand-800 hover:text-brand-950">Actualizar</button>
                    @endif
                </span>
            @endif
        </div>
        <h1 class="sig-titulo">Tablero Gerencial de Seguimiento PGD</h1>
        <p class="text-sm text-slate-600 mt-1">{{ $datos['contexto']['rango_fechas_texto'] }}</p>
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="{{ route('reportes.csv', $consulta) }}" class="sig-btn-secondary">
            <x-icon name="download" class="w-4 h-4" />
            <span>Descargar CSV</span>
        </a>
        <a href="{{ route('reportes.imprimir', $consulta) }}" target="_blank" rel="noopener" class="sig-btn-primary">
            <x-icon name="printer" class="w-4 h-4" />
            <span>Ver reporte</span>
        </a>
    </div>
</div>

{{-- Barra integrada de filtros (RF05) --}}
<form method="GET" action="{{ route('tablero') }}"
      class="sig-panel p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
    <div>
        <label for="modo" class="block text-xs font-semibold text-slate-700 mb-1">Modalidad</label>
        <select id="modo" name="modo" class="sig-input text-xs py-2">
            <option value="CORTE_COMUN" @selected($filtros['modo'] === 'CORTE_COMUN')>Fecha común</option>
            <option value="ULTIMO_REPORTE_POR_PROYECTO" @selected($filtros['modo'] === 'ULTIMO_REPORTE_POR_PROYECTO')>Último reporte</option>
        </select>
    </div>
    <div>
        <label for="fecha_corte" class="block text-xs font-semibold text-slate-700 mb-1">Fecha de corte</label>
        <select id="fecha_corte" name="fecha_corte" class="sig-input text-xs py-2 tabular-nums">
            @foreach($fechasCorteDisponibles as $fc)
                <option value="{{ $fc->fecha_reporte }}" @selected($fechaCorteSeleccionada === $fc->fecha_reporte)>{{ $fc->fecha_reporte }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="estado" class="block text-xs font-semibold text-slate-700 mb-1">Estado</label>
        <select id="estado" name="estado" class="sig-input text-xs py-2">
            <option value="">Todos</option>
            @foreach(['Pendiente', 'En curso', 'Cerrado'] as $e)
                <option value="{{ $e }}" @selected(($filtros['estado'] ?? '') === $e)>{{ $e }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="id_responsable" class="block text-xs font-semibold text-slate-700 mb-1">Responsable</label>
        <select id="id_responsable" name="id_responsable" class="sig-input text-xs py-2">
            <option value="">Todos</option>
            @foreach($responsables as $r)
                <option value="{{ $r->id_responsable }}" @selected(($filtros['id_responsable'] ?? '') == $r->id_responsable)>{{ $r->nombre }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="origen" class="block text-xs font-semibold text-slate-700 mb-1">Origen de datos</label>
        <select id="origen" name="origen" class="sig-input text-xs py-2">
            <option value="OPERATIVO" @selected($origen === 'OPERATIVO')>Operativo</option>
            <option value="DW" @selected($origen === 'DW')>Data Mart</option>
        </select>
    </div>
    <div class="flex gap-2">
        <button type="submit" class="flex-1 sig-btn-primary py-2">Aplicar</button>
        <a href="{{ route('tablero') }}" class="sig-btn-secondary py-2 px-3">Limpiar</a>
    </div>
</form>

{{-- Cuatro indicadores de cartera (RF04) --}}
<section aria-label="Indicadores principales de cartera">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-stat-card titulo="Avance de Hitos (LB)" icono="flag" tono="azul" :valor="$resumen['avance_hitos']['valor_formateado']">
            <div class="h-2 rounded-full bg-slate-200/80 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-brand-500" style="width: {{ $avanceNum }}%"></div></div>
            <p>{{ $resumen['avance_hitos']['numerador'] }} de {{ $resumen['avance_hitos']['denominador'] }} hitos concluidos</p>
        </x-stat-card>

        @php $enRetraso = (int) $resumen['proyectos_retraso']['numerador']; @endphp
        <x-stat-card titulo="Proyectos con Retraso" icono="clock-alert" :tono="$enRetraso > 0 ? 'rojo' : 'verde'" :alerta="$enRetraso > 0" :valor="$resumen['proyectos_retraso']['valor_formateado']">
            <div class="flex gap-1" aria-hidden="true">
                @for($i = 0; $i < min(20, (int) $resumen['proyectos_retraso']['denominador']); $i++)
                    <span class="h-2 flex-1 rounded-full {{ $i < $enRetraso ? 'bg-rose-600' : 'bg-slate-200/80' }}"></span>
                @endfor
            </div>
            <p>{{ $enRetraso }} de {{ $resumen['proyectos_retraso']['denominador'] }} proyectos activos</p>
        </x-stat-card>

        @php $planTotal = (float) $resumen['desviacion_presupuestal']['presupuesto_planificado']; @endphp
        @php $gastoTotal = (float) $resumen['desviacion_presupuestal']['gasto_acumulado']; @endphp
        <x-stat-card titulo="Desviación Presupuestal" icono="wallet" tono="ambar" :valor="$resumen['desviacion_presupuestal']['valor_formateado']">
            <div class="h-2 rounded-full bg-slate-200/80 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-amber-600" style="width: {{ $planTotal > 0 ? min(100, $gastoTotal / $planTotal * 100) : 0 }}%"></div></div>
            <p>Gasto S/&nbsp;{{ number_format($gastoTotal, 2) }}<br>Plan S/&nbsp;{{ number_format($planTotal, 2) }}</p>
        </x-stat-card>

        <x-stat-card titulo="Proyectos por Estado" icono="folder-kanban" tono="violeta" :valor="$resumen['total_proyectos']">
            <div class="flex gap-0.5 h-2 rounded-full overflow-hidden bg-slate-200/80" aria-hidden="true">
                @foreach(['En curso' => 'bg-brand-500', 'Pendiente' => 'bg-amber-600', 'Cerrado' => 'bg-slate-500'] as $estado => $color)
                    @if($resumen['conteo_estados'][$estado] > 0)<span class="{{ $color }}" style="width: {{ $resumen['conteo_estados'][$estado] / $totProy * 100 }}%"></span>@endif
                @endforeach
            </div>
            <p class="flex flex-wrap gap-x-3 gap-y-1">
                @foreach(['En curso' => 'bg-brand-500', 'Pendiente' => 'bg-amber-600', 'Cerrado' => 'bg-slate-500'] as $estado => $color)
                    <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full {{ $color }}" aria-hidden="true"></span>{{ $estado }} {{ $resumen['conteo_estados'][$estado] }}</span>
                @endforeach
            </p>
        </x-stat-card>
    </div>
    <p class="flex items-start gap-2 text-xs text-slate-600 mt-3">
        <x-icon name="info" class="w-4 h-4 mt-px text-slate-500" />
        <span>Una desviación presupuestal negativa (gasto menor al plan) indica desfase en el devengado, no ahorro; una desviación positiva indica gasto superior al plan acumulado al mismo corte. “Sin datos” o “No aplica” señalan ausencia de registros evaluables o denominador cero.</span>
    </p>
</section>

@php
    $conCorte = collect($datos['proyectos'])->filter(fn ($p) => $p['financiero']['tiene_corte'] && $p['financiero']['presupuesto_planificado'] !== null)
        ->sortByDesc(fn ($p) => $p['financiero']['presupuesto_planificado'])->values();
    $escala = max(1, (float) $conCorte->max(fn ($p) => max($p['financiero']['presupuesto_planificado'], $p['financiero']['gasto_acumulado'])));
    $bajoPlan = $conCorte->filter(fn ($p) => $p['financiero']['gasto_acumulado'] < $p['financiero']['presupuesto_planificado'])->count();
    $atencion = $alertas->groupBy('codigo_pgd');
    $idsPorCodigo = collect($datos['proyectos'])->pluck('id_proyecto', 'codigo_pgd');
    $porObjetivo = collect($datos['proyectos'])->groupBy(fn ($p) => $p['objetivo']['codigo'])->sortKeys()->map(fn ($ps) => [
        'descripcion' => $ps->first()['objetivo']['descripcion'],
        'total' => $ps->sum(fn ($p) => $p['hitos']['total_lb']),
        'concluidos' => $ps->sum(fn ($p) => $p['hitos']['concluidos_lb']),
    ])->filter(fn ($o) => $o['total'] > 0);
@endphp

@if($conCorte->isNotEmpty() || $atencion->isNotEmpty())
<div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
    @if($conCorte->isNotEmpty())
        <section class="sig-panel p-5 min-w-0 {{ $atencion->isNotEmpty() ? 'xl:col-span-7' : 'xl:col-span-12' }}" aria-labelledby="titulo-plan-gasto">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2 mb-4">
                <div>
                    <h2 id="titulo-plan-gasto" class="text-base font-bold text-slate-900">Plan y gasto por proyecto</h2>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $bajoPlan }} de {{ $conCorte->count() }} proyectos con corte gastan menos de lo planificado. El porcentaje es la desviación.</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-700">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-brand-200" aria-hidden="true"></span>Plan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-brand-500" aria-hidden="true"></span>Gasto</span>
                </div>
            </div>
            <ul class="space-y-1">
                @foreach($conCorte as $p)
                    @php $f = $p['financiero']; @endphp
                    <li>
                        <a href="{{ route('proyectos.show', $p['id_proyecto']) }}#cortes" class="group relative grid grid-cols-[1fr_auto] sm:grid-cols-[minmax(0,15rem)_1fr_4.5rem] items-center gap-x-3 gap-y-1 rounded-lg -mx-2 px-2 py-1.5 hover:bg-slate-50">
                            <span class="flex items-baseline gap-2 min-w-0 text-sm text-slate-800"><span translate="no" class="font-bold text-brand-800">{{ $p['codigo_pgd'] }}</span><span class="truncate">{{ $p['nombre'] }}</span></span>
                            <span class="relative h-6 order-last sm:order-none col-span-2 sm:col-span-1">
                                <span class="absolute inset-y-0 left-0 rounded bg-brand-200" style="width: {{ $f['presupuesto_planificado'] / $escala * 100 }}%"></span>
                                <span class="absolute inset-y-1.5 left-0 rounded-r bg-brand-500" style="width: {{ $f['gasto_acumulado'] / $escala * 100 }}%"></span>
                            </span>
                            <span class="text-sm font-semibold text-slate-800 text-right tabular-nums">{{ $f['desviacion_formateada'] }}</span>
                            <span class="hidden group-hover:block group-focus-visible:block absolute right-2 bottom-full z-10 rounded-lg bg-brand-950 px-3 py-2 text-xs text-white shadow-elevated tabular-nums">
                                Plan S/ {{ number_format($f['presupuesto_planificado'], 2) }}<br>Gasto S/ {{ number_format($f['gasto_acumulado'], 2) }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    @if($atencion->isNotEmpty())
        <section class="sig-panel p-5 min-w-0 {{ $conCorte->isNotEmpty() ? 'xl:col-span-5' : 'xl:col-span-12' }}" aria-labelledby="titulo-atencion">
            <div class="flex items-start justify-between gap-3 mb-2">
                <div>
                    <h2 id="titulo-atencion" class="text-base font-bold text-slate-900">Requieren atención</h2>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $atencion->count() }} {{ $atencion->count() === 1 ? 'proyecto' : 'proyectos' }} con {{ $alertas->count() }} {{ $alertas->count() === 1 ? 'aviso' : 'avisos' }} en la fecha evaluada</p>
                </div>
                <a href="{{ route('alertas.index') }}" class="text-xs font-semibold text-brand-700 hover:underline whitespace-nowrap">Alertas a hoy</a>
            </div>
            <ul class="divide-y divide-slate-100">
                @foreach($atencion as $codigo => $avisos)
                    <li class="flex items-start gap-3 py-3">
                        <x-icon-tile icon="clock-alert" tono="rojo" size="sm" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ isset($idsPorCodigo[$codigo]) ? route('proyectos.show', $idsPorCodigo[$codigo]) : route('proyectos.index') }}" class="text-sm font-semibold text-slate-900 hover:text-brand-700 hover:underline"><span translate="no" class="sig-codigo mr-1">{{ $codigo }}</span> {{ $avisos->first()->proyecto ?? '' }}</a>
                            @foreach($avisos as $aviso)<p class="text-xs text-slate-600 mt-1 leading-snug">{{ $aviso->detalle }}</p>@endforeach
                        </div>
                        <span class="hidden sm:block text-xs text-slate-600 whitespace-nowrap">{{ $avisos->first()->responsable }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endif

@if(count($evolucion['puntos']) > 1 || $porObjetivo->isNotEmpty())
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @if(count($evolucion['puntos']) > 1)
        <section class="sig-panel p-5 min-w-0" aria-labelledby="titulo-evolucion">
            <h2 id="titulo-evolucion" class="text-base font-bold text-slate-900">Plan y gasto acumulados</h2>
            <p class="text-xs text-slate-600 mt-0.5">{{ $evolucion['proyectos'] === 1 ? 'El mismo proyecto' : 'Los mismos '.$evolucion['proyectos'].' proyectos' }} en {{ count($evolucion['puntos']) }} cortes, en soles</p>
            <div class="flex items-center gap-4 text-xs text-slate-700 mt-3">
                <span class="inline-flex items-center gap-1.5"><span class="w-5 border-t-2 border-dashed border-slate-500" aria-hidden="true"></span>Plan</span>
                <span class="inline-flex items-center gap-1.5"><span class="w-5 border-t-[3px] border-brand-500" aria-hidden="true"></span>Gasto</span>
            </div>
            <div class="h-56 mt-2"><canvas id="graficoEvolucion" aria-hidden="true"></canvas></div>
            <table class="sr-only">
                <caption>Plan y gasto acumulados por corte, en soles</caption>
                <tr><th>Corte</th><th>Plan</th><th>Gasto</th></tr>
                @foreach($evolucion['puntos'] as $punto)<tr><td>{{ $punto['fecha'] }}</td><td>{{ number_format($punto['plan'], 2) }}</td><td>{{ number_format($punto['gasto'], 2) }}</td></tr>@endforeach
            </table>
        </section>
    @endif

    @if($porObjetivo->isNotEmpty())
        <section class="sig-panel p-5 min-w-0" aria-labelledby="titulo-objetivos">
            <h2 id="titulo-objetivos" class="text-base font-bold text-slate-900">Hitos concluidos por objetivo</h2>
            <p class="text-xs text-slate-600 mt-0.5">Cada bloque es un hito de línea base</p>
            <ul class="mt-4 space-y-3.5">
                @foreach($porObjetivo as $codigo => $o)
                    <li class="grid grid-cols-[1fr_auto] sm:grid-cols-[minmax(0,14rem)_1fr_3.5rem] items-center gap-x-3 gap-y-1.5 text-sm" title="{{ $o['descripcion'] }}">
                        <span class="truncate text-slate-700"><span translate="no" class="font-bold text-slate-900">{{ $codigo }}</span> {{ $o['descripcion'] }}</span>
                        <span class="flex gap-1 order-last sm:order-none col-span-2 sm:col-span-1" aria-hidden="true">
                            @for($i = 0; $i < $o['total']; $i++)<span class="h-3.5 flex-1 max-w-[3.5rem] rounded {{ $i < $o['concluidos'] ? 'bg-cyan-600' : 'bg-slate-200' }}"></span>@endfor
                        </span>
                        <span class="text-right font-semibold text-slate-800 tabular-nums whitespace-nowrap">{{ $o['concluidos'] }} de {{ $o['total'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
@endif

{{-- Detalle por proyecto --}}
<section class="sig-panel overflow-hidden" aria-labelledby="titulo-detalle-proyectos">
    <div class="px-5 py-4 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h2 id="titulo-detalle-proyectos" class="text-base font-bold text-slate-900">Detalle de Proyectos en el Corte Evaluado</h2>
            <p class="text-xs text-slate-500 mt-0.5">{{ count($datos['proyectos']) }} proyectos incluidos en la vista actual</p>
        </div>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50/90 text-slate-600 text-left text-xs border-b border-slate-200/80">
                <tr>
                    <th class="py-3 px-5 font-semibold">Proyecto</th>
                    <th class="py-3 px-4 font-semibold">Responsable</th>
                    <th class="py-3 px-4 font-semibold">Estado</th>
                    <th class="py-3 px-4 font-semibold">Hitos LB</th>
                    <th class="py-3 px-4 font-semibold text-right whitespace-nowrap">Plan (S/)</th>
                    <th class="py-3 px-4 font-semibold text-right whitespace-nowrap">Gasto (S/)</th>
                    <th class="py-3 px-5 font-semibold text-right">Desviación</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($datos['proyectos'] as $p)
                    @php
                        $pctHitos = ($p['hitos']['evaluable'] && $p['hitos']['total_lb'] > 0)
                            ? round(($p['hitos']['concluidos_lb'] / $p['hitos']['total_lb']) * 100)
                            : null;
                    @endphp
                    <tr class="hover:bg-brand-50/35 transition-colors duration-150">
                        <td class="py-3.5 px-5 min-w-[300px]">
                            <a href="{{ route('proyectos.show', $p['id_proyecto']) }}"
                               class="group inline-flex items-baseline gap-2 font-semibold text-slate-900 hover:text-brand-700">
                                <span translate="no" class="sig-codigo">{{ $p['codigo_pgd'] }}</span>
                                <span class="group-hover:underline">{{ $p['nombre'] }}</span>
                            </a>
                            <span class="block text-2xs text-slate-500 mt-0.5">{{ $p['objetivo']['codigo'] ?? '' }}</span>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap text-slate-700">{{ $p['responsable']['nombre'] }}</td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <x-estado-proyecto :estado="$p['estado']" :retraso="$p['hitos']['con_retraso']" />
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap tabular-nums">
                            @if($p['hitos']['evaluable'])
                                <div class="flex items-center gap-2.5">
                                    <div class="w-16 h-1.5 rounded-full bg-slate-100 overflow-hidden shrink-0" aria-hidden="true">
                                        <div class="h-full rounded-full {{ $p['hitos']['con_retraso'] ? 'bg-rose-500' : 'bg-brand-600' }}" style="width: {{ $pctHitos }}%"></div>
                                    </div>
                                    <span class="text-xs font-semibold text-slate-800">{{ $p['hitos']['concluidos_lb'] }}/{{ $p['hitos']['total_lb'] }}</span>
                                </div>
                                @if($p['hitos']['con_retraso'])<p class="text-xs font-medium text-rose-700 mt-1">{{ $p['hitos']['vencidos_lb'] }} {{ $p['hitos']['vencidos_lb'] == 1 ? 'vencido' : 'vencidos' }}</p>@endif
                            @else
                                <span class="text-xs text-slate-500">Sin línea base</span>
                            @endif
                        </td>
                        <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap text-slate-600">
                            {{ $p['financiero']['tiene_corte'] && $p['financiero']['presupuesto_planificado'] !== null ? number_format($p['financiero']['presupuesto_planificado'], 2) : '—' }}
                        </td>
                        <td class="py-3.5 px-4 text-right tabular-nums whitespace-nowrap font-medium text-slate-900">
                            {{ $p['financiero']['tiene_corte'] && $p['financiero']['gasto_acumulado'] !== null ? number_format($p['financiero']['gasto_acumulado'], 2) : '—' }}
                        </td>
                        <td class="py-3.5 px-5 text-right tabular-nums whitespace-nowrap font-semibold {{ ($p['financiero']['desviacion_pct'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-700' }}">
                            {{ $p['financiero']['tiene_corte'] ? $p['financiero']['desviacion_formateada'] : 'Sin corte' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="py-12 px-5 text-center text-sm text-slate-500">
                            No se encontraron proyectos para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const lienzo = document.getElementById('graficoEvolucion');
        if (!lienzo || typeof window.Chart === 'undefined') return;
        const puntos = @json($evolucion['puntos']);
        const soles = new Intl.NumberFormat('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const mes = new Intl.DateTimeFormat('es-PE', { month: 'short', year: 'numeric', timeZone: 'UTC' });
        const instante = p => Date.parse(p.fecha + 'T00:00:00Z');
        const serie = (nombre, campo, color, extra) => ({
            label: nombre, data: puntos.map(p => ({ x: instante(p), y: p[campo] })), borderColor: color, backgroundColor: color,
            borderWidth: 2.5, pointRadius: 5, pointHoverRadius: 7, pointBorderColor: '#fff', pointBorderWidth: 2, clip: false, ...extra,
        });
        window.Chart.defaults.font.family = getComputedStyle(document.body).fontFamily;
        new window.Chart(lienzo, {
            type: 'line',
            data: { datasets: [serie('Plan', 'plan', '#5a6b80', { borderDash: [6, 5] }), serie('Gasto', 'gasto', '#1672c2', {})] },
            options: {
                responsive: true, maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#001836', padding: 10, cornerRadius: 8,
                        callbacks: { title: i => 'Corte ' + puntos[i[0].dataIndex].fecha, label: c => ' ' + c.dataset.label + ': S/ ' + soles.format(c.parsed.y) },
                    },
                },
                scales: {
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#e6ecf3' }, ticks: { color: '#5a6b80', font: { size: 12 }, maxTicksLimit: 5, callback: v => v >= 1e6 ? (v / 1e6) + ' M' : (v ? v / 1e3 + ' mil' : '0') } },
                    // Escala de tiempo real: la distancia entre cortes corresponde a los meses transcurridos.
                    x: {
                        type: 'linear', min: instante(puntos[0]), max: instante(puntos.at(-1)), offset: false, border: { display: false }, grid: { display: false },
                        afterBuildTicks: eje => { eje.ticks = puntos.map(p => ({ value: instante(p) })); },
                        ticks: { color: '#5a6b80', font: { size: 12 }, maxRotation: 0, callback: v => mes.format(v) },
                    },
                },
                layout: { padding: { top: 8, right: 16 } },
            },
        });
    });

    function ejecutarRecargaEtl() {
        if (!confirm('¿Actualizar el Data Mart con los datos operativos actuales?')) return;
        fetch('{{ route('etl.ejecutar') }}', {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }
        })
        .then(r => r.json())
        .then(d => { alert(d.exito ? 'Data Mart actualizado.' : 'No se pudo actualizar: ' + (d.mensaje || 'error desconocido')); if (d.exito) location.reload(); })
        .catch(() => alert('Error de conexión con el servidor.'));
    }
</script>
@endsection
