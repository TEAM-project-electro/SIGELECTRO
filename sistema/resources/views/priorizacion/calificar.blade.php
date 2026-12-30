@extends(request()->boolean('ventana') ? 'layouts.ventana' : 'layouts.app')

@section('title', 'Calificar el proyecto '.$proyecto->codigo_pgd)

@section('content')
@php
    $grupos = ['Estratégico' => ['landmark', '#1672c2'], 'Servicio eléctrico' => ['zap', '#b45309'], 'Económico' => ['coins', '#0b7a85'], 'Ejecución' => ['list-checks', '#7c4dcb']];
    $previas = $fila['evaluaciones'] ?? collect();
    $datos = [
        'criterios' => $vigentes->map(fn ($c) => ['id' => $c->id_criterio, 'grupo' => $c->grupo, 'peso' => (float) $c->peso])->values(),
        'puntajes' => (object) $vigentes->mapWithKeys(fn ($c) => [$c->id_criterio => (int) old('puntajes.'.$c->id_criterio, $previas->get($c->id_criterio)->puntaje ?? 0)])->all(),
        'sustentos' => (object) $vigentes->mapWithKeys(fn ($c) => [$c->id_criterio => (string) old('sustentos.'.$c->id_criterio, $previas->get($c->id_criterio)->sustento ?? '')])->all(),
    ];
    $escala = [1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Medio', 4 => 'Alto', 5 => 'Muy alto'];
@endphp
<div class="max-w-3xl mx-auto space-y-6">
    <div data-solo-pagina class="flex items-end justify-between gap-4">
        <h1 class="sig-titulo">Calificar el proyecto {{ $proyecto->codigo_pgd }}</h1>
        <a href="{{ route('priorizacion.index') }}" class="sig-btn-secondary shrink-0">Volver</a>
    </div>
    <x-errores />

    <form method="POST" action="{{ route('priorizacion.evaluar', $proyecto) }}" data-formulario class="sig-panel p-6" x-data="calificacion(@js($datos))" @submit="enviando = true" @sig-error="enviando = false">
        @csrf
        <div class="flex items-center gap-4 rounded-xl bg-brand-900 text-white p-4 !mt-0">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-semibold leading-snug">{{ $proyecto->nombre }}</p>
                <div class="flex items-center gap-3 mt-2.5">
                    <div class="h-2 flex-1 rounded-full bg-white/20 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full bg-energy-500 transition-[width] duration-300" :style="`width:${completos / total * 100}%`"></div></div>
                    <span class="text-xs tabular-nums whitespace-nowrap" aria-live="polite"><span x-text="completos">0</span> de {{ $vigentes->count() }} criterios</span>
                </div>
            </div>
            <div class="text-center shrink-0 w-24 border-l border-white/20 pl-4" aria-live="polite">
                <p class="text-3xl font-bold tabular-nums leading-none" x-text="puntaje === null ? '–' : puntaje.toFixed(1)">–</p>
                <p class="text-xs text-brand-100 mt-1">puntaje de 100</p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 mt-4" aria-label="Grupos de criterios">
            @foreach ($vigentes->pluck('grupo')->unique() as $g)
                <button type="button" @click="grupo = @js($g)" :aria-pressed="(grupo === @js($g)).toString()" class="sig-paso-grupo" style="--tono: {{ $grupos[$g][1] ?? '#1672c2' }}">
                    <x-icon :name="$grupos[$g][0] ?? 'star'" class="w-5 h-5" />
                    <span class="min-w-0 text-left"><span class="block text-xs font-bold leading-tight">{{ $g }}</span><span class="block text-2xs tabular-nums opacity-80" x-text="avance(@js($g))"></span></span>
                </button>
            @endforeach
        </div>

        <div class="mt-4 space-y-3">
            @foreach ($vigentes as $c)
                @php $previa = $previas->get($c->id_criterio); @endphp
                <fieldset x-show="grupo === @js($c->grupo)" class="rounded-xl border border-slate-200 p-4 min-w-0">
                    <legend class="sr-only">{{ $c->nombre }}</legend>
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold text-slate-900">{{ $c->nombre }}</p>
                            <p class="text-xs text-slate-600">{{ $c->descripcion }}</p>
                        </div>
                        <span x-show="hecho({ id: {{ $c->id_criterio }} })" class="text-energy-600" title="Criterio completo"><x-icon name="circle-check" class="w-5 h-5" label="Criterio completo" /></span>
                    </div>
                    <div class="sig-escala sig-escala-valor mt-3">
                        @foreach ($escala as $n => $texto)
                            <label><input type="radio" class="sr-only" name="puntajes[{{ $c->id_criterio }}]" value="{{ $n }}" required x-model="puntajes[{{ $c->id_criterio }}]" @checked((int) old('puntajes.'.$c->id_criterio, $previa->puntaje ?? 0) === $n)><span data-n="{{ $n }}"><b>{{ $n }}</b>{{ $texto }}</span></label>
                        @endforeach
                    </div>
                    <label for="sustento-{{ $c->id_criterio }}" class="block text-xs font-semibold text-slate-700 mt-3 mb-1.5">Sustento (documento, dato o acuerdo)</label>
                    <input id="sustento-{{ $c->id_criterio }}" type="text" name="sustentos[{{ $c->id_criterio }}]" required minlength="10" maxlength="300" x-model="sustentos[{{ $c->id_criterio }}]"
                           value="{{ old('sustentos.'.$c->id_criterio, $previa->sustento ?? '') }}" placeholder="Al menos 10 caracteres" class="sig-input">
                    @if ($previa)<p class="text-2xs text-slate-500 mt-1.5">Última calificación: {{ $previa->evaluador }}, {{ $previa->fecha_hora }}</p>@endif
                </fieldset>
            @endforeach
        </div>

        <div class="sig-form-pie mt-5">
            <button type="button" x-show="grupos.indexOf(grupo) > 0" @click="pasar(-1)" class="sig-btn-secondary mr-auto"><x-icon name="arrow-left" class="w-4 h-4" />Anterior</button>
            <a href="{{ route('priorizacion.index') }}" data-cerrar class="sig-btn-secondary">Cancelar</a>
            <button type="button" x-show="!esUltimo" @click="pasar(1)" class="sig-btn-secondary !text-brand-700 !border-brand-300">Siguiente grupo<x-icon name="arrow-right" class="w-4 h-4" /></button>
            <button type="submit" x-show="esUltimo || completos === total" @click="revisar($event)" :disabled="enviando" class="sig-btn-primary"><x-icon name="save" class="w-4 h-4" />Guardar calificación</button>
        </div>
    </form>
</div>
@endsection
