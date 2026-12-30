@props(['name', 'label' => null])
{{-- Icono de trazo único (config/iconos.php). Es decorativo salvo que se indique label. --}}
<svg {{ $attributes->merge(['class' => 'shrink-0 '.($attributes->has('class') ? '' : 'w-5 h-5')]) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"
     @if($label) role="img" aria-label="{{ $label }}" @else aria-hidden="true" @endif>{!! config('iconos.'.$name) !!}</svg>
