@extends('layouts.app')

@section('title', 'Objetivos PGD')

@section('content')
@php
    $montoTotal = (float) $objetivos->sum(fn ($o) => $o->proyectos->sum('monto'));
    $franja = ['azul' => 'bg-brand-600', 'ambar' => 'bg-amber-600', 'violeta' => 'bg-violet-600', 'turquesa' => 'bg-cyan-600', 'verde' => 'bg-energy-600', 'rojo' => 'bg-rose-600'];
    $punto = ['En curso' => 'bg-brand-500', 'Pendiente' => 'bg-amber-600', 'Cerrado' => 'bg-slate-500'];
@endphp
<div class="space-y-5">
    <x-encabezado icono="target" titulo="Catálogo de Objetivos de Gobierno Digital">
        <span class="tabular-nums">{{ $objetivos->count() }} objetivos con {{ $objetivos->sum('proyectos_count') }} proyectos por S/ {{ number_format($montoTotal, 2) }}</span>
        @can('create', \App\Models\ObjetivoGd::class)
            <x-slot:acciones><button type="button" data-abrir="ventana-objetivo-nuevo" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="plus" class="w-4 h-4" />Nuevo objetivo</button></x-slot:acciones>
        @endcan
    </x-encabezado>
    <x-errores />

    <div class="grid grid-cols-1 md:grid-cols-2 2xl:grid-cols-3 gap-5">
        @foreach($objetivos as $obj)
            @php
                [$icono, $tono] = \App\Support\Presentacion::objetivo($obj->codigo);
                $monto = (float) $obj->proyectos->sum('monto');
                $parte = $montoTotal > 0 ? $monto / $montoTotal * 100 : 0;
            @endphp
            <article class="sig-panel overflow-hidden flex flex-col" aria-labelledby="objetivo-{{ $obj->id_objetivo }}">
                <div class="h-1.5 {{ $franja[$tono] }}" aria-hidden="true"></div>
                <div class="p-5 flex flex-col flex-1">
                    <div class="flex items-start gap-3.5">
                        <x-icon-tile :icon="$icono" :tono="$tono" size="lg" class="!w-12 !h-12 !rounded-xl" />
                        <div class="min-w-0 flex-1">
                            <p translate="no" class="text-xs font-bold text-brand-700">{{ $obj->codigo }}</p>
                            <h2 id="objetivo-{{ $obj->id_objetivo }}" class="text-sm font-semibold text-slate-900 leading-snug mt-0.5">{{ $obj->descripcion }}</h2>
                        </div>
                        @can('update', $obj)<x-accion icono="pencil" tono="azul" texto="Editar {{ $obj->codigo }}" data-abrir="ventana-objetivo-{{ $obj->id_objetivo }}" class="-mt-1 -mr-1 shrink-0" />@endcan
                    </div>
                    <div class="mt-4">
                        <p class="flex items-baseline justify-between gap-2"><span class="text-lg font-bold text-slate-900 tabular-nums">S/ {{ number_format($monto, 2) }}</span><span class="text-xs text-slate-600 tabular-nums">{{ number_format($parte, 1) }} % de la cartera</span></p>
                        <div class="h-2 mt-1.5 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full {{ $franja[$tono] }} sig-medidor" style="width: {{ $parte }}%"></div></div>
                    </div>
                    <ul class="mt-4 -mx-2 text-sm">
                        @forelse($obj->proyectos as $p)
                            <li><a href="{{ route('proyectos.show', $p->id_proyecto) }}" class="flex items-center gap-2.5 rounded-lg px-2 py-1.5 text-slate-700 hover:bg-brand-50/60 hover:text-brand-800">
                                <span class="w-2 h-2 rounded-full shrink-0 {{ $punto[$p->estado] ?? 'bg-slate-400' }}" data-rotulo="{{ $p->estado }}"><span class="sr-only">{{ $p->estado }}</span></span>
                                <span translate="no" class="font-bold text-brand-800 tabular-nums">{{ $p->codigo_pgd }}</span><span class="min-w-0 flex-1 truncate">{{ $p->nombre }}</span>
                                <span class="text-xs text-slate-600 tabular-nums whitespace-nowrap">{{ \App\Support\Presentacion::millones((float) $p->monto) }}</span>
                            </a></li>
                        @empty
                            <li class="px-2 py-1.5 text-slate-600">Sin proyectos asignados.</li>
                        @endforelse
                    </ul>
                    @if($obj->proyectos_count)<a href="{{ route('tablero', ['id_objetivo' => $obj->id_objetivo]) }}" class="mt-auto pt-4 inline-flex items-center gap-1.5 text-xs font-semibold text-brand-700 hover:underline"><x-icon name="chart-column" class="w-4 h-4" />Ver en el tablero</a>@endif
                </div>
            </article>
        @endforeach
    </div>
    <p class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-600">@foreach($punto as $e => $c)<span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full {{ $c }}" aria-hidden="true"></span>{{ $e }}</span>@endforeach</p>

    @can('create', \App\Models\ObjetivoGd::class)
        <x-ventana id="ventana-objetivo-nuevo" titulo="Nuevo objetivo" icono="target" ancho="sm">@include('objetivos.formulario', ['objetivo' => null])</x-ventana>
        @foreach($objetivos as $obj)
            <x-ventana id="ventana-objetivo-{{ $obj->id_objetivo }}" titulo="Editar {{ $obj->codigo }}" icono="pencil" ancho="sm">@include('objetivos.formulario', ['objetivo' => $obj])</x-ventana>
        @endforeach
    @endcan
</div>
@endsection
