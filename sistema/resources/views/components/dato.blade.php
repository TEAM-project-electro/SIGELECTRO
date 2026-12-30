@props(['icono', 'titulo', 'valor', 'nota' => null, 'tono' => 'azul', 'alerta' => false, 'href' => null, 'activo' => false])
{{-- Tarjeta compacta: icono a la izquierda, cifra y nota. Con href filtra o lleva al detalle. --}}
@php $etiqueta = $href ? 'a' : 'div'; @endphp
<{{ $etiqueta }} @if($href) href="{{ $href }}" @if($activo) aria-current="true" @endif @endif {{ $attributes->merge(['class' => 'sig-panel p-4 flex items-center gap-3.5 min-w-0 '.($href ? 'hover:border-brand-400 transition-colors ' : '').($activo ? '!border-brand-600 ring-1 ring-brand-600' : '')]) }}>
    <x-icon-tile :icon="$icono" :tono="$tono" size="lg" class="!w-12 !h-12 !rounded-xl" />
    <div class="min-w-0">
        <p class="text-xs font-medium text-slate-600">{{ $titulo }}</p>
        <p class="text-xl font-bold tracking-tight tabular-nums leading-tight {{ $alerta ? 'text-rose-700' : 'text-slate-900' }}">{{ $valor }}</p>
        @if($nota)<p class="text-xs text-slate-600 mt-0.5 line-clamp-2">{{ $nota }}</p>@endif
    </div>
</{{ $etiqueta }}>
