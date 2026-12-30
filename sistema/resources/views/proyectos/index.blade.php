@extends('layouts.app')

@section('title', 'Cartera de Proyectos')

@section('content')
<x-encabezado icono="folder-kanban" titulo="Cartera de Proyectos de Gobierno Digital">
    <span>{{ $metricas['total_proyectos'] }} {{ $metricas['total_proyectos'] == 1 ? 'proyecto' : 'proyectos' }} por <strong class="font-semibold text-slate-900 tabular-nums">S/ {{ number_format($metricas['monto_total'], 2) }}</strong></span>
    @if($metricas['con_retraso'] > 0)<x-badge variant="danger" icon="clock-alert">{{ $metricas['con_retraso'] }} con retraso</x-badge>@endif
    <x-slot:acciones>
        @can('import', App\Models\AbastecimientoCompra::class)
            <a href="{{ route('abastecimiento.importar') }}" class="sig-btn-secondary h-10 px-4 text-sm"><x-icon name="shopping-cart" class="w-4 h-4" />Compras de Odoo</a>
        @endcan
        @can('create', App\Models\Proyecto::class)
            <a href="{{ route('proyectos.create') }}" data-ventana="Nuevo proyecto" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="plus" class="w-4 h-4" />Nuevo proyecto</a>
        @endcan
    </x-slot:acciones>
</x-encabezado>

