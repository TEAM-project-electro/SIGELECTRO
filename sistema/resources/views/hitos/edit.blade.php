@extends(request()->boolean('ventana') ? 'layouts.ventana' : 'layouts.app')

@section('title', 'Editar hito')

@section('content')
<div class="max-w-xl mx-auto space-y-6" x-data="{ enviando: false }">
    <div class="flex items-end justify-between gap-4" data-solo-pagina>
        <div class="min-w-0">
            <h1 class="sig-titulo flex items-center gap-3"><x-icon-tile icon="flag" tono="solido" size="sm" /><span>Editar hito</span></h1>
            <p class="text-sm text-slate-600 mt-1 truncate">
                <span translate="no" class="tabular-nums font-semibold text-brand-800">PGD {{ $proyecto->codigo_pgd }}</span> {{ $proyecto->nombre }}
            </p>
        </div>
        <a href="{{ route('proyectos.show', $proyecto) }}" class="sig-btn-secondary shrink-0">Volver</a>
    </div>

    @if ($errors->any())
        <x-alert type="error">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <form method="POST" action="{{ route('hitos.update', $hito) }}" @submit="enviando = true" @sig-error="enviando = false"
          data-formulario data-exito="Los cambios del hito se guardaron." class="sig-panel p-6 space-y-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="revision_esperada" value="{{ old('revision_esperada', \Illuminate\Support\Facades\DB::table('control_revision')->where('id', 1)->value('version')) }}">

        <div>
            <label for="descripcion" class="block text-xs font-semibold text-slate-700 mb-1.5">Descripción del hito</label>
            <input type="text" name="descripcion" id="descripcion" value="{{ old('descripcion', $hito->descripcion) }}" required maxlength="150" autocomplete="off"
                   class="sig-input">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="fecha_prevista" class="block text-xs font-semibold text-slate-700 mb-1.5">Fecha prevista</label>
                @php $bloquearFechaLb = $hito->en_linea_base && !Auth::user()->esAdmin(); @endphp
                <input type="date" name="fecha_prevista" id="fecha_prevista"
                       value="{{ old('fecha_prevista', $hito->fecha_prevista instanceof \DateTimeInterface ? $hito->fecha_prevista->format('Y-m-d') : $hito->fecha_prevista) }}"
                       required @if($bloquearFechaLb) readonly @endif
                       class="sig-input tabular-nums {{ $bloquearFechaLb ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : '' }}">
                @if($bloquearFechaLb)
                    <p class="text-2xs text-slate-500 mt-1">La fecha prevista de línea base solo puede ser reprogramada por un Administrador.</p>
                @endif
            </div>
            <div>
                <label for="fecha_cierre" class="block text-xs font-semibold text-slate-700 mb-1.5">Fecha de cierre</label>
                <input type="date" name="fecha_cierre" id="fecha_cierre"
                       value="{{ old('fecha_cierre', $hito->fecha_cierre instanceof \DateTimeInterface ? $hito->fecha_cierre->format('Y-m-d') : $hito->fecha_cierre) }}"
                       class="sig-input tabular-nums">
            </div>
        </div>

        <div>
            <label for="evidencia" class="block text-xs font-semibold text-slate-700 mb-1.5">Evidencia o documento de referencia</label>
            <input type="text" name="evidencia" id="evidencia" value="{{ old('evidencia', $hito->evidencia) }}" maxlength="200" autocomplete="off"
                   class="sig-input">
        </div>

        <div>
            @if(Auth::user()->esAdmin())
                <input type="hidden" name="en_linea_base" value="0">
                <label for="en_linea_base" class="inline-flex items-center gap-2.5 text-xs font-medium text-slate-700 cursor-pointer select-none">
                    <input id="en_linea_base" type="checkbox" name="en_linea_base" value="1" @checked(old('en_linea_base', $hito->en_linea_base))
                           class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                    <span>Forma parte de la línea base del proyecto</span>
                </label>
            @else
                {{-- Un control deshabilitado no se envía: se conserva el valor vigente. --}}
                <input type="hidden" name="en_linea_base" value="{{ $hito->en_linea_base ? 1 : 0 }}">
                <label for="en_linea_base" class="inline-flex items-center gap-2.5 text-xs font-medium text-slate-500 select-none">
                    <input id="en_linea_base" type="checkbox" disabled @checked($hito->en_linea_base)
                           class="rounded border-slate-300 text-slate-500 bg-slate-100 cursor-not-allowed">
                    <span>Forma parte de la línea base del proyecto</span>
                </label>
                <p class="text-2xs text-slate-500 mt-1">Solo un Administrador puede incorporar o retirar hitos de la línea base.</p>
            @endif
        </div>

        <div>
            <label for="motivo_cambio" class="block text-xs font-semibold text-slate-700 mb-1.5">Motivo del cambio</label>
            <input type="text" name="motivo_cambio" id="motivo_cambio" value="{{ old('motivo_cambio') }}" maxlength="200" autocomplete="off"
                   placeholder="Obligatorio si cambia la línea base o su fecha prevista (5 a 200 caracteres)…"
                   class="sig-input">
        </div>

        <div class="sig-form-pie">
            <a href="{{ route('proyectos.show', $proyecto) }}" data-cerrar class="sig-btn-secondary">Cancelar</a>
            <button type="submit" :disabled="enviando" class="sig-btn-primary">
                <span x-text="enviando ? 'Guardando…' : 'Guardar cambios'">Guardar cambios</span>
            </button>
        </div>
    </form>
</div>
@endsection
