@extends(request()->boolean('ventana') ? 'layouts.ventana' : 'layouts.app')

@section('title', $riesgo ? 'Actualizar riesgo' : 'Registrar riesgo o incidencia')

@section('content')
@php
    $niveles = [1 => 'Muy baja', 2 => 'Baja', 3 => 'Media', 4 => 'Alta', 5 => 'Muy alta'];
    $inicial = [
        'tipo' => old('tipo', $riesgo->tipo ?? 'Riesgo'),
        'probabilidad' => (int) old('probabilidad', $riesgo->probabilidad ?? 3),
        'impacto' => (int) old('impacto', $riesgo->impacto ?? 3),
    ];
@endphp
<div class="max-w-2xl mx-auto space-y-6">
    <div data-solo-pagina class="flex items-end justify-between gap-4">
        <h1 class="sig-titulo">{{ $riesgo ? 'Actualizar riesgo' : 'Registrar riesgo o incidencia' }}</h1>
        <a href="{{ $elegido ? route('proyectos.show', $elegido).'#riesgos' : route('riesgos.index') }}" class="sig-btn-secondary shrink-0">Volver</a>
    </div>
    <x-errores />

    <form method="POST" action="{{ $riesgo ? route('riesgos.update', $riesgo->id_riesgo) : route('riesgos.store') }}" data-formulario class="sig-panel p-6 space-y-5"
          x-data="riesgo(@js($inicial), { critica: {{ (float) $parametros['exposicion_critica'] }}, media: {{ (float) $parametros['exposicion_media'] }} })" @submit="enviando = true" @sig-error="enviando = false">
        @csrf
        @if($riesgo) @method('PUT') @endif

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 !mt-0">
            <x-campo etiqueta="Proyecto" para="riesgo-proyecto" obligatorio>
                @if($riesgo)
                    <input id="riesgo-proyecto" value="{{ $elegido->codigo_pgd }} {{ $elegido->nombre }}" disabled class="sig-input !bg-slate-100 text-slate-600">
                @else
                    <select id="riesgo-proyecto" name="id_proyecto" required class="sig-input">
                        <option value="">Seleccione un proyecto</option>
                        @foreach($proyectos as $p)<option value="{{ $p->id_proyecto }}" @selected((int) old('id_proyecto', $elegido?->id_proyecto) === $p->id_proyecto)>{{ $p->codigo_pgd }} {{ \Illuminate\Support\Str::limit($p->nombre, 55) }}</option>@endforeach
                    </select>
                @endif
            </x-campo>
            <x-campo etiqueta="Dueño de la respuesta" para="riesgo-dueno" obligatorio>
                <select id="riesgo-dueno" name="id_responsable" required class="sig-input">
                    @foreach($responsables as $r)<option value="{{ $r->id_responsable }}" @selected((int) old('id_responsable', $riesgo->id_responsable ?? $elegido?->id_responsable) === $r->id_responsable)>{{ $r->nombre }}</option>@endforeach
                </select>
            </x-campo>
        </div>

        <fieldset>
            <legend class="block text-xs font-semibold text-slate-700 mb-1.5">Tipo</legend>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach (['Riesgo' => ['shield-alert', 'ambar', 'Todavía no ocurre, pero podría afectar al proyecto.'], 'Incidencia' => ['zap', 'rojo', 'Ya ocurrió y necesita atención.']] as $tipo => [$icono, $tono, $detalle])
                    <label class="sig-opcion items-center !p-3">
                        <input type="radio" name="tipo" value="{{ $tipo }}" x-model="tipo" class="sr-only" @checked($inicial['tipo'] === $tipo)>
                        <x-icon-tile :icon="$icono" :tono="$tono" />
                        <span class="flex-1"><span class="block text-sm font-bold text-slate-900">{{ $tipo }}</span><span class="block text-xs text-slate-600">{{ $detalle }}</span></span>
                        <x-icon name="circle-check" class="sig-opcion-marca w-5 h-5" />
                    </label>
                @endforeach
            </div>
        </fieldset>

        <x-campo etiqueta="¿Qué puede pasar o qué pasó?" para="riesgo-descripcion" obligatorio>
            <textarea id="riesgo-descripcion" name="descripcion" rows="2" required minlength="5" maxlength="250" class="sig-input" placeholder="Ej.: demora del proveedor en la entrega de equipos">{{ old('descripcion', $riesgo->descripcion ?? '') }}</textarea>
        </x-campo>

        <div class="rounded-xl border border-slate-200 grid grid-cols-1 sm:grid-cols-[1fr_auto] overflow-hidden">
            <div class="p-4 space-y-4">
                <fieldset>
                    <legend class="text-xs font-semibold text-slate-700 mb-1.5">Probabilidad <span class="font-normal text-slate-600" x-text="tipo === 'Incidencia' ? '(una incidencia ya ocurrió: siempre es 5)' : ''"></span></legend>
                    <div class="sig-escala" :class="tipo === 'Incidencia' && 'opacity-50 pointer-events-none'">
                        @foreach ($niveles as $n => $texto)
                            <label><input type="radio" name="probabilidad" value="{{ $n }}" x-model="probabilidad" class="sr-only" required @checked($inicial['probabilidad'] === $n)><span data-n="{{ $n }}"><b>{{ $n }}</b>{{ $texto }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="text-xs font-semibold text-slate-700 mb-1.5">Impacto</legend>
                    <div class="sig-escala">
                        @foreach ([1 => 'Muy bajo', 2 => 'Bajo', 3 => 'Medio', 4 => 'Alto', 5 => 'Muy alto'] as $n => $texto)
                            <label><input type="radio" name="impacto" value="{{ $n }}" x-model="impacto" class="sr-only" required @checked($inicial['impacto'] === $n)><span data-n="{{ $n }}"><b>{{ $n }}</b>{{ $texto }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
            </div>
            <div class="sm:w-40 p-4 grid place-content-center text-center transition-colors duration-200" aria-live="polite"
                 :class="{ 'bg-rose-100 text-rose-900': nivel === 'Crítico', 'bg-amber-100 text-amber-900': nivel === 'Medio', 'bg-energy-100 text-energy-700': nivel === 'Bajo' }">
                <span class="text-xs font-semibold">Exposición</span>
                <span class="text-4xl font-bold tabular-nums leading-tight" x-text="exposicion"></span>
                <span class="text-sm font-bold" x-text="nivel"></span>
            </div>
        </div>

        <x-campo etiqueta="Plan de respuesta" para="riesgo-plan" obligatorio>
            <textarea id="riesgo-plan" name="plan_respuesta" rows="2" required minlength="5" maxlength="300" class="sig-input" placeholder="Ej.: penalidad contractual y proveedor alterno">{{ old('plan_respuesta', $riesgo->plan_respuesta ?? '') }}</textarea>
        </x-campo>

        @if($riesgo)
            <div class="grid grid-cols-1 sm:grid-cols-[12rem_1fr] gap-4">
                <x-campo etiqueta="Estado" para="riesgo-estado" obligatorio>
                    <select id="riesgo-estado" name="estado" class="sig-input">@foreach (['Abierto', 'En tratamiento', 'Cerrado'] as $e)<option @selected(old('estado', $riesgo->estado) === $e)>{{ $e }}</option>@endforeach</select>
                </x-campo>
                <x-campo etiqueta="Motivo del cambio" para="riesgo-motivo" obligatorio>
                    <input id="riesgo-motivo" name="motivo" value="{{ old('motivo') }}" required minlength="5" maxlength="200" class="sig-input" placeholder="Queda en el registro de cambios">
                </x-campo>
            </div>
        @endif

        <div class="sig-form-pie">
            <a href="{{ route('riesgos.index') }}" data-cerrar class="sig-btn-secondary">Cancelar</a>
            <button type="submit" :disabled="enviando" class="sig-btn-primary"><x-icon name="save" class="w-4 h-4" />{{ $riesgo ? 'Guardar cambios' : 'Registrar' }}</button>
        </div>
    </form>
</div>
@endsection
