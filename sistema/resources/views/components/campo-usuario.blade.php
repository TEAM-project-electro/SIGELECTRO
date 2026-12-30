@props(['sinAutocompletar' => false])
<div>
    <label for="usuario" class="block text-sm font-semibold text-slate-800 mb-1.5">Usuario</label>
    <div class="relative">
        <x-icon name="user-round" class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input id="usuario" name="usuario" type="text" autocomplete="{{ $sinAutocompletar ? 'off' : 'username' }}" spellcheck="false" autocapitalize="none" required maxlength="50" value="{{ old('usuario') }}"
               @if($sinAutocompletar && !old('usuario')) readonly onfocus="this.removeAttribute('readonly')" @endif
               @error('usuario') aria-invalid="true" aria-describedby="aviso-acceso" @enderror
               placeholder="Escriba su usuario" class="sig-input h-12 pl-11 rounded-xl text-base sm:text-sm">
    </div>
</div>
