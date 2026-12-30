@props(['id', 'etiqueta', 'autocomplete' => 'new-password', 'ayuda' => null, 'enlace' => null, 'textoEnlace' => null])
{{-- Contraseña con botón de ojo para ver lo escrito y aviso de mayúsculas activadas. --}}
<div x-data="{ ver: false, mayusculas: false }">
    <label for="{{ $id }}" class="block text-sm font-semibold text-slate-800 mb-1.5">{{ $etiqueta }}</label>
    <div class="relative">
        <x-icon name="lock-keyhole" class="w-5 h-5 text-slate-500 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
        <input id="{{ $id }}" name="{{ $id }}" type="password" :type="ver ? 'text' : 'password'" autocomplete="{{ $autocomplete }}" required spellcheck="false" autocapitalize="none"
               @keyup="mayusculas = $event.getModifierState?.('CapsLock') ?? false" @blur="mayusculas = false"
               {{ $attributes->merge(['class' => 'sig-input h-12 pl-11 pr-12 rounded-xl text-base sm:text-sm']) }}>
        <button type="button" @click="ver = !ver" aria-label="Ver la contraseña" :aria-label="ver ? 'Ocultar la contraseña' : 'Ver la contraseña'" :title="ver ? 'Ocultar la contraseña' : 'Ver la contraseña'" aria-controls="{{ $id }}"
                class="absolute right-1 top-1 grid place-items-center w-10 h-10 rounded-lg text-slate-500 hover:text-brand-700 hover:bg-brand-50 transition-colors duration-150">
            <span x-show="!ver"><x-icon name="eye" class="w-5 h-5" /></span>
            <span x-show="ver" x-cloak><x-icon name="eye-off" class="w-5 h-5" /></span>
        </button>
    </div>
    <p x-show="mayusculas" x-cloak role="status" class="flex items-center gap-1.5 text-xs font-medium text-amber-800 mt-1.5"><x-icon name="triangle-alert" class="w-4 h-4" />Mayúsculas activadas</p>
    @if($ayuda)<p class="text-xs text-slate-600 mt-1.5">{{ $ayuda }}</p>@endif
</div>
