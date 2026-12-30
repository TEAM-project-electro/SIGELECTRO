@props(['titulo', 'valor', 'icono', 'tono' => 'azul', 'alerta' => false])
{{-- Tarjeta de indicador: icono y nombre, cifra, y detalle o barra (slot). --}}
<div {{ $attributes->merge(['class' => 'sig-panel p-3.5 sm:p-5 flex flex-col gap-2 sm:gap-3 min-w-0 '.($alerta ? 'border-rose-200' : '')]) }}>
    <div class="flex items-center gap-2 sm:gap-3">
        <x-icon-tile :icon="$icono" :tono="$tono" />
        <p class="text-sm font-semibold text-slate-700 leading-snug">{{ $titulo }}</p>
    </div>
    <p class="text-lg sm:text-2xl 2xl:text-3xl font-bold tracking-tight tabular-nums {{ $alerta ? 'text-rose-700' : 'text-slate-900' }}">{{ $valor }}</p>
    <div class="mt-auto text-xs text-slate-600 tabular-nums space-y-2">{{ $slot }}</div>
</div>
