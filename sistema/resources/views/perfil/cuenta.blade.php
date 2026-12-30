@extends('layouts.app')

@section('title', 'Configuración de cuenta')

@section('content')
<div class="max-w-3xl space-y-6">
    <div>
        <h1 class="sig-titulo flex items-center gap-3"><x-icon-tile icon="settings" tono="solido" size="sm" /><span>Configuración de cuenta</span></h1>
        <p class="text-sm text-slate-600 mt-2">Cambie cómo aparece su nombre en los proyectos y reportes, y cómo se ve el sistema en este equipo.</p>
    </div>

    <form method="POST" action="{{ route('perfil.cuenta.update') }}" class="sig-panel p-5 sm:p-6 space-y-5" x-data="{ enviando: false }" @submit="enviando = true">
        @csrf
        @method('PUT')
        <h2 class="!mt-0 text-base font-bold text-slate-900">Datos personales</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            @foreach ([['nombre', 'Nombre completo', 100, 'name'], ['area', 'Área', 80, 'organization-title']] as [$campo, $rotulo, $maximo, $auto])
                <div>
                    <label for="{{ $campo }}" class="block text-sm font-semibold text-slate-700 mb-1.5">{{ $rotulo }}</label>
                    <input id="{{ $campo }}" name="{{ $campo }}" value="{{ old($campo, $usuario->$campo) }}" required maxlength="{{ $maximo }}" autocomplete="{{ $auto }}" class="sig-input"
                           @error($campo) aria-invalid="true" aria-describedby="error-{{ $campo }}" @enderror>
                    @error($campo)<p id="error-{{ $campo }}" class="text-xs font-medium text-rose-700 mt-1.5">{{ $message }}</p>@enderror
                </div>
            @endforeach
            @foreach ([['Usuario', $usuario->usuario], ['Perfil de acceso', $usuario->perfil]] as [$rotulo, $valor])
                <div>
                    <p class="text-sm font-semibold text-slate-700 mb-1.5">{{ $rotulo }}</p>
                    <p class="flex items-center gap-2 h-[42px] text-sm text-slate-700"><x-icon name="lock-keyhole" class="w-4 h-4 text-slate-500" />{{ $valor }}</p>
                </div>
            @endforeach
        </div>
        <p class="text-xs text-slate-600">El usuario y el perfil de acceso solo los cambia el Administrador. Sus cambios quedan en el registro de cambios.</p>
        <div class="flex justify-end">
            <button type="submit" :disabled="enviando" class="sig-btn-primary"><x-icon name="save" class="w-4 h-4" />Guardar cambios</button>
        </div>
    </form>

    <section class="sig-panel p-5 sm:p-6 hidden lg:block" aria-labelledby="titulo-apariencia">
        <h2 id="titulo-apariencia" class="text-base font-bold text-slate-900">Barra lateral</h2>
        <p class="text-sm text-slate-600 mt-1">Se aplica al elegir y se recuerda en este navegador.</p>
        <fieldset class="mt-4 grid grid-cols-2 gap-3">
            <legend class="sr-only">Vista de la barra lateral</legend>
            @foreach ([['completa', 'panel-left-close', 'Completa', 'Iconos con el nombre de cada módulo'], ['mini', 'panel-left-open', 'Solo iconos', 'Más espacio para tablas y gráficos']] as [$valor, $icono, $rotulo, $nota])
                <label class="flex items-start gap-3 rounded-xl border border-slate-300 p-4 cursor-pointer hover:bg-slate-50 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                    <input type="radio" name="preferencia_barra" value="{{ $valor }}" autocomplete="off" class="mt-0.5 text-brand-600 focus:ring-brand-600">
                    <span class="text-sm"><span class="flex items-center gap-2 font-semibold text-slate-900"><x-icon :name="$icono" class="w-4 h-4" />{{ $rotulo }}</span><span class="block text-xs text-slate-600 mt-1">{{ $nota }}</span></span>
                </label>
            @endforeach
        </fieldset>
    </section>

    <section class="sig-panel p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4" aria-labelledby="titulo-seguridad">
        <div>
            <h2 id="titulo-seguridad" class="text-base font-bold text-slate-900">Contraseña</h2>
            <p class="text-sm text-slate-600 mt-1">Debe tener entre 12 y 72 caracteres.</p>
        </div>
        <a href="{{ route('perfil.clave.edit') }}" class="sig-btn-secondary self-start sm:self-auto"><x-icon name="lock-keyhole" class="w-4 h-4" />Cambiar contraseña</a>
    </section>
</div>
@endsection