<section class="sig-panel overflow-hidden" aria-label="Proyectos">
    <form method="GET" action="{{ route('proyectos.index') }}" class="px-4 sm:px-5 py-4 border-b border-slate-200 flex flex-col 2xl:flex-row 2xl:items-center gap-3">
        @if(request('estado'))<input type="hidden" name="estado" value="{{ request('estado') }}">@endif
        <nav class="sig-segmento self-start max-w-full" aria-label="Filtrar por estado">
            @foreach(['' => ['Todos', 'layers'], 'En curso' => ['En curso', 'circle-dot'], 'Pendiente' => ['Pendientes', 'circle-pause'], 'Cerrado' => ['Cerrados', 'lock-keyhole']] as $e => [$texto, $icono])
                <a href="{{ route('proyectos.index', array_filter(['estado' => $e] + request()->only('buscar', 'id_objetivo', 'id_responsable'))) }}" @if((string) request('estado') === $e) aria-current="true" @endif>
                    <x-icon :name="$icono" class="w-4 h-4 max-sm:hidden" />{{ $texto }}<span class="tabular-nums opacity-75">{{ $metricas['por_estado'][$e] }}</span>
                </a>
            @endforeach
        </nav>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 2xl:ml-auto">
            <div class="relative">
                <label for="filtro-buscar" class="sr-only">Código o nombre</label>
                <x-icon name="search" class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                <input type="search" name="buscar" id="filtro-buscar" value="{{ request('buscar') }}" placeholder="Código o nombre" autocomplete="off" class="sig-input pl-9">
            </div>
            <div>
                <label for="filtro-objetivo" class="sr-only">Objetivo</label>
                <select name="id_objetivo" id="filtro-objetivo" class="sig-input" onchange="this.form.requestSubmit()">
                    <option value="">Todos los objetivos</option>
                    @foreach($objetivos as $obj)<option value="{{ $obj->id_objetivo }}" @selected(request('id_objetivo') == $obj->id_objetivo)>{{ $obj->codigo }}</option>@endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <label for="filtro-responsable" class="sr-only">Responsable</label>
                <select name="id_responsable" id="filtro-responsable" class="sig-input" onchange="this.form.requestSubmit()">
                    <option value="">Todos los responsables</option>
                    @foreach($responsables as $r)<option value="{{ $r->id_responsable }}" @selected(request('id_responsable') == $r->id_responsable)>{{ $r->nombre }}</option>@endforeach
                </select>
                @if(request()->anyFilled(['buscar', 'estado', 'id_objetivo', 'id_responsable']))
                    <x-accion icono="x" texto="Quitar los filtros" :href="route('proyectos.index')" class="border border-slate-300 shrink-0" />
                @endif
            </div>
        </div>
    </form>

    <div class="overflow-x-auto">
        <table class="sig-tabla">
            <thead>
                <tr><th>Proyecto</th><th class="md:max-xl:hidden">Responsable</th><th>Hitos concluidos</th><th class="text-right">Monto (S/)</th><th>Estado</th><th class="text-right">Acciones</th></tr>
            </thead>
            <tbody>
                @forelse ($proyectos as $proy)
                    @php
                        [$icono, $tono] = \App\Support\Presentacion::objetivo($proy->objetivo?->codigo);
                        $pct = $proy->hitos_lb > 0 ? $proy->hitos_lb_cerrados / $proy->hitos_lb * 100 : 0;
                    @endphp
                    <tr>
                        <td class="sig-celda-principal md:min-w-[240px]">
                            <a href="{{ route('proyectos.show', $proy) }}" class="group flex items-center gap-3">
                                <x-icon-tile :icon="$icono" :tono="$tono" />
                                <span class="min-w-0">
                                    <span class="block font-semibold text-slate-900 leading-snug group-hover:text-brand-700 group-hover:underline">{{ $proy->nombre }}</span>
                                    <span class="block text-xs text-slate-600 mt-0.5"><span translate="no" class="font-semibold text-brand-700">PGD {{ $proy->codigo_pgd }}</span>, {{ $proy->objetivo->codigo ?? 'sin objetivo' }}, {{ $proy->anio_inicio }}–{{ $proy->anio_fin }}</span>
                                    <span class="hidden md:max-xl:block text-xs text-slate-600">{{ $proy->responsable->nombre ?? 'Sin responsable' }}</span>
                                </span>
                            </a>
                        </td>
                        <td data-etiqueta="Responsable" class="md:max-xl:hidden md:whitespace-nowrap text-slate-700">{{ $proy->responsable->nombre ?? 'Sin asignar' }}</td>
                        <td data-etiqueta="Hitos concluidos">
                            @if($proy->hitos_lb > 0)
                                <span class="flex items-center gap-2.5">
                                    <span class="w-20 h-2 rounded-full bg-slate-200 overflow-hidden" aria-hidden="true"><span class="block h-full rounded-full {{ $pct >= 100 ? 'bg-energy-500' : ($proy->hitos_vencidos > 0 ? 'bg-rose-500' : 'bg-brand-500') }}" style="width: {{ $pct }}%"></span></span>
                                    <span class="text-xs font-semibold text-slate-800 tabular-nums whitespace-nowrap">{{ $proy->hitos_lb_cerrados }} de {{ $proy->hitos_lb }}</span>
                                </span>
                            @else
                                <span class="text-xs text-slate-500">Sin línea base</span>
                            @endif
                        </td>
                        <td data-etiqueta="Monto (S/)" class="text-right whitespace-nowrap tabular-nums font-semibold text-slate-900">{{ number_format($proy->monto, 2) }}</td>
                        <td data-etiqueta="Estado"><x-estado-proyecto :estado="$proy->estado" :retraso="$proy->hitos_vencidos > 0" /></td>
                        <td class="sig-celda-acciones text-right">
                            <span class="sig-acciones">
                                <x-accion icono="eye" texto="Ver el proyecto {{ $proy->codigo_pgd }}" :href="route('proyectos.show', $proy)" />
                                @can('update', $proy)
                                    <x-accion icono="pencil" tono="azul" texto="Editar el proyecto {{ $proy->codigo_pgd }}" :href="route('proyectos.edit', $proy)" data-ventana="Editar proyecto" />
                                @endcan
                                @can('delete', $proy)
                                    <form method="POST" action="{{ route('proyectos.destroy', $proy) }}" class="inline" data-tono="peligro" data-boton="Sí, eliminar"
                                          data-confirmar="¿Está seguro de que desea eliminar el proyecto {{ $proy->codigo_pgd }}?"
                                          data-detalle="{{ $proy->nombre }}. Esta acción no se puede deshacer. Si tiene hitos o cortes registrados, el sistema no permitirá eliminarlo.">
                                        @csrf
                                        @method('DELETE')
                                        <x-accion icono="trash-2" tono="rojo" type="submit" texto="Eliminar el proyecto {{ $proy->codigo_pgd }}" />
                                    </form>
                                @endcan
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-14"><x-vacio icono="search" texto="No se encontraron proyectos con los filtros seleccionados."><a href="{{ route('proyectos.index') }}" class="sig-btn-secondary">Quitar los filtros</a></x-vacio></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
