@extends('layouts.app')

@section('title', 'Tablero Gerencial')

@section('content')
@php
    $resumen = $datos['resumen'];
    $proyectos = collect($datos['proyectos']);
    $consulta = array_merge(request()->query(), ['revision_esperada' => $datos['contexto']['revision_datos']]);
    $avance = $resumen['avance_hitos'];
    $retraso = $resumen['proyectos_retraso'];
    $desv = $resumen['desviacion_presupuestal'];
    $planTotal = (float) $desv['presupuesto_planificado'];
    $gastoTotal = (float) $desv['gasto_acumulado'];
    $enRetraso = (int) $retraso['numerador'];
    $estados = ['En curso' => ['#1672c2', 'circle-dot'], 'Pendiente' => ['#d97706', 'circle-pause'], 'Cerrado' => ['#5a6b80', 'lock-keyhole']];
    $niveles = ['Crítico' => ['bg-rose-600', 'triangle-alert', 'text-rose-700'], 'Medio' => ['bg-amber-500', 'circle-alert', 'text-amber-700'], 'Bajo' => ['bg-energy-600', 'shield-check', 'text-energy-700']];

    $conCorte = $proyectos->filter(fn ($p) => $p['financiero']['tiene_corte'] && $p['financiero']['presupuesto_planificado'] !== null)
        ->sortByDesc(fn ($p) => $p['financiero']['presupuesto_planificado'])->values();
    $bajoPlan = $conCorte->filter(fn ($p) => $p['financiero']['gasto_acumulado'] < $p['financiero']['presupuesto_planificado'])->count();
    $atencion = $alertas->groupBy('codigo_pgd');
    $idsPorCodigo = $proyectos->pluck('id_proyecto', 'codigo_pgd');
    $porObjetivo = $proyectos->groupBy(fn ($p) => $p['objetivo']['codigo'])->sortKeys()->map(fn ($ps, $codigo) => [
        'id' => $ps->first()['objetivo']['id_objetivo'], 'codigo' => $codigo, 'descripcion' => $ps->first()['objetivo']['descripcion'],
        'proyectos' => $ps->count(), 'monto' => $ps->sum('monto'),
        'concluidos' => $ps->sum(fn ($p) => $p['hitos']['concluidos_lb']), 'vencidos' => $ps->sum(fn ($p) => $p['hitos']['vencidos_lb']),
        'pendientes' => $ps->sum(fn ($p) => $p['hitos']['total_lb'] - $p['hitos']['concluidos_lb'] - $p['hitos']['vencidos_lb']),
        'total' => $ps->sum(fn ($p) => $p['hitos']['total_lb']),
    ])->values();
    $porResponsable = $proyectos->groupBy(fn ($p) => $p['responsable']['id_responsable'])->map(fn ($ps) => [
        'id' => $ps->first()['responsable']['id_responsable'], 'nombre' => $ps->first()['responsable']['nombre'], 'proyectos' => $ps->count(),
        'activos' => $ps->where('estado', '<>', 'Cerrado')->count(), 'retraso' => $ps->filter(fn ($p) => $p['hitos']['con_retraso'] && $p['estado'] !== 'Cerrado')->count(), 'monto' => $ps->sum('monto'),
    ])->sortByDesc('monto')->values();
    $maxMonto = max(1, (float) $porResponsable->max('monto'));
    $maxNivel = max(1, max($hoy['por_nivel']));

    $graficos = [
        'avance' => is_numeric($avance['valor']) ? round((float) $avance['valor'], 2) : null,
        'estados' => collect($estados)->map(fn ($e, $n) => ['name' => $n, 'value' => $resumen['conteo_estados'][$n], 'color' => $e[0]])->values(),
        'total' => $resumen['total_proyectos'],
        'planGasto' => $conCorte->map(fn ($p) => ['codigo' => $p['codigo_pgd'], 'nombre' => $p['nombre'], 'plan' => $p['financiero']['presupuesto_planificado'], 'gasto' => $p['financiero']['gasto_acumulado'], 'desviacion' => $p['financiero']['desviacion_formateada'], 'url' => route('proyectos.show', $p['id_proyecto']).'#cortes']),
        'evolucion' => $evolucion['puntos'],
        'objetivos' => $porObjetivo,
    ];
    $pestanas = ['resumen' => ['Resumen', 'layout-dashboard', null], 'detalle' => ['Detalle por proyecto', 'table-2', $proyectos->count()]];
    $hayFiltros = $filtros['estado'] || $filtros['id_objetivo'] || $filtros['id_responsable'] || $filtros['q'];
    $calculoPropio = $origen === 'DW' || $filtros['modo'] !== 'CORTE_COMUN';
