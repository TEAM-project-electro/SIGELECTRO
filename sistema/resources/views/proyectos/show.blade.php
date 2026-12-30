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
    [$iconoObjetivo] = \App\Support\Presentacion::objetivo($proyecto->objetivo?->codigo);
    $abierto = $proyecto->estado !== 'Cerrado';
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

<div class="space-y-5" x-data="fichaPestanas(@js(array_keys($pestanas)), {{ $proyecto->id_proyecto }})"
     @hashchange.window="leerEnlace()">

    {{-- Encabezado del proyecto --}}
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div class="flex items-start gap-4 min-w-0">
            <x-icon-tile :icon="$iconoObjetivo" tono="solido" size="lg" />
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2 text-sm">
                    <span translate="no" class="font-bold text-brand-700">PGD {{ $proyecto->codigo_pgd }}</span>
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
                <a href="{{ route('proyectos.edit', $proyecto) }}" data-ventana="Editar proyecto" class="sig-btn-secondary h-10 px-4 text-sm"><x-icon name="pencil" class="w-4 h-4" />Editar proyecto</a>
            @endcan
            @if($proyecto->estado !== 'Cerrado')
                @can('cerrar', $proyecto)
                    <form method="POST" action="{{ route('proyectos.cerrar', $proyecto) }}" class="inline" data-tono="aviso" data-boton="Sí, cerrar"
                          data-confirmar="¿Está seguro de que desea cerrar el proyecto?" data-detalle="Todos los hitos de línea base deben estar concluidos. Después de cerrarlo no se podrán registrar hitos ni cortes, salvo que se reabra.">
                        @csrf
                        <button type="submit" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="circle-check" class="w-4 h-4" />Cerrar proyecto</button>
                    </form>
                @endcan
            @else
                @can('reabrir', $proyecto)
                    <button type="button" data-abrir="ventana-reabrir" class="sig-btn-secondary h-10 px-4 text-sm"><x-icon name="rotate-ccw" class="w-4 h-4" />Reabrir proyecto</button>
                @endcan
            @endif
        </div>
    </div>

    {{-- Indicadores del proyecto --}}
    <section aria-label="Indicadores del proyecto">
        <div class="grid grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4">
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
    <div id="gestion" class="scroll-mt-20">
        <h2 class="sr-only">Gestión gerencial del proyecto</h2>
        <x-pestanas :items="$pestanas" etiqueta="Secciones de la ficha" />
    </div>

    <div id="panel-hitos" role="tabpanel" aria-labelledby="tab-hitos" x-show="pestana === 'hitos'" class="space-y-5">
    @if($proyecto->hitos->isNotEmpty())
        <section class="sig-panel p-5" aria-labelledby="titulo-cronograma">
            <h2 id="titulo-cronograma" class="text-base font-bold text-slate-900">{{ $concluidosHoy }} de {{ $hitosLbHoy->count() }} hitos cumplidos{{ $vencidosHoy > 0 ? ' y '.$vencidosHoy.($vencidosHoy === 1 ? ' sigue vencido' : ' siguen vencidos') : '' }}</h2>
            <p class="text-xs text-slate-600 mt-0.5 mb-4">Rombo: fecha prevista. Círculo: fecha de cierre. La línea muestra la diferencia entre ambas.</p>
            @include('proyectos.partials.cronograma', ['hitos' => $proyecto->hitos, 'corte' => $indicador?->ultimo_reporte])
        </section>
    @endif

    {{-- Hitos del proyecto --}}
    <section class="sig-panel overflow-hidden" aria-labelledby="titulo-hitos">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div><h2 id="titulo-hitos" class="text-base font-bold text-slate-900">Hitos del Proyecto ({{ $proyecto->hitos->count() }})</h2><p class="text-xs text-slate-600">Estado a hoy</p></div>
            @if($abierto)
                @can('create', [App\Models\Hito::class, $proyecto])
                    <a href="{{ route('proyectos.hitos.create', $proyecto) }}" data-ventana="Registrar hito" class="sig-btn-primary"><x-icon name="plus" class="w-4 h-4" />Registrar hito</a>
                @endcan
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="sig-tabla">
                <thead><tr><th>Hito</th><th>Fecha prevista</th><th>Fecha de cierre</th><th>Evidencia</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($proyecto->hitos as $hito)
                        @php
                            $lb = $resumenLb->get($hito->id_hito);
                            $fechaPrevista = $hito->fecha_prevista?->format('Y-m-d');
                            [$estadoH, $varH, $icoH, $tonoH] = match (true) {
                                (bool) $hito->fecha_cierre => ['Concluido', 'success', 'circle-check', 'verde'],
                                $fechaPrevista < $hoy => ['Vencido', 'danger', 'clock-alert', 'rojo'],
                                default => ['Pendiente', 'neutral', 'hourglass', 'azul'],
                            };
                        @endphp
                        <tr>
                            <td class="sig-celda-principal"><div class="flex items-center gap-3"><x-icon-tile icon="flag" :tono="$tonoH" size="sm" /><div class="min-w-0"><p class="font-semibold text-slate-900 leading-snug">{{ $hito->descripcion }}</p><p class="text-xs text-slate-600">{{ $hito->en_linea_base ? 'En línea base' : 'Fuera de línea base' }}</p></div></div></td>
                            <td data-etiqueta="Fecha prevista" class="tabular-nums whitespace-nowrap text-slate-700"><div>{{ $fechaPrevista }}
                                @if($lb && $lb['reprogramaciones'] > 0)<p class="text-xs font-semibold text-amber-800">Reprogramado {{ $lb['reprogramaciones'] }} {{ $lb['reprogramaciones'] === 1 ? 'vez' : 'veces' }}</p>
                                    @if($lb['fecha_original'] && $lb['fecha_original'] !== $fechaPrevista)<p class="text-xs text-slate-600">Original: {{ $lb['fecha_original'] }}</p>@endif
                                @endif</div></td>
                            <td data-etiqueta="Fecha de cierre" class="tabular-nums whitespace-nowrap text-slate-700">{{ $hito->fecha_cierre?->format('Y-m-d') ?? 'Sin cerrar' }}</td>
                            <td data-etiqueta="Evidencia" class="text-slate-700 md:max-w-xs break-words">{{ $hito->evidencia ?: 'Sin evidencia' }}</td>
                            <td data-etiqueta="Estado" class="whitespace-nowrap"><x-badge :variant="$varH" :icon="$icoH">{{ $estadoH }}</x-badge></td>
                            <td class="sig-celda-acciones text-right">
                                @if($abierto)
                                    <span class="sig-acciones">
                                        @can('update', $hito)<x-accion icono="pencil" tono="azul" texto="Editar el hito" :href="route('hitos.edit', $hito)" data-ventana="Editar hito" />@endcan
                                        @can('delete', $hito)
                                            <form method="POST" action="{{ route('hitos.destroy', $hito) }}" class="inline" data-tono="peligro" data-boton="Sí, eliminar" data-confirmar="¿Está seguro de que desea eliminar este hito?" data-detalle="{{ $hito->descripcion }}. Esta acción no se puede deshacer.">
                                                @csrf
                                                @method('DELETE')
                                                <x-accion icono="trash-2" tono="rojo" type="submit" texto="Eliminar el hito" />
                                            </form>
                                        @endcan
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="!py-12"><x-vacio icono="flag" texto="No hay hitos registrados para este proyecto." /></td></tr>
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
            <details class="group border-t border-slate-200/80">
                <summary class="cursor-pointer list-none px-5 py-3 flex items-center justify-between gap-3 text-sm hover:bg-slate-50/80">
                    <span class="font-semibold text-slate-800">
                        Historial de la línea base
                        <span class="font-normal text-slate-600">: {{ $cambiosLb->count() === 0 ? 'sin cambios desde su alta' : $cambiosLb->count().' '.($cambiosLb->count() === 1 ? 'cambio' : 'cambios').' desde su alta' }}</span>
                    </span>
                    <x-icon name="chevron-down" class="w-4 h-4 text-slate-500 group-open:rotate-180 transition-transform" />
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
                                    <td class="px-4 py-2.5 text-slate-600 max-w-xs break-words">{{ $v->motivo ?: 'Sin dato' }}</td>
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

    <div id="panel-cortes" role="tabpanel" aria-labelledby="tab-cortes" x-show="pestana === 'cortes'" x-cloak class="space-y-5">
    @if($conGestion)
        @include('proyectos.partials.gestion-presupuesto')
    @endif

    {{-- Cortes presupuestales --}}
    <section class="sig-panel overflow-hidden" aria-labelledby="titulo-cortes">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 id="titulo-cortes" class="text-base font-bold text-slate-900">Historial de Cortes Presupuestales ({{ $proyecto->avances->count() }})</h2>
            @if($abierto)
                @can('create', [App\Models\AvancePresupuestal::class, $proyecto])
                    <a href="{{ route('proyectos.avances.create', $proyecto) }}" data-ventana="Registrar corte presupuestal" class="sig-btn-primary"><x-icon name="plus" class="w-4 h-4" />Registrar corte</a>
                @endcan
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="sig-tabla">
                <thead><tr><th>Fecha del corte</th><th class="text-right">Planificado (S/)</th><th class="text-right">Gasto acumulado (S/)</th><th class="text-right">Diferencia (S/)</th><th class="text-right">Desviación</th><th class="text-right">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($proyecto->avances as $av)
                        @php
                            $dif = $av->gasto_acumulado - $av->presupuesto_planificado;
                            $pct = $av->presupuesto_planificado > 0 ? ($dif * 100 / $av->presupuesto_planificado) : 0;
                        @endphp
                        <tr>
                            <td class="sig-celda-principal"><span class="inline-flex items-center gap-3 font-semibold text-slate-900 tabular-nums"><x-icon-tile icon="wallet" tono="ambar" size="sm" />{{ $av->fecha_reporte?->format('Y-m-d') }}</span></td>
                            <td data-etiqueta="Planificado (S/)" class="text-right tabular-nums text-slate-700">{{ number_format($av->presupuesto_planificado, 2) }}</td>
                            <td data-etiqueta="Gasto acumulado (S/)" class="text-right tabular-nums font-semibold text-slate-900">{{ number_format($av->gasto_acumulado, 2) }}</td>
                            <td data-etiqueta="Diferencia (S/)" class="text-right tabular-nums {{ $dif > 0 ? 'text-amber-800' : 'text-slate-700' }}">{{ ($dif > 0 ? '+' : '').number_format($dif, 2) }}</td>
                            <td data-etiqueta="Desviación" class="text-right tabular-nums font-semibold {{ $pct > 0 ? 'text-amber-800' : 'text-slate-800' }}">{{ ($pct > 0 ? '+' : '').number_format($pct, 2) }} %</td>
                            <td class="sig-celda-acciones text-right">
                                @if($abierto)
                                    <span class="sig-acciones">
                                        @can('update', $av)<x-accion icono="pencil" tono="azul" texto="Editar el corte" :href="route('avances.edit', $av)" data-ventana="Editar corte presupuestal" />@endcan
                                        @can('delete', $av)
                                            <form method="POST" action="{{ route('avances.destroy', $av) }}" class="inline" data-tono="peligro" data-boton="Sí, eliminar" data-confirmar="¿Está seguro de que desea eliminar este corte?" data-detalle="Corte del {{ $av->fecha_reporte?->format('Y-m-d') }}. Cambiarán los indicadores del proyecto y no se puede deshacer.">
                                                @csrf
                                                @method('DELETE')
                                                <x-accion icono="trash-2" tono="rojo" type="submit" texto="Eliminar el corte" />
                                            </form>
                                        @endcan
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="!py-12"><x-vacio icono="wallet" texto="No se registran cortes presupuestales para este proyecto." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    </div>

    <div id="panel-compras" role="tabpanel" aria-labelledby="tab-compras" x-show="pestana === 'compras'" x-cloak>
    {{-- Compras y recepciones (Odoo ERP/SCM) --}}
    <section class="sig-panel overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200/80 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-bold text-slate-900">Compras y recepciones</h2>
                <p class="text-xs text-slate-500 mt-0.5">Abastecimiento vinculado desde Odoo (no altera los indicadores presupuestales del SIG).</p>
            </div>
            @can('import', \App\Models\AbastecimientoCompra::class)
                <a href="{{ route('abastecimiento.importar', ['proyecto' => $proyecto->id_proyecto]) }}" class="sig-btn-primary"><x-icon name="rotate-cw" class="w-4 h-4" />Sincronizar con Odoo</a>
            @endcan
        </div>
        <div class="overflow-x-auto">
            <table class="sig-tabla">
                <thead><tr><th>Orden y producto</th><th>Proveedor</th><th>Recepción</th><th class="text-right">Total (S/)</th><th>Control de carga</th></tr></thead>
                <tbody>
                    @forelse ($proyecto->compras as $compra)
                        @php $recibido = $compra->cantidad_comprada > 0 ? min(100, $compra->cantidad_recibida / $compra->cantidad_comprada * 100) : 0; @endphp
                        <tr>
                            <td class="sig-celda-principal md:min-w-[260px]"><div class="flex items-center gap-3"><x-icon-tile icon="shopping-cart" tono="ambar" size="sm" /><div class="min-w-0"><p class="font-semibold text-slate-900 leading-snug">{{ $compra->producto }}</p><p class="text-xs text-slate-600"><span class="font-semibold text-brand-700">{{ $compra->orden_compra }}</span>@if($compra->descripcion), {{ $compra->descripcion }}@endif</p></div></div></td>
                            <td data-etiqueta="Proveedor" class="text-slate-700"><div><p>{{ $compra->proveedor }}</p>@if($compra->condicion_pago)<p class="text-xs text-slate-600">Pago: {{ $compra->condicion_pago }}</p>@endif</div></td>
                            <td data-etiqueta="Recepción" class="tabular-nums">
                                @php [$entrega, $variante, $iconoEntrega] = $compra->entrega(); @endphp
                                <div class="md:w-56">
                                    <div class="flex items-center justify-between gap-2"><p class="text-slate-800">{{ number_format((float) $compra->cantidad_recibida, 2) }} de {{ number_format((float) $compra->cantidad_comprada, 2) }}</p><p class="font-semibold text-slate-900">{{ number_format($recibido, 0) }} %</p></div>
                                    <div class="h-1.5 my-1.5 rounded-full bg-slate-200 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full {{ $recibido >= 100 ? 'bg-energy-500' : 'bg-amber-500' }}" style="width: {{ $recibido }}%"></div></div>
                                    <x-badge :variant="$variante" :icon="$iconoEntrega">{{ $entrega }}</x-badge>
                                    @if((float) $compra->saldo_pendiente > 0)<p class="text-xs font-semibold text-amber-800 mt-1.5">Pendiente: {{ number_format((float) $compra->saldo_pendiente, 2) }}{{ $compra->fecha_prevista ? ', prevista para el '.$compra->fecha_prevista->format('d/m/Y') : '' }}</p>@endif
                                    @if($compra->recepciones)
                                        <ul class="mt-1.5 space-y-1 text-xs text-left text-slate-600" aria-label="Documentos de Inventario de la orden {{ $compra->orden_compra }}">
                                            @foreach($compra->recepciones as $r)
                                                <li class="flex gap-1.5"><x-icon :name="$r['hecha'] ? 'check' : 'hourglass'" class="w-3.5 h-3.5 mt-0.5" /><span><span translate="no" class="font-semibold text-slate-800">{{ $r['documento'] }}</span>: {{ $r['tipo'] === 'Devolución' ? 'devolución de ' : '' }}{{ $r['cantidad'] }} {{ $r['hecha'] ? 'el' : 'por validar, para el' }} {{ $r['fecha'] ? \Carbon\Carbon::parse($r['fecha'])->format('d/m/Y') : 'sin fecha' }}@if($r['viene_de']) (resto de {{ $r['viene_de'] }})@endif</span></li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </td>
                            <td data-etiqueta="Total (S/)" class="text-right tabular-nums font-semibold text-slate-900">{{ $compra->importe_total !== null ? number_format((float) $compra->importe_total, 2) : 'Sin dato' }}</td>
                            <td data-etiqueta="Control de carga"><div class="text-xs text-slate-600"><p class="text-sm font-medium text-slate-800">{{ $compra->responsableCarga?->usuario ?? 'Usuario n.º '.$compra->id_responsable_carga }}</p><p class="tabular-nums">{{ $compra->fecha_carga?->format('Y-m-d H:i') }}</p>@if($compra->archivo_origen)<p class="text-slate-500">{{ $compra->archivo_origen === 'Odoo (API)' ? 'Sincronizado vía API' : 'Carga CSV' }}</p>@endif</div></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="!py-12"><x-vacio icono="shopping-cart" texto="No se registran compras o recepciones importadas para este proyecto." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    </div>

    @if($conGestion)
        @include('proyectos.partials.gestion')
    @endif

    @can('reabrir', $proyecto)
        @if(!$abierto)
            <x-ventana id="ventana-reabrir" titulo="Reabrir el proyecto PGD {{ $proyecto->codigo_pgd }}" icono="rotate-ccw" tono="ambar" ancho="sm" descripcion="El proyecto pasará al estado En curso." :abierta="$errors->has('motivo')">
                <x-errores />
                <form method="POST" action="{{ route('proyectos.reabrir', $proyecto) }}" data-exito="Proyecto reabierto.">
                    @csrf
                    <x-campo etiqueta="Motivo de reapertura" para="motivo" obligatorio ayuda="Entre 5 y 200 caracteres. Queda en el registro de cambios."><textarea name="motivo" id="motivo" rows="3" required minlength="5" maxlength="200" class="sig-input">{{ old('motivo') }}</textarea></x-campo>
                    <x-pie-ventana boton="Reabrir proyecto" icono="rotate-ccw" />
                </form>
            </x-ventana>
        @endif
    @endcan
</div>
@endsection
