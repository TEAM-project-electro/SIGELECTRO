{{-- Alta y edición de un usuario, dentro de su ventana. --}}
@php
    $id = $usr->id_responsable ?? 'nuevo';
    $alcances = ['Administrador' => 'Gestiona todo el sistema', 'Responsable' => 'Actualiza sus proyectos', 'Consulta' => 'Solo mira la información'];
@endphp
<form method="POST" action="{{ $usr ? route('usuarios.update', $usr) : route('usuarios.store') }}" class="space-y-4" data-exito="{{ $usr ? 'Usuario actualizado.' : 'Usuario creado.' }}">
    @csrf
    @if($usr) @method('PUT') @endif
    <fieldset class="!mt-0">
        <legend class="text-xs font-semibold text-slate-700 mb-1.5">Perfil</legend>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
            @foreach($alcances as $perfil => $alcance)
                @php [$ico] = \App\Support\Presentacion::perfil($perfil); @endphp
                <label class="sig-opcion"><input type="radio" name="perfil" value="{{ $perfil }}" class="sr-only" required @checked(($usr->perfil ?? 'Responsable') === $perfil)><x-icon :name="$ico" class="w-5 h-5 text-brand-600" /><span class="min-w-0"><b class="block text-sm text-slate-900">{{ $perfil }}</b><span class="block text-xs text-slate-600">{{ $alcance }}</span></span></label>
            @endforeach
        </div>
    </fieldset>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <x-campo etiqueta="Nombre completo" :para="'nombre-'.$id" obligatorio><input id="nombre-{{ $id }}" name="nombre" value="{{ $usr->nombre ?? '' }}" required maxlength="100" autocomplete="off" class="sig-input"></x-campo>
        <x-campo etiqueta="Área" :para="'area-'.$id" obligatorio><input id="area-{{ $id }}" name="area" value="{{ $usr->area ?? '' }}" required maxlength="80" autocomplete="off" class="sig-input"></x-campo>
        <x-campo etiqueta="Usuario para ingresar" :para="'usuario-'.$id" obligatorio><input id="usuario-{{ $id }}" name="usuario" value="{{ $usr->usuario ?? '' }}" required maxlength="30" spellcheck="false" autocomplete="off" class="sig-input"></x-campo>
        <x-campo :etiqueta="$usr ? 'Nueva contraseña (opcional)' : 'Contraseña'" :para="'clave-'.$id" :obligatorio="!$usr" :ayuda="$usr ? 'Vacía, conserva la actual.' : 'Al menos 10 caracteres.'"><input id="clave-{{ $id }}" name="clave" type="password" minlength="10" maxlength="128" @required(!$usr) autocomplete="new-password" class="sig-input"></x-campo>
    </div>
    <input type="hidden" name="activo" value="{{ $usr ? (int) $usr->activo : 1 }}">
    <x-campo etiqueta="Motivo (opcional)" :para="'motivo-'.$id" ayuda="Queda en el registro de cambios."><input id="motivo-{{ $id }}" name="motivo_cambio" maxlength="200" autocomplete="off" class="sig-input"></x-campo>
    <x-pie-ventana :boton="$usr ? 'Guardar cambios' : 'Crear usuario'" />
</form>