@endphp

<div class="space-y-5" x-data="fichaPestanas(@js(array_keys($pestanas)), 'tablero')" @hashchange.window="leerEnlace()">
<x-encabezado icono="layout-dashboard" titulo="Tablero Gerencial de Seguimiento PGD">
    <span class="tabular-nums">{{ $datos['contexto']['rango_fechas_texto'] }}</span>
    <span class="inline-flex items-center gap-1.5"><x-icon name="database" class="w-4 h-4 text-slate-500" />{{ $origen === 'DW' ? 'Data Mart Analítico' : 'Base Operativa en Vivo' }}</span>
    <x-badge variant="warning" size="sm">DATOS DEMOSTRATIVOS</x-badge>
    <x-slot:acciones>
        <button type="button" data-abrir="ventana-calculo" class="sig-btn-secondary h-10 px-4 text-sm"><x-icon name="sliders-horizontal" class="w-4 h-4" />Opciones de cálculo @if($calculoPropio || $estadoDw['desactualizado'])<span class="w-2 h-2 rounded-full bg-amber-500"><span class="sr-only">(con avisos)</span></span>@endif</button>
        <a href="{{ route('reportes.index', $consulta) }}" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="file-text" class="w-4 h-4" />Generar reporte</a>
    </x-slot:acciones>
</x-encabezado>

