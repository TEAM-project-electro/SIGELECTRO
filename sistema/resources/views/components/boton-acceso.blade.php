@props(['texto', 'espera', 'icono'])
<button type="submit" :disabled="enviando" class="w-full h-12 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 text-base font-semibold text-white hover:bg-brand-700 active:bg-brand-800 transition-colors duration-150 disabled:opacity-70">
    <span x-text="enviando ? @js($espera) : @js($texto)">{{ $texto }}</span>
    <span x-show="!enviando"><x-icon :name="$icono" class="w-5 h-5" /></span>
</button>
