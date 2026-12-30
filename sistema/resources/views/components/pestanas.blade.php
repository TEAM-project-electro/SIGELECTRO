@props(['items', 'etiqueta'])
{{-- Pestañas. Va dentro de x-data="fichaPestanas(claves, id)". Cada elemento: clave => [texto, icono, contador|null]. --}}
<div {{ $attributes->merge(['class' => 'sig-panel px-2 sm:px-3']) }}>
    <div class="relative flex overflow-x-auto" role="tablist" aria-label="{{ $etiqueta }}" @keydown.arrow-right.prevent="mover(1)" @keydown.arrow-left.prevent="mover(-1)">
        @foreach($items as $clave => [$texto, $icono, $n])
            <button type="button" role="tab" id="tab-{{ $clave }}" aria-controls="panel-{{ $clave }}" @click="elegir('{{ $clave }}')"
                    :aria-selected="(pestana === '{{ $clave }}').toString()" :tabindex="pestana === '{{ $clave }}' ? 0 : -1"
                    :class="pestana === '{{ $clave }}' ? 'border-brand-600 text-brand-700' : 'border-transparent text-slate-600 hover:text-slate-900'"
                    x-effect="if (pestana === '{{ $clave }}') $nextTick(() => $el.parentElement.scrollTo({ left: $el.offsetLeft - 56 }))"
                    class="flex items-center gap-1.5 h-[52px] px-2.5 text-sm font-semibold whitespace-nowrap border-b-[3px] transition-colors focus-visible:-outline-offset-2">
                <x-icon :name="$icono" class="w-[18px] h-[18px]" />{{ $texto }}
                @if($n)<span class="rounded-md bg-slate-100 px-1.5 text-xs text-slate-700 tabular-nums">{{ $n }}</span>@endif
            </button>
        @endforeach
    </div>
</div>
