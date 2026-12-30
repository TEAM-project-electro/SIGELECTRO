@extends('layouts.app')

@section('title', $proyecto->codigo_pgd . ' ' . $proyecto->nombre)

@section('content')
@php
    $avancePct = $indicador?->avance_hitos_pct !== null ? min(100, max(0, (float) $indicador->avance_hitos_pct)) : 0;
    $desviacion = $indicador?->desviacion_presupuesto_pct;
    $gastoCorte = (float) ($indicador?->gasto_acumulado ?? 0);
    $planCorte = (float) ($indicador?->presupuesto_planificado ?? 0);
    $hoy = now()->toDateString();
    $hitosLbHoy = $proyecto->hitos->where('en_linea_base', true);
    $concluidosHoy = $hitosLbHoy->filter(fn ($h) => $h->fecha_cierre && $h->fecha_cierre->toDateString() <= $hoy)->count();
    $vencidosHoy = $hitosLbHoy->filter(fn ($h) => !$h->fecha_cierre && $h->fecha_prevista->toDateString() < $hoy)->count();
    $iconoObjetivo = ['OGD 01' => 'graduation-cap', 'OGD 02' => 'workflow', 'OGD 03' => 'radio-tower', 'OGD 04' => 'shield-check', 'OGD 05' => 'database', 'OGD 06' => 'monitor-smartphone'][$proyecto->objetivo?->codigo] ?? 'folder-kanban';
    $conGestion = $gestion['disponible'] ?? false;
    $pestanas = array_filter([
        'hitos' => ['Cronograma', 'calendar-range', $proyecto->hitos->count()],
        'cortes' => ['Presupuesto', 'wallet', null],
        'avance' => $conGestion ? ['Valor ganado', 'gauge', null] : null,
        'riesgos' => $conGestion ? ['Riesgos', 'shield-alert', $gestion['riesgos']->where('estado', '<>', 'Cerrado')->count()] : null,
        'compras' => ['Compras', 'shopping-cart', $proyecto->compras->count()],
        'beneficios' => $conGestion ? ['Beneficios', 'trophy', $gestion['beneficios']->count()] : null,
        'documentos' => $conGestion ? ['Documentos', 'paperclip', $gestion['documentos']->count()] : null,
        'historial' => $conGestion ? ['Historial', 'history', null] : null,
    ]);
@endphp