{{-- Filtros: se aplican al elegir. La modalidad y el origen se cambian en «Opciones de cálculo». --}}
<form method="GET" action="{{ route('tablero') }}" class="sig-panel p-3 sm:p-4 grid grid-cols-2 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto] gap-3 items-end" onchange="this.requestSubmit()" aria-label="Filtros del tablero">
    @if($filtros['modo'] !== 'CORTE_COMUN')<input type="hidden" name="modo" value="{{ $filtros['modo'] }}">@endif
    @if($origen === 'DW')<input type="hidden" name="origen" value="DW">@endif
    @if($filtros['q'])<input type="hidden" name="q" value="{{ $filtros['q'] }}">@endif
    <div>
        <label for="fecha_corte" class="sig-filtro"><x-icon name="calendar-days" class="w-3.5 h-3.5" />Fecha de corte</label>
        <select id="fecha_corte" name="fecha_corte" class="sig-input tabular-nums" @disabled($filtros['modo'] !== 'CORTE_COMUN')>
            @if($filtros['modo'] !== 'CORTE_COMUN')<option>Último de cada uno</option>@endif
            @if(!$fechasCorteDisponibles->contains('fecha_reporte', $fechaCorteSeleccionada))<option value="{{ $fechaCorteSeleccionada }}" selected>{{ $fechaCorteSeleccionada }}</option>@endif
            @foreach($fechasCorteDisponibles as $fc)<option value="{{ $fc->fecha_reporte }}" @selected($fechaCorteSeleccionada === $fc->fecha_reporte)>{{ $fc->fecha_reporte }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="estado" class="sig-filtro"><x-icon name="circle-dot" class="w-3.5 h-3.5" />Estado</label>
        <select id="estado" name="estado" class="sig-input">
            <option value="">Todos</option>
            @foreach(array_keys($estados) as $e)<option value="{{ $e }}" @selected($filtros['estado'] === $e)>{{ $e }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="id_objetivo" class="sig-filtro"><x-icon name="target" class="w-3.5 h-3.5" />Objetivo</label>
        <select id="id_objetivo" name="id_objetivo" class="sig-input">
            <option value="">Todos</option>
            @foreach($objetivos as $ob)<option value="{{ $ob->id_objetivo }}" @selected($filtros['id_objetivo'] == $ob->id_objetivo)>{{ $ob->codigo }}: {{ $ob->descripcion }}</option>@endforeach
        </select>
    </div>
    <div>
        <label for="id_responsable" class="sig-filtro"><x-icon name="user-round" class="w-3.5 h-3.5" />Responsable</label>
        <select id="id_responsable" name="id_responsable" class="sig-input">
            <option value="">Todos</option>
            @foreach($responsables as $r)<option value="{{ $r->id_responsable }}" @selected($filtros['id_responsable'] == $r->id_responsable)>{{ $r->nombre }}</option>@endforeach
        </select>
    </div>
    <div class="col-span-2 lg:col-span-1 flex gap-2">
        <noscript><button class="sig-btn-primary flex-1">Aplicar</button></noscript>
        @if($hayFiltros)<a href="{{ route('tablero', array_filter(['fecha_corte' => request('fecha_corte'), 'modo' => request('modo'), 'origen' => request('origen')])) }}" class="sig-btn-secondary flex-1 h-[38px] whitespace-nowrap"><x-icon name="x" class="w-4 h-4" />Quitar filtros</a>@endif
    </div>
</form>

<x-pestanas :items="$pestanas" etiqueta="Vistas del tablero" />

<div id="panel-resumen" role="tabpanel" aria-labelledby="tab-resumen" x-show="pestana === 'resumen'" class="space-y-5">
@if($proyectos->isEmpty())
    <section class="sig-panel px-5 py-14"><x-vacio icono="search" texto="Ningún proyecto cumple los filtros elegidos."><a href="{{ route('tablero') }}" class="sig-btn-secondary">Quitar filtros</a></x-vacio></section>
@else
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-4" aria-label="Indicadores principales">
        <div class="lg:col-span-4 xl:col-span-3 rounded-2xl bg-brand-900 text-white p-5 flex flex-col shadow-elevated">
            <div class="flex items-center gap-2.5"><x-icon name="flag" class="w-5 h-5 text-energy-500" /><h2 class="text-sm font-semibold">Avance de Hitos (LB)</h2></div>
            <div class="relative flex-1 min-h-[9.5rem] mt-1">
                <div data-grafico="avance" class="absolute inset-0" aria-hidden="true"></div>
                <p class="absolute inset-x-0 bottom-3 text-center text-3xl font-bold tabular-nums tracking-tight">{{ $avance['valor_formateado'] }}</p>
            </div>
            <dl class="grid grid-cols-3 gap-2 text-center border-t border-white/15 pt-3 text-xs text-brand-100">
                <div><dd class="text-lg font-bold text-white tabular-nums">{{ $avance['numerador'] }}</dd><dt>concluidos</dt></div>
                <div><dd class="text-lg font-bold text-white tabular-nums">{{ $porObjetivo->sum('vencidos') }}</dd><dt>vencidos</dt></div>
                <div><dd class="text-lg font-bold text-white tabular-nums">{{ $avance['denominador'] }}</dd><dt>en total</dt></div>
            </dl>
        </div>
        <div class="lg:col-span-8 xl:col-span-9 grid grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4">
            <x-kpi icono="clock-alert" :tono="$enRetraso ? 'rojo' : 'verde'" titulo="Proyectos con Retraso" :valor="$retraso['valor_formateado']" :nota="$enRetraso.' de '.$retraso['denominador'].' proyectos activos'" :parte="$retraso['valor']" />
            <x-kpi icono="trending-down" tono="ambar" titulo="Desviación Presupuestal" :valor="$desv['valor_formateado']" nota="Gasto frente al plan en la misma fecha"
                   ayuda="Una desviación negativa indica desfase en el devengado, no ahorro. Una positiva indica gasto superior al plan." />
            <x-kpi icono="wallet" tono="violeta" titulo="Ejecutado del plan" :valor="$planTotal > 0 ? number_format($gastoTotal / $planTotal * 100, 1).' %' : 'Sin datos'" :nota="'S/ '.number_format($gastoTotal, 2).' de S/ '.number_format($planTotal, 2)" :parte="$planTotal > 0 ? $gastoTotal / $planTotal * 100 : null" />
            <x-kpi icono="coins" tono="turquesa" titulo="Monto de la cartera" :valor="\App\Support\Presentacion::millones((float) $resumen['monto_total_cartera'])" :nota="'S/ '.number_format($resumen['monto_total_cartera'], 2).' en '.$resumen['total_proyectos'].' proyectos'" />
            <x-kpi icono="bell-ring" :tono="$hoy['altas'] ? 'rojo' : 'verde'" titulo="Alertas a hoy" :valor="$hoy['alertas']" :nota="$hoy['altas'].' de severidad alta'" :href="route('alertas.index')" />
            <x-kpi icono="shield-alert" :tono="$hoy['por_nivel']['Crítico'] ? 'rojo' : 'verde'" titulo="Riesgos críticos a hoy" :valor="$hoy['por_nivel']['Crítico']" :nota="'De '.$hoy['riesgos']->count().' riesgos abiertos'" :href="route('riesgos.index')" />
        </div>
    </section>
    <p class="flex items-start gap-2 text-xs text-slate-600 !mt-3"><x-icon name="info" class="w-4 h-4 text-slate-500" /><span>Una desviación negativa indica desfase en el devengado, no ahorro. Pulse un gráfico de estados u objetivos para filtrar todo el tablero.</span></p>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-4">
        <section class="xl:col-span-4 sig-panel p-5 min-w-0 flex flex-col" aria-labelledby="titulo-estados">
            <h2 id="titulo-estados" class="sig-titulo-grafico"><x-icon name="chart-pie" class="w-5 h-5" />Proyectos por Estado</h2>
            <div class="flex flex-1 items-center gap-4 mt-3">
                <div data-grafico="estados" class="h-48 flex-1 min-w-0" role="img" aria-label="{{ collect($estados)->keys()->map(fn ($e) => $e.': '.$resumen['conteo_estados'][$e])->implode(', ') }}"></div>
                <ul class="space-y-2.5 text-sm">
                    @foreach($estados as $e => [$color, $ico])
                        <li><a href="{{ route('tablero', array_merge(request()->query(), ['estado' => $filtros['estado'] === $e ? null : $e])) }}" class="flex items-center gap-2 text-slate-700 hover:underline"><span class="w-3 h-3 rounded" style="background: {{ $color }}" aria-hidden="true"></span>{{ $e }}<b class="ml-auto pl-3 text-slate-900 tabular-nums">{{ $resumen['conteo_estados'][$e] }}</b></a></li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="xl:col-span-8 sig-panel p-5 min-w-0" aria-labelledby="titulo-plan-gasto">
            <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                <div>
                    <h2 id="titulo-plan-gasto" class="sig-titulo-grafico"><x-icon name="chart-column" class="w-5 h-5" />Plan y gasto por proyecto</h2>
                    <p class="text-xs text-slate-600 mt-1">{{ $conCorte->isEmpty() ? 'Ningún proyecto reportó en esta fecha.' : $bajoPlan.' de '.$conCorte->count().' proyectos con corte gastan menos de lo planificado' }}</p>
                </div>
                <div class="flex items-center gap-4 text-xs text-slate-700"><span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-brand-200" aria-hidden="true"></span>Plan</span><span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded bg-brand-500" aria-hidden="true"></span>Gasto</span></div>
            </div>
            @if($conCorte->isNotEmpty())<div data-grafico="planGasto" class="mt-2" style="height: {{ max(180, $conCorte->count() * 34 + 40) }}px" role="img" aria-label="Plan y gasto de {{ $conCorte->count() }} proyectos. Las cifras están en Detalle por proyecto."></div>@endif
        </section>

        @if(count($evolucion['puntos']) > 1)
            <section class="xl:col-span-5 sig-panel p-5 min-w-0" aria-labelledby="titulo-evolucion">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 id="titulo-evolucion" class="sig-titulo-grafico"><x-icon name="chart-line" class="w-5 h-5" />Plan y gasto acumulados</h2>
                    <div class="flex items-center gap-4 text-xs text-slate-700"><span class="inline-flex items-center gap-1.5"><span class="w-5 border-t-2 border-dashed border-slate-500" aria-hidden="true"></span>Plan</span><span class="inline-flex items-center gap-1.5"><span class="w-5 border-t-[3px] border-brand-500" aria-hidden="true"></span>Gasto</span></div>
                </div>
                <p class="text-xs text-slate-600 mt-1">{{ $evolucion['proyectos'] === 1 ? 'El mismo proyecto' : 'Los mismos '.$evolucion['proyectos'].' proyectos' }} en {{ count($evolucion['puntos']) }} cortes, en soles</p>
                <div data-grafico="evolucion" class="h-60 mt-2" aria-hidden="true"></div>
                <table class="sr-only">
                    <caption>Plan y gasto acumulados por corte, en soles</caption>
                    <tr><th>Corte</th><th>Plan</th><th>Gasto</th></tr>
                    @foreach($evolucion['puntos'] as $punto)<tr><td>{{ $punto['fecha'] }}</td><td>{{ number_format($punto['plan'], 2) }}</td><td>{{ number_format($punto['gasto'], 2) }}</td></tr>@endforeach
                </table>
            </section>
        @endif

        <section class="{{ count($evolucion['puntos']) > 1 ? 'xl:col-span-7' : 'xl:col-span-12' }} sig-panel p-5 min-w-0" aria-labelledby="titulo-inversion">
            <h2 id="titulo-inversion" class="sig-titulo-grafico"><x-icon name="coins" class="w-5 h-5" />Inversión por objetivo</h2>
            <p class="text-xs text-slate-600 mt-1">El tamaño es el monto de sus proyectos. Pulse un objetivo para filtrar.</p>
            <div data-grafico="inversion" class="h-60 mt-3 rounded-lg overflow-hidden" role="img" aria-label="{{ $porObjetivo->map(fn ($o) => $o['codigo'].': S/ '.number_format($o['monto'], 2))->implode('; ') }}"></div>
        </section>

        <div class="xl:col-span-7 space-y-4 min-w-0">
        <section class="sig-panel p-5 min-w-0" aria-labelledby="titulo-objetivos">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <h2 id="titulo-objetivos" class="sig-titulo-grafico"><x-icon name="target" class="w-5 h-5" />Hitos por objetivo</h2>
                <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-700">
                    @foreach(['Concluidos' => 'bg-cyan-600', 'Vencidos' => 'bg-rose-600', 'Por vencer' => 'bg-slate-300'] as $t => $c)<span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded {{ $c }}" aria-hidden="true"></span>{{ $t }}</span>@endforeach
                </div>
            </div>
            <ul class="mt-4 space-y-3">
                @foreach($porObjetivo->where('total', '>', 0) as $o)
                    @php [$icoO, $tonoO] = \App\Support\Presentacion::objetivo($o['codigo']); @endphp
                    <li class="grid grid-cols-[auto_1fr_auto] items-center gap-x-3 text-sm">
                        <x-icon-tile :icon="$icoO" :tono="$tonoO" size="sm" />
                        <div class="min-w-0">
                            <p class="truncate text-slate-700"><b translate="no" class="text-slate-900">{{ $o['codigo'] }}</b> {{ $o['descripcion'] }}</p>
                            <div class="flex gap-0.5 h-3 mt-1.5" aria-hidden="true">
                                @foreach(['concluidos' => 'bg-cyan-600', 'vencidos' => 'bg-rose-600', 'pendientes' => 'bg-slate-300'] as $k => $c)@if($o[$k] > 0)<span class="{{ $c }} rounded-sm" style="width: {{ $o[$k] / $o['total'] * 100 }}%" data-rotulo="{{ $o[$k] }} {{ ['concluidos' => 'concluidos', 'vencidos' => 'vencidos', 'pendientes' => 'por vencer'][$k] }}"></span>@endif @endforeach
                            </div>
                        </div>
                        <span class="font-semibold text-slate-800 tabular-nums whitespace-nowrap">{{ $o['concluidos'] }} de {{ $o['total'] }}<span class="sr-only">, {{ $o['vencidos'] }} vencidos</span></span>
                    </li>
                @endforeach
            </ul>
        </section>

        @if($atencion->isNotEmpty())
            <section class="sig-panel p-5 min-w-0" aria-labelledby="titulo-atencion">
                <h2 id="titulo-atencion" class="sig-titulo-grafico"><x-icon name="triangle-alert" class="w-5 h-5" />Requieren atención</h2>
                <p class="text-xs text-slate-600 mt-1">{{ $atencion->count() }} {{ $atencion->count() === 1 ? 'proyecto' : 'proyectos' }} con {{ $alertas->count() }} {{ $alertas->count() === 1 ? 'aviso' : 'avisos' }} en la fecha evaluada</p>
                <ul class="divide-y divide-slate-100 mt-1">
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
        <div class="xl:col-span-5 space-y-4 min-w-0">
        <section class="sig-panel p-5 min-w-0" aria-labelledby="titulo-riesgos">
            <div class="flex items-start justify-between gap-2"><h2 id="titulo-riesgos" class="sig-titulo-grafico"><x-icon name="shield-alert" class="w-5 h-5" />Riesgos abiertos a hoy</h2><a href="{{ route('riesgos.index') }}" class="text-xs font-semibold text-brand-700 hover:underline whitespace-nowrap mt-1">Ver matriz</a></div>
            <ul class="mt-4 space-y-2.5">
                @foreach($niveles as $n => [$barra, $ico, $tinta])
                    <li class="grid grid-cols-[5.5rem_1fr_1.5rem] items-center gap-3 text-sm"><span class="inline-flex items-center gap-1.5 font-medium text-slate-700"><x-icon :name="$ico" class="w-4 h-4 {{ $tinta }}" />{{ $n }}</span><span class="h-4" aria-hidden="true">@if($hoy['por_nivel'][$n])<span class="block h-full rounded-r {{ $barra }} sig-medidor" style="width: {{ $hoy['por_nivel'][$n] / $maxNivel * 100 }}%"></span>@endif</span><b class="text-right tabular-nums text-slate-900">{{ $hoy['por_nivel'][$n] }}</b></li>
                @endforeach
            </ul>
            @if($hoy['riesgos']->isNotEmpty())
                <h3 class="text-xs font-semibold text-slate-700 mt-5 mb-1">Los de mayor exposición</h3>
                <ul class="divide-y divide-slate-100">
                    @foreach($hoy['riesgos']->take(3) as $g)<li><a href="{{ route('proyectos.show', $g->id_proyecto) }}#riesgos" class="flex items-center gap-3 py-2 text-sm text-slate-700 hover:text-brand-700"><span class="sig-codigo">{{ $g->codigo_pgd }}</span><span class="min-w-0 flex-1 truncate">{{ $g->descripcion }}</span><b class="tabular-nums {{ $niveles[$g->nivel][2] }}">{{ $g->exposicion }}</b></a></li>@endforeach
                </ul>
            @endif
        </section>

        <section class="sig-panel p-5 min-w-0" aria-labelledby="titulo-responsables">
            <h2 id="titulo-responsables" class="sig-titulo-grafico"><x-icon name="users" class="w-5 h-5" />Cartera por responsable</h2>
            <ul class="mt-4 space-y-3.5">
                @foreach($porResponsable as $r)
                    <li class="grid grid-cols-[auto_1fr] items-center gap-x-3">
                        <span class="grid place-items-center w-9 h-9 rounded-full bg-brand-100 text-xs font-bold text-brand-800" aria-hidden="true">{{ \App\Support\Navegacion::iniciales($r['nombre']) }}</span>
                        <div class="min-w-0">
                            <p class="flex justify-between gap-3 text-sm"><span class="truncate font-medium text-slate-900">{{ $r['nombre'] }}</span><span class="tabular-nums text-slate-700 whitespace-nowrap">{{ \App\Support\Presentacion::millones((float) $r['monto']) }}</span></p>
                            <div class="h-2 mt-1 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-brand-500 sig-medidor" style="width: {{ $r['monto'] / $maxMonto * 100 }}%"></div></div>
                            <p class="text-xs text-slate-600 mt-1">{{ $r['proyectos'] }} {{ $r['proyectos'] === 1 ? 'proyecto' : 'proyectos' }}, {{ $r['activos'] }} {{ $r['activos'] === 1 ? 'activo' : 'activos' }}@if($r['retraso']), <span class="font-semibold text-rose-700">{{ $r['retraso'] }} con retraso</span>@endif</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        </div>
    </div>
@endif
</div>

<section id="panel-detalle" role="tabpanel" aria-labelledby="tab-detalle" x-show="pestana === 'detalle'" x-cloak class="sig-panel overflow-hidden">
    <h2 class="px-5 py-4 border-b border-slate-200 text-base font-bold text-slate-900">Detalle de Proyectos en el Corte Evaluado</h2>
    <div class="overflow-x-auto">
        <table class="sig-tabla">
            <thead><tr><th>Proyecto</th><th>Responsable</th><th>Estado</th><th>Hitos LB</th><th class="text-right">Plan (S/)</th><th class="text-right">Gasto (S/)</th><th class="text-right">Desviación</th></tr></thead>
            <tbody>
                @forelse($datos['proyectos'] as $p)
                    @php
                        $pctHitos = ($p['hitos']['evaluable'] && $p['hitos']['total_lb'] > 0)
                            ? round(($p['hitos']['concluidos_lb'] / $p['hitos']['total_lb']) * 100)
                            : null;
                    @endphp
                    <tr>
                        <td class="sig-celda-principal">
                            <a href="{{ route('proyectos.show', $p['id_proyecto']) }}"
                               class="group inline-flex items-baseline gap-2 font-semibold text-slate-900 hover:text-brand-700">
                                <span translate="no" class="sig-codigo">{{ $p['codigo_pgd'] }}</span>
                                <span class="group-hover:underline">{{ $p['nombre'] }}</span>
                            </a>
                            <span class="block text-2xs text-slate-500 mt-0.5">{{ $p['objetivo']['codigo'] ?? '' }}</span>
                        </td>
                        <td data-etiqueta="Responsable" class="text-slate-700">{{ $p['responsable']['nombre'] }}</td>
                        <td data-etiqueta="Estado" class="whitespace-nowrap">
                            <x-estado-proyecto :estado="$p['estado']" :retraso="$p['hitos']['con_retraso']" />
                        </td>
                        <td data-etiqueta="Hitos LB" class="whitespace-nowrap tabular-nums">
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
                        <td data-etiqueta="Plan (S/)" class="text-right tabular-nums whitespace-nowrap text-slate-600">
                            {{ $p['financiero']['tiene_corte'] && $p['financiero']['presupuesto_planificado'] !== null ? number_format($p['financiero']['presupuesto_planificado'], 2) : 'Sin corte' }}
                        </td>
                        <td data-etiqueta="Gasto (S/)" class="text-right tabular-nums whitespace-nowrap font-medium text-slate-900">
                            {{ $p['financiero']['tiene_corte'] && $p['financiero']['gasto_acumulado'] !== null ? number_format($p['financiero']['gasto_acumulado'], 2) : 'Sin corte' }}
                        </td>
                        <td data-etiqueta="Desviación" class="text-right tabular-nums whitespace-nowrap font-semibold {{ ($p['financiero']['desviacion_pct'] ?? 0) > 0 ? 'text-amber-700' : 'text-slate-700' }}">
                            {{ $p['financiero']['tiene_corte'] ? $p['financiero']['desviacion_formateada'] : 'Sin corte' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="!py-12 text-center text-slate-600">
                            No se encontraron proyectos para los filtros seleccionados.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>

<x-ventana id="ventana-calculo" titulo="Opciones de cálculo" icono="sliders-horizontal" descripcion="No filtran proyectos: definen cómo se calculan los indicadores.">
    <form method="GET" action="{{ route('tablero') }}" data-normal class="space-y-5">
        @foreach(array_filter(['fecha_corte' => $filtros['fecha_corte'], 'estado' => $filtros['estado'], 'id_objetivo' => $filtros['id_objetivo'], 'id_responsable' => $filtros['id_responsable'], 'q' => $filtros['q']]) as $k => $val)<input type="hidden" name="{{ $k }}" value="{{ $val }}">@endforeach
        <fieldset>
            <legend class="text-sm font-semibold text-slate-900 mb-2">¿Qué corte se usa?</legend>
            <div class="grid sm:grid-cols-2 gap-2.5">
                @foreach(['CORTE_COMUN' => ['Fecha común', 'Todos los proyectos en la misma fecha. Es la forma recomendada para comparar.', 'calendar-days'], 'ULTIMO_REPORTE_POR_PROYECTO' => ['Último reporte', 'El dato más reciente de cada proyecto, aunque las fechas sean distintas.', 'calendar-clock']] as $k => [$t, $d, $i])
                    <label class="sig-opcion"><input type="radio" name="modo" value="{{ $k }}" class="sr-only" @checked($filtros['modo'] === $k)><x-icon :name="$i" class="w-5 h-5 text-brand-600" /><span class="min-w-0"><b class="block text-sm text-slate-900">{{ $t }}</b><span class="block text-xs text-slate-600 mt-0.5">{{ $d }}</span></span></label>
                @endforeach
            </div>
        </fieldset>
        <fieldset>
            <legend class="text-sm font-semibold text-slate-900 mb-2">¿De dónde salen los datos?</legend>
            <div class="grid sm:grid-cols-2 gap-2.5">
                @foreach(['OPERATIVO' => ['Base operativa', 'Los datos registrados en este momento.', 'activity'], 'DW' => ['Data Mart', 'La copia para análisis, según su última carga (v'.$estadoDw['revision_dw'].').', 'database']] as $k => [$t, $d, $i])
                    <label class="sig-opcion"><input type="radio" name="origen" value="{{ $k }}" class="sr-only" @checked($origen === $k)><x-icon :name="$i" class="w-5 h-5 text-brand-600" /><span class="min-w-0"><b class="block text-sm text-slate-900">{{ $t }}</b><span class="block text-xs text-slate-600 mt-0.5">{{ $d }}</span></span></label>
                @endforeach
            </div>
        </fieldset>
        @if($estadoDw['desactualizado'])
            <div class="flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900">
                <x-icon name="rotate-cw" class="w-5 h-5" /><p class="flex-1 min-w-[12rem]">El Data Mart tiene datos anteriores a los registrados hoy (v{{ $datos['contexto']['revision_datos'] }}).</p>
                @if(Auth::user()->esAdmin())<button type="button" data-actualizar-datamart="{{ route('etl.ejecutar') }}" class="sig-btn-secondary">Actualizar</button>@endif
            </div>
        @endif
        <x-pie-ventana boton="Aplicar" />
    </form>
</x-ventana>
</div>
<script type="application/json" id="tablero-datos">@json($graficos, JSON_HEX_TAG | JSON_HEX_AMP)</script>
@endsection
