@extends('layouts.app')

@section('title', 'Riesgos de la cartera')

@section('content')
@php
    $variante = ['Crítico' => ['danger', 'triangle-alert'], 'Medio' => ['warning', 'circle-alert'], 'Bajo' => ['success', 'shield-check']];
    $estados = ['Abierto' => ['info', 'circle-dot'], 'En tratamiento' => ['purple', 'activity'], 'Cerrado' => ['neutral', 'circle-check']];
    $abiertos = $riesgos->where('estado', '<>', 'Cerrado');
    $criticos = $abiertos->where('nivel', 'Crítico')->count();
    $puede = fn ($g) => Auth::user()->esAdmin() || (Auth::user()->esResponsable() && (int) $g->id_titular === (int) Auth::id());
@endphp
<div class="space-y-5" x-data="{ nivel: '', celda: '' , ver(g) { return (!this.nivel || g.nivel === this.nivel) && (!this.celda || g.celda === this.celda) } }">
    <x-encabezado icono="shield-alert" titulo="Riesgos e incidencias">
        <span>La exposición es la probabilidad por el impacto, de 1 a 25</span>
        <x-slot:acciones>
            <nav class="sig-segmento" aria-label="Mostrar">
                <a href="{{ route('riesgos.index') }}" @if($estado === 'abiertos') aria-current="true" @endif>Abiertos</a>
                <a href="{{ route('riesgos.index', ['estado' => 'todos']) }}" @if($estado === 'todos') aria-current="true" @endif>Todos</a>
            </nav>
            @if($puedeRegistrar)
                <a href="{{ route('riesgos.create') }}" data-ventana="Registrar riesgo o incidencia" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="plus" class="w-4 h-4" />Registrar riesgo</a>
            @endif
        </x-slot:acciones>
    </x-encabezado>

    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4" aria-label="Resumen de riesgos">
        <x-dato icono="shield-alert" titulo="Abiertos" :valor="$abiertos->count()" nota="Riesgos e incidencias" />
        <x-dato icono="triangle-alert" tono="rojo" titulo="Críticos" :valor="$criticos" :alerta="$criticos > 0" :nota="'Exposición de '.($parametros['exposicion_critica'] + 0).' o más'" />
        <x-dato icono="zap" tono="ambar" titulo="Incidencias" :valor="$abiertos->where('tipo', 'Incidencia')->count()" nota="Ya ocurrieron" />
        <x-dato icono="folder-kanban" tono="violeta" titulo="Proyectos críticos" :valor="$proyectosCriticos->count()" :nota="$proyectosCriticos->implode(', ') ?: 'Ninguno'" />
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-5 items-start">
        <section class="xl:col-span-4 sig-panel p-5" aria-labelledby="titulo-matriz">
            <h2 id="titulo-matriz" class="text-base font-bold text-slate-900">Matriz de riesgos abiertos</h2>
            <p class="text-xs text-slate-600 mt-0.5 mb-3">Pulse una celda con riesgos para ver solo esos.</p>
            @include('riesgos.partials.matriz', ['matriz' => $matriz, 'parametros' => $parametros, 'filtra' => true])
        </section>

        <section class="xl:col-span-8 sig-panel overflow-hidden" aria-labelledby="titulo-lista">
            <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <h2 id="titulo-lista" class="text-base font-bold text-slate-900">Registro ({{ $riesgos->count() }})</h2>
                <div class="sig-segmento" role="group" aria-label="Filtrar por nivel">
                    <button type="button" @click="nivel = ''; celda = ''" :aria-pressed="(!nivel && !celda).toString()">Todos</button>
                    @foreach (array_keys($variante) as $n)
                        <button type="button" @click="nivel = '{{ $n }}'; celda = ''" :aria-pressed="(nivel === '{{ $n }}').toString()">{{ $n }}<span class="tabular-nums opacity-75">{{ $riesgos->where('nivel', $n)->count() }}</span></button>
                    @endforeach
                </div>
            </div>
            @if ($riesgos->isEmpty())
                <div class="px-5 py-14"><x-vacio icono="shield-check" texto="No hay riesgos registrados." /></div>
            @else
                <div class="overflow-x-auto">
                    <table class="sig-tabla">
                        <thead><tr><th>Riesgo o incidencia</th><th>Exposición</th><th>Estado</th><th class="text-right">Acciones</th></tr></thead>
                        <tbody>
                            @foreach ($riesgos as $g)
                                @php [$var, $ico] = $variante[$g->nivel]; [$varE, $icoE] = $estados[$g->estado]; @endphp
                                <tr x-show="ver({ nivel: '{{ $g->nivel }}', celda: '{{ $g->estado === 'Cerrado' ? '' : $g->probabilidad.'-'.$g->impacto }}' })">
                                    <td class="sig-celda-principal">
                                        <div class="flex items-start gap-3">
                                            <x-icon-tile :icon="$g->tipo === 'Incidencia' ? 'zap' : 'shield-alert'" :tono="['Crítico' => 'rojo', 'Medio' => 'ambar', 'Bajo' => 'verde'][$g->nivel]" size="sm" />
                                            <div class="min-w-0">
                                                <p class="font-semibold text-slate-900 leading-snug">{{ $g->descripcion }}</p>
                                                <p class="text-xs text-slate-600 mt-1"><a href="{{ route('proyectos.show', $g->id_proyecto) }}#riesgos" class="font-semibold text-brand-700 hover:underline">PGD {{ $g->codigo_pgd }}</a>, {{ mb_strtolower($g->tipo) }} a cargo de {{ $g->dueno }}</p>
                                                <p class="text-xs text-slate-600 mt-0.5"><span class="font-medium text-slate-800">Respuesta:</span> {{ $g->plan_respuesta }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-etiqueta="Exposición" class="whitespace-nowrap">
                                        <span class="inline-flex flex-col items-start max-md:items-end gap-1"><x-badge :variant="$var" :icon="$ico">{{ $g->nivel }}, {{ $g->exposicion }}</x-badge><span class="text-xs text-slate-600 tabular-nums">{{ $g->probabilidad }} × {{ $g->impacto }}</span></span>
                                    </td>
                                    <td data-etiqueta="Estado" class="whitespace-nowrap"><x-badge :variant="$varE" :icon="$icoE">{{ $g->estado }}</x-badge></td>
                                    <td class="sig-celda-acciones text-right">
                                        <span class="sig-acciones">
                                            <x-accion icono="eye" texto="Ver en la ficha del proyecto" :href="route('proyectos.show', $g->id_proyecto).'#riesgos'" />
                                            @if ($puede($g))<x-accion icono="pencil" tono="azul" texto="Actualizar el riesgo" :href="route('riesgos.edit', $g->id_riesgo)" data-ventana="Actualizar riesgo" />@endif
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
