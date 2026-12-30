@props(['icono' => 'inbox', 'texto'])
<div class="w-full flex flex-col items-center gap-3 text-center">
    <x-icon-tile :icon="$icono" size="lg" />
    <p class="text-sm text-slate-600 max-w-sm">{{ $texto }}</p>
    {{ $slot }}
</div>
