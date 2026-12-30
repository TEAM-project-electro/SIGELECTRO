@props(['icon', 'tono' => 'azul', 'size' => 'md'])
@php
    $tonos = [
        'azul' => 'bg-brand-50 text-brand-600',
        'ambar' => 'bg-amber-50 text-amber-700',
        'violeta' => 'bg-violet-50 text-violet-700',
        'turquesa' => 'bg-cyan-50 text-cyan-700',
        'verde' => 'bg-energy-50 text-energy-700',
        'rojo' => 'bg-rose-50 text-rose-700',
        'solido' => 'bg-brand-600 text-white',
    ];
    [$caja, $trazo] = ['sm' => ['w-9 h-9 rounded-lg', 'w-[18px] h-[18px]'], 'md' => ['w-10 h-10 rounded-xl', 'w-5 h-5'], 'lg' => ['w-12 h-12 sm:w-14 sm:h-14 rounded-2xl', 'w-6 h-6 sm:w-7 sm:h-7']][$size];
@endphp
<span {{ $attributes->merge(['class' => "inline-grid place-items-center shrink-0 $caja {$tonos[$tono]}"]) }} aria-hidden="true"><x-icon :name="$icon" :class="$trazo" /></span>
