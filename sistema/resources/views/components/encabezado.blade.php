@props(['icono', 'titulo'])
{{-- Encabezado de módulo: icono, título, una línea de contexto y las acciones principales siempre arriba. --}}
<div {{ $attributes->merge(['class' => 'flex flex-col lg:flex-row lg:items-center justify-between gap-4']) }}>
    <div class="flex items-center gap-3.5 min-w-0">
        <x-icon-tile :icon="$icono" tono="solido" size="lg" class="max-sm:hidden" />
        <div class="min-w-0">
            <h1 class="sig-titulo">{{ $titulo }}</h1>
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1 text-sm text-slate-600">{{ $slot }}</div>
        </div>
    </div>
    @isset($acciones)
        <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $acciones }}</div>
    @endisset
</div>
