@extends('layouts.app')

@section('title', 'Generar reporte')

@section('content')
@php
    $elegidas = (array) request('secciones', array_keys(array_filter($secciones, fn ($s) => $s[3])));
    $datos = [
        'proyectos' => $proyectos,
        'secciones' => array_values(array_intersect(array_keys($secciones), $elegidas)),
        'estado' => (string) request('estado', ''), 'objetivo' => (string) request('id_objetivo', ''), 'responsable' => (string) request('id_responsable', ''),
        'fecha' => (string) request('fecha_corte', $fechas->first()), 'modo' => (string) request('modo', 'CORTE_COMUN'),
        'orientacion' => (string) request('orientacion', 'landscape'), 'tinta' => request('tinta') === 'color' ? 'color' : 'gris',
        'titulo' => (string) request('titulo', 'Reporte Gerencial de Cartera PGD'), 'observaciones' => (string) request('observaciones', ''),
        'rutas' => ['pdf' => route('reportes.imprimir'), 'csv' => route('reportes.csv')],
    ];
@endphp
<div class="space-y-5" x-data="reporte(@js($datos))">
    <x-encabezado icono="file-text" titulo="Generar reporte"><span>Elija los proyectos, el contenido y el formato. La vista previa muestra cómo quedará.</span></x-encabezado>
    <x-errores />

    <form method="GET" action="{{ route('reportes.imprimir') }}" :action="rutas[formato]" :target="formato === 'pdf' ? '_blank' : '_self'" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <div class="lg:col-span-7 xl:col-span-8 space-y-4">
            <fieldset class="sig-panel p-5 min-w-0">
                <legend class="contents"><span class="sig-paso-titulo"><b>1</b>¿Qué proyectos?</span></legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
                    <x-campo etiqueta="Datos" para="modo"><select id="modo" name="modo" x-model="modo" class="sig-input"><option value="CORTE_COMUN">Todos en la misma fecha</option><option value="ULTIMO_REPORTE_POR_PROYECTO">Último reporte de cada proyecto</option></select></x-campo>
                    <x-campo etiqueta="Fecha de corte" para="fecha_corte"><select id="fecha_corte" name="fecha_corte" x-model="fecha" :disabled="modo !== 'CORTE_COMUN'" class="sig-input tabular-nums">@if(request('fecha_corte') && !$fechas->contains(request('fecha_corte')))<option>{{ request('fecha_corte') }}</option>@endif @foreach($fechas as $f)<option value="{{ $f }}">{{ $f }}</option>@endforeach</select></x-campo>
                    <x-campo etiqueta="Estado" para="estado"><select id="estado" name="estado" x-model="estado" class="sig-input"><option value="">Todos</option>@foreach(['En curso', 'Pendiente', 'Cerrado'] as $e)<option>{{ $e }}</option>@endforeach</select></x-campo>
                    <x-campo etiqueta="Responsable" para="id_responsable"><select id="id_responsable" name="id_responsable" x-model="responsable" class="sig-input"><option value="">Todos</option>@foreach($responsables as $r)<option value="{{ $r->id_responsable }}">{{ $r->nombre }}</option>@endforeach</select></x-campo>
                    <x-campo etiqueta="Objetivo" para="id_objetivo" class="sm:col-span-2"><select id="id_objetivo" name="id_objetivo" x-model="objetivo" class="sig-input"><option value="">Todos</option>@foreach($objetivos as $o)<option value="{{ $o->id_objetivo }}">{{ $o->codigo }}: {{ $o->descripcion }}</option>@endforeach</select></x-campo>
                </div>
                @if(request('origen') === 'DW')<input type="hidden" name="origen" value="DW">@endif
                @if(request('q'))<input type="hidden" name="q" value="{{ request('q') }}"><p class="text-xs text-slate-600 mt-3">Además, solo los que contienen «{{ request('q') }}».</p>@endif
                @if(request('revision_esperada'))<input type="hidden" name="revision_esperada" value="{{ (int) request('revision_esperada') }}">@endif
            </fieldset>

            <fieldset class="sig-panel p-5 min-w-0">
                <legend class="contents"><span class="sig-paso-titulo"><b>2</b>¿Qué debe incluir?</span></legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-4">
                    @foreach($secciones as $clave => [$nombre, $detalle, $icono])
                        <label class="sig-opcion"><input type="checkbox" name="secciones[]" value="{{ $clave }}" x-model="secciones" class="sr-only" @checked(in_array($clave, $elegidas, true))><x-icon :name="$icono" class="w-5 h-5 text-brand-600" /><span class="min-w-0 flex-1"><b class="block text-sm text-slate-900">{{ $nombre }}</b><span class="block text-xs text-slate-600 mt-0.5">{{ $detalle }}</span></span><span class="sig-opcion-marca"><x-icon name="check" class="w-3.5 h-3.5" /></span></label>
                    @endforeach
                </div>
                <p x-show="!secciones.length" x-cloak class="mt-3 text-sm font-medium text-rose-700" role="alert">Elija al menos una parte.</p>
                <div class="space-y-4 mt-5">
                    <x-campo etiqueta="Título del reporte" para="titulo"><input id="titulo" name="titulo" x-model="titulo" maxlength="100" class="sig-input"></x-campo>
                    <x-campo etiqueta="Observaciones (opcional)" para="observaciones"><textarea id="observaciones" name="observaciones" x-model="observaciones" rows="3" maxlength="600" class="sig-input" placeholder="Aparecen al inicio del reporte"></textarea></x-campo>
                </div>
            </fieldset>

            <fieldset class="sig-panel p-5 min-w-0">
                <legend class="contents"><span class="sig-paso-titulo"><b>3</b>¿En qué formato?</span></legend>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-4">
                    @foreach(['pdf' => ['Documento PDF', 'Se abre listo para imprimir o guardar como PDF.', 'file-text'], 'csv' => ['Hoja de cálculo (CSV)', 'Se descarga y se abre en Excel.', 'file-spreadsheet']] as $f => [$t, $d, $i])
                        <label class="sig-opcion"><input type="radio" x-model="formato" value="{{ $f }}" class="sr-only"><x-icon :name="$i" class="w-5 h-5 text-brand-600" /><span class="min-w-0"><b class="block text-sm text-slate-900">{{ $t }}</b><span class="block text-xs text-slate-600 mt-0.5">{{ $d }}</span></span></label>
                    @endforeach
                </div>
                <div x-show="formato === 'pdf'" class="mt-4 flex flex-wrap items-center gap-3">
                    <span class="text-xs font-semibold text-slate-700">Hoja A4</span>
                    <div class="sig-segmento" role="group" aria-label="Orientación de la hoja">@foreach(['landscape' => 'Horizontal', 'portrait' => 'Vertical'] as $o => $t)<button type="button" @click="orientacion = '{{ $o }}'" :aria-pressed="(orientacion === '{{ $o }}').toString()">{{ $t }}</button>@endforeach</div>
                    <span class="text-xs font-semibold text-slate-700 sm:ml-3">Tinta</span>
                    <div class="sig-segmento" role="group" aria-label="Tinta del reporte">@foreach(['gris' => 'Blanco y negro', 'color' => 'Color'] as $t => $n)<button type="button" @click="tinta = '{{ $t }}'" :aria-pressed="(tinta === '{{ $t }}').toString()">{{ $n }}</button>@endforeach</div>
                    <input type="hidden" name="tinta" :value="tinta" :disabled="formato !== 'pdf'">
                    <input type="hidden" name="orientacion" :value="orientacion" :disabled="formato !== 'pdf'">
                </div>
            </fieldset>
        </div>

        <aside class="lg:col-span-5 xl:col-span-4 lg:sticky lg:top-20 sig-panel p-5" aria-label="Vista previa">
            <p class="flex items-center justify-between text-sm font-bold text-slate-900">Vista previa<span class="text-xs font-medium text-slate-600" x-text="formato === 'pdf' ? 'A4 ' + (orientacion === 'portrait' ? 'vertical' : 'horizontal') + (tinta === 'color' ? ', color' : ', blanco y negro') : 'CSV'"></span></p>
            <div class="mt-3 grid place-items-center rounded-xl bg-slate-100 p-4 min-h-[15rem]">
                <div class="sig-hoja" :class="orientacion === 'portrait' || formato === 'csv' ? 'aspect-[1/1.35] w-[13rem]' : 'aspect-[1.414] w-full'" aria-hidden="true">
                    <p class="text-2xs font-bold text-slate-900 leading-tight line-clamp-2" x-text="titulo || 'Reporte Gerencial de Cartera PGD'"></p>
                    <span class="block h-0.5 w-full" :class="tono('bg-brand-600')"></span>
                    <span x-show="observaciones.trim()" class="block h-3 rounded-sm border-l-2 border-slate-900 bg-slate-100"></span>
                    <div x-show="tiene('indicadores')" class="grid grid-cols-4 gap-1">@foreach(['border-t-energy-600', 'border-t-rose-700', 'border-t-amber-600', 'border-t-brand-600'] as $c)<span class="h-5 border bg-white" :class="tono('border-slate-300 border-t-2 {{ $c }}', 'border-slate-400')"></span>@endforeach</div>
                    @foreach(['objetivos' => 3, 'detalle' => 5, 'vencidos' => 2, 'riesgos' => 2] as $s => $filas)
                        <div x-show="tiene('{{ $s }}')" class="space-y-[3px]"><span class="block h-1.5" :class="tono('bg-brand-800')"></span>@for($i = 0; $i < $filas; $i++)<span class="block h-1 rounded-sm bg-slate-200"></span>@endfor</div>
                    @endforeach
                </div>
            </div>
            <dl class="mt-4 space-y-2 text-sm" aria-live="polite">
                <div class="flex justify-between gap-3"><dt class="text-slate-600">Proyectos</dt><dd class="font-semibold text-slate-900 tabular-nums" x-text="cantidad"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-600">Fecha de los datos</dt><dd class="font-semibold text-slate-900 tabular-nums text-right" x-text="modo === 'CORTE_COMUN' ? fecha : 'Último reporte'"></dd></div>
                <div class="flex justify-between gap-3"><dt class="text-slate-600">Contenido</dt><dd class="font-semibold text-slate-900 text-right" x-text="secciones.length ? secciones.length + (secciones.length === 1 ? ' parte' : ' partes') : 'Ninguno'"></dd></div>
            </dl>
            <p x-show="cantidad === 0" x-cloak class="mt-3 text-sm font-medium text-amber-800">Ningún proyecto cumple estos filtros.</p>
            <button type="submit" :disabled="!secciones.length || cantidad === 0" class="sig-btn-primary w-full h-11 mt-4 text-sm"><x-icon name="file-down" class="w-5 h-5" /><span x-text="formato === 'pdf' ? 'Generar reporte' : 'Descargar CSV'">Generar reporte</span></button>
        </aside>
    </form>
</div>
@endsection
