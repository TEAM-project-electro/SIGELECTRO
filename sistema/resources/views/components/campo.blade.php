@props(['etiqueta', 'para', 'obligatorio' => false, 'ayuda' => null])
<div {{ $attributes }}>
    <label for="{{ $para }}" class="block text-xs font-semibold text-slate-700 mb-1.5">{{ $etiqueta }}@if($obligatorio)<span class="text-rose-600" aria-hidden="true"> *</span>@endif</label>
    {{ $slot }}
    @if($ayuda)<p class="text-2xs text-slate-500 mt-1">{{ $ayuda }}</p>@endif
</div>
