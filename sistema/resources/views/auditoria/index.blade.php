@extends('layouts.app')

@section('title', 'Registro de cambios')

@section('content')
@php
    use App\Support\Presentacion;
    $conAccion = fn (?string $a) => route('auditoria.index', array_filter(array_merge(request()->except('page', 'accion'), ['accion' => $a])));
    $accion = request('accion');
    $dia = null;
    $hayFiltros = request()->anyFilled(['tabla_afectada', 'id_registro', 'id_responsable', 'fecha_desde', 'fecha_hasta', 'accion']);
@endphp
<div class="space-y-5">
    <x-encabezado icono="history" titulo="Registro de cambios">
        <span>Quién cambió qué, cuándo y por qué</span>
        <x-badge variant="success" icon="lock-keyhole">Nadie puede alterarlo</x-badge>
    </x-encabezado>

    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4" aria-label="Filtrar por tipo de cambio">
        <x-dato icono="history" titulo="Todos los cambios" :valor="number_format($conteos['total'])" nota="Con los demás filtros" :href="$conAccion(null)" :activo="!$accion" />
        <x-dato icono="circle-plus" tono="verde" titulo="Creaciones" :valor="number_format($conteos['creacion'])" nota="Registros nuevos" :href="$conAccion('creacion')" :activo="$accion === 'creacion'" />
        <x-dato icono="pencil" tono="ambar" titulo="Modificaciones" :valor="number_format($conteos['modificacion'])" nota="Datos corregidos" :href="$conAccion('modificacion')" :activo="$accion === 'modificacion'" />
        <x-dato icono="trash-2" tono="rojo" titulo="Eliminaciones" :valor="number_format($conteos['eliminacion'])" nota="Registros borrados" :href="$conAccion('eliminacion')" :activo="$accion === 'eliminacion'" />
    </section>

    <section class="sig-panel overflow-hidden" aria-label="Cambios registrados">
        <form method="GET" action="{{ route('auditoria.index') }}" onchange="this.requestSubmit()" class="p-4 border-b border-slate-200 grid grid-cols-2 lg:grid-cols-[repeat(4,minmax(0,1fr))_auto] gap-3 items-end">
            @if($accion)<input type="hidden" name="accion" value="{{ $accion }}">@endif
            @if(request('id_registro'))<input type="hidden" name="id_registro" value="{{ request('id_registro') }}">@endif
            <div><label for="tabla_afectada" class="sig-filtro"><x-icon name="database" class="w-3.5 h-3.5" />Qué se cambió</label>
                <select name="tabla_afectada" id="tabla_afectada" class="sig-input"><option value="">Todo</option>@foreach(Presentacion::ENTIDADES as $clave => [$nombre])<option value="{{ $clave }}" @selected(request('tabla_afectada') === $clave)>{{ $nombre }}</option>@endforeach</select></div>
            <div><label for="id_responsable" class="sig-filtro"><x-icon name="user-round" class="w-3.5 h-3.5" />Quién</label>
                <select name="id_responsable" id="id_responsable" class="sig-input"><option value="">Todos</option>@foreach($responsables as $r)<option value="{{ $r->id_responsable }}" @selected(request('id_responsable') == $r->id_responsable)>{{ $r->nombre }}</option>@endforeach</select></div>
            <div><label for="fecha_desde" class="sig-filtro"><x-icon name="calendar-days" class="w-3.5 h-3.5" />Desde</label><input type="date" name="fecha_desde" id="fecha_desde" value="{{ request('fecha_desde') }}" class="sig-input tabular-nums"></div>
            <div><label for="fecha_hasta" class="sig-filtro"><x-icon name="calendar-days" class="w-3.5 h-3.5" />Hasta</label><input type="date" name="fecha_hasta" id="fecha_hasta" value="{{ request('fecha_hasta') }}" class="sig-input tabular-nums"></div>
            <div class="col-span-2 lg:col-span-1 flex gap-2"><noscript><button class="sig-btn-primary flex-1">Filtrar</button></noscript>@if($hayFiltros)<a href="{{ route('auditoria.index') }}" class="sig-btn-secondary flex-1 h-[38px] whitespace-nowrap"><x-icon name="x" class="w-4 h-4" />Quitar filtros</a>@endif</div>
        </form>
        @if($cambios->isEmpty())
            <div class="px-5 py-14"><x-vacio icono="history" texto="No se encontraron cambios con los filtros seleccionados."><a href="{{ route('auditoria.index') }}" class="sig-btn-secondary">Quitar filtros</a></x-vacio></div>
        @else
            <div class="overflow-x-auto">
                <table class="sig-tabla">
                    <thead><tr><th>Registro</th><th>Tipo</th><th>Cambio</th><th>Quién y cuándo</th><th>Motivo</th></tr></thead>
                    <tbody>
                        @foreach($cambios as $c)
                            @php
                                [$entidad, $ico, $tono] = Presentacion::entidad($c->tabla_afectada);
                                [$tipo, $icoTipo, $varTipo] = Presentacion::accion($c->campo);
                                $nombre = $nombres[$c->tabla_afectada][$c->id_registro] ?? null;
                                [$antes, $despues] = [$valor($c->campo, $c->valor_anterior), $valor($c->campo, $c->valor_nuevo)];
                            @endphp
                            @if($dia !== $c->fecha_hora->toDateString())
                                @php $dia = $c->fecha_hora->toDateString(); @endphp
                                <tr class="sig-fila-dia"><th scope="colgroup" colspan="5"><span class="inline-flex items-center gap-1.5"><x-icon name="calendar-days" class="w-4 h-4" />{{ ucfirst($c->fecha_hora->locale('es')->isoFormat('dddd D [de] MMMM [de] YYYY')) }}</span></th></tr>
                            @endif
                            <tr>
                                <td class="sig-celda-principal md:min-w-[230px]">
                                    <div class="flex items-center gap-3">
                                        <x-icon-tile :icon="$ico" :tono="$tono" size="sm" />
                                        <div class="min-w-0"><p class="font-semibold text-slate-900 leading-snug line-clamp-2">{{ $nombre ?? $entidad.' n.º '.$c->id_registro }}</p><p class="text-xs text-slate-600">{{ $entidad }}@if($nombre) n.º {{ $c->id_registro }}@endif</p></div>
                                    </div>
                                </td>
                                <td data-etiqueta="Tipo"><x-badge :variant="$varTipo" :icon="$icoTipo">{{ $tipo }}</x-badge></td>
                                <td data-etiqueta="Cambio" class="md:max-w-sm">
                                    <div class="min-w-0">
                                    @if($c->campo === 'clave_hash')
                                        <span class="inline-flex items-center gap-1.5 text-slate-800"><x-icon name="key-round" class="w-4 h-4 text-slate-500" />Contraseña actualizada</span>
                                    @elseif($tipo === 'Modificación')
                                        <p class="text-xs font-semibold text-slate-700 mb-1">{{ Presentacion::campo($c->campo) }}</p>
                                        <p class="flex flex-wrap items-center gap-1.5 max-md:justify-end"><span class="rounded-md bg-rose-50 px-2 py-0.5 text-rose-900 break-words min-w-0"><span class="sr-only">Antes: </span>{{ $antes }}</span><x-icon name="arrow-right" class="w-4 h-4 text-slate-500" /><span class="rounded-md bg-energy-50 px-2 py-0.5 font-semibold text-energy-700 break-words min-w-0"><span class="sr-only">Ahora: </span>{{ $despues }}</span></p>
                                    @else
                                        <span class="text-slate-700 break-words">{{ $tipo === 'Eliminación' ? $antes : $despues }}</span>
                                    @endif
                                    </div>
                                </td>
                                <td data-etiqueta="Quién y cuándo" class="whitespace-nowrap"><div><p class="font-medium text-slate-900">{{ $c->responsable->nombre ?? 'Usuario n.º '.$c->id_responsable }}</p><p class="text-xs text-slate-600 tabular-nums"><time datetime="{{ $c->fecha_hora->toIso8601String() }}">{{ $c->fecha_hora->format('H:i:s') }}</time></p></div></td>
                                <td data-etiqueta="Motivo" class="text-slate-700 md:max-w-xs">{{ $c->motivoExtension?->motivo ?? 'Sin motivo registrado' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @if($cambios->hasPages())<div class="px-5 py-3.5 border-t border-slate-200 bg-slate-50/70">{{ $cambios->links() }}</div>@endif
    </section>
</div>
@endsection
