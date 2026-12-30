@props(['estado', 'retraso' => false])
{{-- El retraso se muestra junto al estado: un proyecto en curso con hitos vencidos no debe verse como al día. --}}
@php
    [$variante, $icono] = match (true) {
        $estado === 'Cerrado' => ['neutral', 'lock-keyhole'],
        $estado === 'Pendiente' => ['warning', 'circle-pause'],
        default => ['primary', 'circle-dot'],
    };
@endphp
<span class="inline-flex flex-wrap items-center gap-1.5">
    <x-badge :variant="$variante" :icon="$icono">{{ $estado }}</x-badge>
    @if($retraso && $estado !== 'Cerrado')<x-badge variant="danger" icon="clock-alert">Con retraso</x-badge>@endif
</span>