<div class="space-y-6" x-data="{ modalReabrir: false, ...fichaPestanas(@js(array_keys($pestanas)), {{ $proyecto->id_proyecto }}) }"
     @keydown.escape.window="modalReabrir = false" @hashchange.window="leerEnlace()">

    {{-- Encabezado del proyecto --}}
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="flex items-start gap-4 min-w-0">
            <x-icon-tile :icon="$iconoObjetivo" tono="solido" size="lg" />
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span translate="no" class="sig-codigo">PGD {{ $proyecto->codigo_pgd }}</span>
                    <x-estado-proyecto :estado="$proyecto->estado" :retraso="$vencidosHoy > 0" />
                    <span class="text-slate-600 tabular-nums">{{ $proyecto->anio_inicio }} a {{ $proyecto->anio_fin }}</span>
                </div>
                <h1 class="sig-titulo mt-1.5">{{ $proyecto->nombre }}</h1>
                <p class="text-sm text-slate-600 mt-1 max-w-3xl"><span translate="no" class="font-semibold text-slate-800">{{ $proyecto->objetivo->codigo ?? '' }}</span> {{ $proyecto->objetivo->descripcion ?? '' }}</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <a href="{{ route('proyectos.index') }}" class="sig-btn-secondary lg:hidden"><x-icon name="arrow-left" class="w-4 h-4" />Proyectos</a>
            @can('update', $proyecto)
                <a href="{{ route('proyectos.edit', $proyecto) }}" class="sig-btn-secondary"><x-icon name="pencil" class="w-4 h-4" />Editar proyecto</a>
            @endcan
            @if($proyecto->estado !== 'Cerrado')
                @can('cerrar', $proyecto)
                    <form method="POST" action="{{ route('proyectos.cerrar', $proyecto) }}" class="inline"
                          onsubmit="return confirm('¿Cerrar formalmente el proyecto? Todos los hitos de línea base deben estar concluidos.');">
                        @csrf
                        <button type="submit" class="sig-btn-primary"><x-icon name="circle-check" class="w-4 h-4" />Cerrar proyecto</button>
                    </form>
                @endcan
            @else
                @can('reabrir', $proyecto)
                    <button type="button" @click="modalReabrir = true" class="sig-btn-secondary"><x-icon name="rotate-ccw" class="w-4 h-4" />Reabrir proyecto</button>
                @endcan
            @endif
        </div>
    </div>

    {{-- Indicadores del proyecto --}}
    <section aria-label="Indicadores del proyecto">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <x-stat-card titulo="Avance de Hitos (LB)" icono="flag" tono="azul" :valor="$indicador?->avance_hitos_pct !== null ? $indicador->avance_hitos_pct.' %' : 'Sin hitos'">
                <div class="h-2 rounded-full bg-slate-200/80 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-brand-500" style="width: {{ $avancePct }}%"></div></div>
                <p>{{ $indicador?->hitos_lb_concluidos ?? 0 }} de {{ $indicador?->hitos_lb_total ?? 0 }} concluidos, {{ $indicador?->hitos_lb_vencidos ?? 0 }} {{ ($indicador?->hitos_lb_vencidos ?? 0) == 1 ? 'vencido' : 'vencidos' }}</p>
            </x-stat-card>
            <x-stat-card titulo="Gasto acumulado" icono="wallet" tono="ambar" :valor="'S/ '.number_format($gastoCorte, 2)">
                <div class="h-2 rounded-full bg-slate-200/80 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-amber-600" style="width: {{ $planCorte > 0 ? min(100, $gastoCorte / $planCorte * 100) : 0 }}%"></div></div>
                <p>de S/ {{ number_format($planCorte, 2) }} planificados</p>
            </x-stat-card>
            <x-stat-card titulo="Desviación Presupuestal" :icono="($desviacion ?? 0) > 0 ? 'trending-up' : 'trending-down'" tono="violeta" :valor="$desviacion !== null ? ($desviacion > 0 ? '+' : '').$desviacion.' %' : 'Sin datos'">
                <p>{{ $desviacion === null ? 'Sin un plan evaluable' : 'S/ '.number_format(abs($gastoCorte - $planCorte), 2).($gastoCorte > $planCorte ? ' por encima del plan' : ' por debajo del plan') }}</p>
            </x-stat-card>
            <x-stat-card titulo="Responsable" icono="user-round" tono="turquesa" :valor="$proyecto->responsable->nombre ?? 'Sin asignar'">
                <p>{{ $proyecto->responsable->area ?? '' }}</p>
                <p>Monto adjudicado: S/ {{ number_format($proyecto->monto, 2) }}</p>
            </x-stat-card>
        </div>
        <p class="flex items-start gap-2 text-xs text-slate-600 mt-3 tabular-nums">
            <x-icon name="info" class="w-4 h-4 mt-px text-slate-500" />
            <span>{{ $indicador?->ultimo_reporte ? 'Indicadores al corte del '.$indicador->ultimo_reporte : 'Indicadores sin corte presupuestal' }}. Situación a hoy: {{ $concluidosHoy }} de {{ $hitosLbHoy->count() }} hitos de línea base concluidos, {{ $vencidosHoy }} {{ $vencidosHoy === 1 ? 'vencido' : 'vencidos' }}. Fuente: {{ $proyecto->fuente ?? 'PGD Electrocentro' }}. Actualizado: {{ $proyecto->fecha_actualizacion?->format('Y-m-d H:i') }}.</span>
        </p>
    </section>

    {{-- Secciones de la ficha --}}
    <div id="gestion" class="sig-panel px-2 sm:px-4 scroll-mt-20">
        <h2 class="sr-only">Gestión gerencial del proyecto</h2>
        <div class="flex overflow-x-auto" role="tablist" aria-label="Secciones de la ficha" @keydown.arrow-right.prevent="mover(1)" @keydown.arrow-left.prevent="mover(-1)">
            @foreach($pestanas as $clave => [$texto, $icono, $n])
                <button type="button" role="tab" id="tab-{{ $clave }}" aria-controls="panel-{{ $clave }}" @click="elegir('{{ $clave }}')"
                        :aria-selected="(pestana === '{{ $clave }}').toString()" :tabindex="pestana === '{{ $clave }}' ? 0 : -1"
                        :class="pestana === '{{ $clave }}' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-600 hover:text-slate-900'"
                        class="flex items-center gap-1.5 h-14 px-2.5 text-sm font-semibold whitespace-nowrap border-b-[3px] transition-colors focus-visible:-outline-offset-2">
                    <x-icon :name="$icono" class="w-[18px] h-[18px]" />{{ $texto }}
                    @if($n)<span class="rounded-md bg-slate-100 px-1.5 text-xs text-slate-700 tabular-nums">{{ $n }}</span>@endif
                </button>
            @endforeach
        </div>
    </div>

    <div id="panel-hitos" role="tabpanel" aria-labelledby="tab-hitos" x-show="pestana === 'hitos'" class="space-y-6">
    @if($proyecto->hitos->isNotEmpty())
        <section class="sig-panel p-5" aria-labelledby="titulo-cronograma">
            <h2 id="titulo-cronograma" class="text-base font-bold text-slate-900">{{ $concluidosHoy }} de {{ $hitosLbHoy->count() }} hitos cumplidos{{ $vencidosHoy > 0 ? ' y '.$vencidosHoy.($vencidosHoy === 1 ? ' sigue vencido' : ' siguen vencidos') : '' }}</h2>
            <p class="text-xs text-slate-600 mt-0.5 mb-4">Rombo: fecha prevista. Círculo: fecha de cierre. La línea muestra la diferencia entre ambas.</p>
            @include('proyectos.partials.cronograma', ['hitos' => $proyecto->hitos, 'corte' => $indicador?->ultimo_reporte])
        </section>
    @endif

    {{-- Hitos del proyecto --}}
    <section class="sig-panel overflow-hidden scroll-mt-6">
        <div class="px-5 py-3.5 border-b border-slate-200/80 flex items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900">Hitos del Proyecto ({{ $proyecto->hitos->count() }}) <span class="font-normal text-xs text-slate-500">· estado a hoy</span></h2>
            @if($proyecto->estado !== 'Cerrado')
                @can('create', [App\Models\Hito::class, $proyecto])
                    <a href="{{ route('proyectos.hitos.create', $proyecto) }}" class="sig-btn-primary py-1.5">Registrar hito</a>
                @endcan
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/90 text-slate-600 text-left text-xs border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Descripción</th>
                        <th class="px-4 py-3 font-semibold text-center">Línea base</th>
                        <th class="px-4 py-3 font-semibold text-center">Fecha prevista</th>
                        <th class="px-4 py-3 font-semibold text-center">Fecha cierre</th>
                        <th class="px-4 py-3 font-semibold">Evidencia</th>
                        <th class="px-4 py-3 font-semibold">Estado</th>
                        <th class="px-5 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($proyecto->hitos as $hito)
                        <tr class="hover:bg-brand-50/35 transition-colors duration-150">
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $hito->descripcion }}</td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex px-2 py-0.5 rounded text-2xs font-medium {{ $hito->en_linea_base ? 'bg-brand-50 text-brand-800 border border-brand-200/70' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $hito->en_linea_base ? 'Sí' : 'No' }}
                                </span>
                            </td>
                            @php
                                $lb = $resumenLb->get($hito->id_hito);
                                $fechaPrevista = $hito->fecha_prevista?->format('Y-m-d');
                            @endphp
                            <td class="px-4 py-3 text-center tabular-nums text-xs whitespace-nowrap text-slate-700">
                                {{ $fechaPrevista }}
                                @if($lb && $lb['reprogramaciones'] > 0)
                                    <span class="block mt-1 font-sans">
                                        <x-badge size="sm" variant="warning">Reprogramado {{ $lb['reprogramaciones'] }} {{ $lb['reprogramaciones'] === 1 ? 'vez' : 'veces' }}</x-badge>
                                    </span>
                                    @if($lb['fecha_original'] && $lb['fecha_original'] !== $fechaPrevista)
                                        <span class="block mt-0.5 font-sans text-2xs text-slate-500">Original: <span class="tabular-nums">{{ $lb['fecha_original'] }}</span></span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-center tabular-nums text-xs text-slate-700 whitespace-nowrap">{{ $hito->fecha_cierre?->format('Y-m-d') ?? '—' }}</td>
                            <td class="px-4 py-3 text-xs text-slate-600 max-w-xs break-words">{{ $hito->evidencia ?: '—' }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @if($hito->fecha_cierre)
                                    <x-badge size="sm" variant="success">Concluido</x-badge>
                                @elseif($hito->fecha_prevista < now()->toDateString())
                                    <x-badge size="sm" variant="danger">Vencido</x-badge>
                                @else
                                    <x-badge size="sm" variant="neutral">Pendiente</x-badge>
                                @endif
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-3 text-xs">
                                @if($proyecto->estado !== 'Cerrado')
                                    @can('update', $hito)
                                        <a href="{{ route('hitos.edit', $hito) }}" class="font-semibold text-brand-700 hover:underline">Editar</a>
                                    @endcan
                                    @can('delete', $hito)
                                        <form method="POST" action="{{ route('hitos.destroy', $hito) }}" class="inline" onsubmit="return confirm('¿Eliminar este hito?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-rose-700 hover:underline">Eliminar</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">No hay hitos registrados para este proyecto.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($versionesLb->isNotEmpty())
            @php
                $cambiosLb = $versionesLb->where('accion', '!=', 'ALTA');
                $etiquetasLb = [
                    'ALTA' => ['Alta', 'neutral'],
                    'INCORPORACION' => ['Incorporación', 'info'],
                    'REPROGRAMACION' => ['Reprogramación', 'warning'],
                    'RETIRO' => ['Retiro', 'danger'],
                    'ELIMINACION' => ['Eliminación', 'danger'],
                ];
            @endphp
            <details class="group border-t border-slate-200/80" @if($cambiosLb->isNotEmpty()) open @endif>
                <summary class="cursor-pointer list-none px-5 py-3 flex items-center justify-between gap-3 text-xs hover:bg-slate-50/80">
                    <span class="font-semibold text-slate-800">
                        Historial de la línea base
                        <span class="font-normal text-slate-500">· {{ $cambiosLb->count() === 0 ? 'sin cambios desde su alta' : $cambiosLb->count().' '.($cambiosLb->count() === 1 ? 'cambio' : 'cambios').' desde su alta' }}</span>
                    </span>
                    <svg class="w-4 h-4 text-slate-500 group-open:rotate-180 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </summary>
                <div class="overflow-x-auto border-t border-slate-100">
                    <table class="w-full text-xs">
                        <thead class="bg-slate-50/90 text-slate-600 text-left">
                            <tr>
                                <th class="px-5 py-2.5 font-semibold">Fecha y hora</th>
                                <th class="px-4 py-2.5 font-semibold">Hito</th>
                                <th class="px-4 py-2.5 font-semibold">Acción</th>
                                <th class="px-4 py-2.5 font-semibold text-center">Fecha prevista</th>
                                <th class="px-4 py-2.5 font-semibold">Motivo</th>
                                <th class="px-5 py-2.5 font-semibold">Registrado por</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($versionesLb->sortByDesc('id_version') as $v)
                                @php [$textoLb, $varianteLb] = $etiquetasLb[$v->accion] ?? [$v->accion, 'neutral']; @endphp
                                <tr>
                                    <td class="px-5 py-2.5 tabular-nums text-slate-600 whitespace-nowrap">{{ $v->fecha_hora }}</td>
                                    <td class="px-4 py-2.5 text-slate-800">{{ $v->hito ?? 'Hito #'.$v->id_hito.' (eliminado)' }}</td>
                                    <td class="px-4 py-2.5 whitespace-nowrap"><x-badge size="sm" :variant="$varianteLb">{{ $textoLb }}</x-badge></td>
                                    <td class="px-4 py-2.5 text-center tabular-nums text-slate-700 whitespace-nowrap">
                                        @if($v->fecha_prevista_anterior && $v->fecha_prevista && $v->fecha_prevista_anterior !== $v->fecha_prevista)
                                            {{ $v->fecha_prevista_anterior }} → {{ $v->fecha_prevista }}
                                        @else
                                            {{ $v->fecha_prevista ?? $v->fecha_prevista_anterior }}
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-slate-600 max-w-xs break-words">{{ $v->motivo ?: '—' }}</td>
                                    <td class="px-5 py-2.5 text-slate-600 whitespace-nowrap">{{ $v->responsable }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    </section>

    </div>

    <div id="panel-cortes" role="tabpanel" aria-labelledby="tab-cortes" x-show="pestana === 'cortes'" x-cloak class="space-y-6">
    {{-- Cortes presupuestales --}}
    <section class="sig-panel overflow-hidden scroll-mt-6">
        <div class="px-5 py-3.5 border-b border-slate-200/80 flex items-center justify-between gap-2">
            <h2 class="text-base font-bold text-slate-900">Historial de Cortes Presupuestales ({{ $proyecto->avances->count() }})</h2>
            @if($proyecto->estado !== 'Cerrado')
                @can('create', [App\Models\AvancePresupuestal::class, $proyecto])
                    <a href="{{ route('proyectos.avances.create', $proyecto) }}" class="sig-btn-primary py-1.5">Registrar corte</a>
                @endcan
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/90 text-slate-600 text-left text-xs border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Fecha</th>
                        <th class="px-4 py-3 font-semibold text-right">Planificado (S/)</th>
                        <th class="px-4 py-3 font-semibold text-right">Gasto acumulado (S/)</th>
                        <th class="px-4 py-3 font-semibold text-right">Diferencia (S/)</th>
                        <th class="px-4 py-3 font-semibold text-right">Desviación</th>
                        <th class="px-5 py-3"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($proyecto->avances as $av)
                        @php
                            $dif = $av->gasto_acumulado - $av->presupuesto_planificado;
                            $pct = $av->presupuesto_planificado > 0 ? ($dif * 100 / $av->presupuesto_planificado) : 0;
                        @endphp
                        <tr class="hover:bg-brand-50/35 transition-colors duration-150">
                            <td class="px-5 py-3 tabular-nums text-xs whitespace-nowrap font-semibold text-slate-900">{{ $av->fecha_reporte?->format('Y-m-d') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-600">{{ number_format($av->presupuesto_planificado, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-slate-900">{{ number_format($av->gasto_acumulado, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums {{ $dif > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ ($dif > 0 ? '+' : '') . number_format($dif, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold {{ $pct > 0 ? 'text-amber-700' : 'text-slate-700' }}">{{ ($pct > 0 ? '+' : '') . number_format($pct, 1) }}%</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap space-x-3 text-xs">
                                @if($proyecto->estado !== 'Cerrado')
                                    @can('update', $av)
                                        <a href="{{ route('avances.edit', $av) }}" class="font-semibold text-brand-700 hover:underline">Editar</a>
                                    @endcan
                                    @can('delete', $av)
                                        <form method="POST" action="{{ route('avances.destroy', $av) }}" class="inline" onsubmit="return confirm('¿Eliminar este corte presupuestal?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="font-medium text-rose-700 hover:underline">Eliminar</button>
                                        </form>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No se registran cortes presupuestales para este proyecto.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($conGestion)
        @include('proyectos.partials.gestion-presupuesto')
    @endif
    </div>

    <div id="panel-compras" role="tabpanel" aria-labelledby="tab-compras" x-show="pestana === 'compras'" x-cloak>
    {{-- Compras y recepciones (Odoo ERP/SCM) --}}
    <section class="sig-panel overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Compras y recepciones</h2>
                <p class="text-xs text-slate-500 mt-0.5">Abastecimiento vinculado desde Odoo (no altera los indicadores presupuestales del SIG).{{ $proyecto->compras->contains(fn ($c) => str_starts_with((string) $c->archivo_origen, 'DEMO_')) ? ' Incluye una compra de ejemplo de la base de prueba de Odoo.' : '' }}</p>
            </div>
            @can('import', \App\Models\AbastecimientoCompra::class)
                <a href="{{ route('abastecimiento.importar', ['proyecto' => $proyecto->id_proyecto]) }}" class="sig-btn-primary py-1.5">
                    + Importar CSV Odoo
                </a>
            @endcan
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50/90 text-slate-600 text-left text-xs border-b border-slate-200/80">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Orden</th>
                        <th class="px-4 py-3 font-semibold">Producto</th>
                        <th class="px-4 py-3 font-semibold">Proveedor</th>
                        <th class="px-4 py-3 font-semibold text-right">Comprada</th>
                        <th class="px-4 py-3 font-semibold text-right">Recibida</th>
                        <th class="px-4 py-3 font-semibold text-right">Pendiente</th>
                        <th class="px-4 py-3 font-semibold text-right">Total (S/)</th>
                        <th class="px-4 py-3 font-semibold">ID externo</th>
                        <th class="px-5 py-3 font-semibold">Control de carga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($proyecto->compras as $compra)
                        <tr class="hover:bg-brand-50/35 transition-colors duration-150">
                            <td class="px-5 py-3 tabular-nums text-xs font-bold text-brand-900 whitespace-nowrap">{{ $compra->orden_compra }}</td>
                            <td class="px-4 py-3 text-slate-900 min-w-[13rem]">
                                <span class="font-semibold block">{{ $compra->producto }}</span>
                                @if($compra->descripcion)
                                    <span class="text-xs text-slate-500">{{ $compra->descripcion }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $compra->proveedor }}</td>
                            <td class="px-4 py-3 text-right tabular-nums text-slate-800">{{ number_format((float)$compra->cantidad_comprada, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums font-semibold text-energy-700">{{ number_format((float)$compra->cantidad_recibida, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">
                                <span class="inline-flex px-2 py-0.5 rounded text-xs font-bold {{ (float)$compra->saldo_pendiente > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-energy-50 text-energy-700 border border-energy-100' }}">
                                    {{ number_format((float)$compra->saldo_pendiente, 2) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right tabular-nums font-medium text-slate-900">
                                {{ $compra->importe_total !== null ? number_format((float)$compra->importe_total, 2) : '—' }}
                            </td>
                            <td translate="no" class="px-4 py-3 tabular-nums text-2xs text-slate-500 max-w-[9rem] truncate" title="{{ $compra->id_externo_linea }}">{{ $compra->id_externo_linea }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600 whitespace-nowrap">
                                <span class="font-medium text-slate-800 block">{{ $compra->responsableCarga?->usuario ?? 'ID ' . $compra->id_responsable_carga }}</span>
                                <span class="tabular-nums text-2xs text-slate-500">{{ $compra->fecha_carga?->format('Y-m-d H:i') }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="px-5 py-10 text-center text-sm text-slate-500">No se registran compras o recepciones importadas para este proyecto.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    </div>

    @if($conGestion)
        @include('proyectos.partials.gestion')
    @endif

    {{-- Modal de reapertura --}}
    <div x-show="modalReabrir" x-cloak
         class="fixed inset-0 bg-slate-950/60 backdrop-blur-[1px] z-50 flex items-center justify-center p-4 overscroll-contain"
         role="dialog" aria-modal="true" aria-labelledby="titulo-modal-reabrir">
        <div @click.outside="modalReabrir = false" class="bg-white rounded-xl max-w-md w-full p-6 border border-slate-200 shadow-elevated space-y-4">
            <h3 id="titulo-modal-reabrir" class="text-base font-bold text-slate-900">Reabrir proyecto PGD {{ $proyecto->codigo_pgd }}</h3>
            <p class="text-xs text-slate-600 leading-relaxed">El proyecto pasará al estado En curso. Indique el motivo del cambio (entre 5 y 200 caracteres).</p>
            <form method="POST" action="{{ route('proyectos.reabrir', $proyecto) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="motivo" class="block text-xs font-semibold text-slate-700 mb-1.5">Motivo de reapertura</label>
                    <textarea name="motivo" id="motivo" rows="3" required minlength="5" maxlength="200"
                              placeholder="Describa la razón administrativa…"
                              class="sig-input"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                    <button type="button" @click="modalReabrir = false" class="sig-btn-secondary">Cancelar</button>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-amber-600 hover:bg-amber-700 px-4 py-2 text-xs font-semibold text-white transition-colors duration-150">Confirmar reapertura</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
