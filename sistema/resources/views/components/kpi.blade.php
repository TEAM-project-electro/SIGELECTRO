@props(['icono', 'titulo', 'valor', 'nota' => null, 'tono' => 'azul', 'parte' => null, 'href' => null, 'ayuda' => null])
{{-- Indicador del tablero: franja de color, icono, cifra grande y, si aplica, barra de proporción. --}}
@php
    $etiqueta = $href ? 'a' : 'div';
    $color = ['azul' => '#1672c2', 'ambar' => '#d97706', 'violeta' => '#7c4dcb', 'turquesa' => '#0e93a0', 'verde' => '#2d8821', 'rojo' => '#e11d48'][$tono];
@endphp
<{{ $etiqueta }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'sig-panel relative overflow-hidden p-3 pl-4 sm:p-4 sm:pl-5 flex flex-col min-w-0 '.($href ? 'hover:border-brand-400 transition-colors' : '')]) }}>
    <span class="absolute inset-y-0 left-0 w-1.5" style="background: {{ $color }}" aria-hidden="true"></span>
    <div class="flex items-start justify-between gap-1.5 sm:gap-3">
        <p class="text-sm font-semibold text-slate-700 leading-snug">{{ $titulo }}</p>
        <x-icon-tile :icon="$icono" :tono="$tono" size="sm" />
    </div>
    <p class="text-xl sm:text-2xl font-bold tracking-tight tabular-nums leading-tight {{ $tono === 'rojo' ? 'text-rose-700' : 'text-slate-900' }}">{{ $valor }}</p>
    @if($parte !== null)<div class="h-1.5 mt-2 rounded-full bg-slate-200 overflow-hidden" aria-hidden="true"><div class="h-full rounded-full sig-medidor" style="width: {{ min(100, max(0, $parte)) }}%; background: {{ $color }}"></div></div>@endif
    @if($nota)<p class="text-xs text-slate-600 mt-auto pt-1.5 tabular-nums" @if($ayuda) title="{{ $ayuda }}" @endif>{{ $nota }}</p>@endif
</{{ $etiqueta }}>
