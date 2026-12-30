@props(['icono', 'texto', 'tono' => 'neutro', 'href' => null])
{{-- Acción de una fila: solo el icono, con rótulo visible al apuntar y nombre para lectores de pantalla. --}}
@php
    $tonos = [
        'neutro' => 'text-slate-600 hover:text-slate-900 hover:bg-slate-100',
        'azul' => 'text-brand-600 hover:text-brand-800 hover:bg-brand-50',
        'ambar' => 'text-amber-700 hover:text-amber-900 hover:bg-amber-50',
        'verde' => 'text-energy-700 hover:bg-energy-50',
        'rojo' => 'text-rose-700 hover:text-rose-800 hover:bg-rose-50',
    ];
    $clase = 'inline-grid place-items-center w-9 h-9 rounded-lg transition-colors duration-150 '.$tonos[$tono];
@endphp
@if($href)
    <a href="{{ $href }}" data-rotulo="{{ $texto }}" aria-label="{{ $texto }}" {{ $attributes->merge(['class' => $clase]) }}><x-icon :name="$icono" class="w-[18px] h-[18px]" /></a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $clase]) }} data-rotulo="{{ $texto }}" aria-label="{{ $texto }}"><x-icon :name="$icono" class="w-[18px] h-[18px]" /></button>
@endif
