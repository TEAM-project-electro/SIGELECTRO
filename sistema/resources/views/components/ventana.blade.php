@props(['id', 'titulo', 'icono' => null, 'tono' => 'azul', 'descripcion' => null, 'ancho' => 'md', 'abierta' => false])
{{-- Ventana emergente. Se abre con data-abrir="id" y se cierra con data-cerrar, Escape o un clic fuera. --}}
<dialog id="{{ $id }}" class="sig-ventana sig-ventana-{{ $ancho }}" aria-labelledby="{{ $id }}-titulo" @if($abierta) data-abierta @endif>
    <div class="sig-ventana-caja">
        <header class="sig-ventana-cabecera">
            @if($icono)<x-icon-tile :icon="$icono" :tono="$tono" />@endif
            <div class="min-w-0 flex-1">
                <h2 id="{{ $id }}-titulo" class="text-lg font-bold text-slate-900 leading-snug" data-titulo>{{ $titulo }}</h2>
                @if($descripcion)<p class="text-xs text-slate-600 mt-0.5">{{ $descripcion }}</p>@endif
            </div>
            <button type="button" data-cerrar class="sig-ventana-cerrar" aria-label="Cerrar ventana"><x-icon name="x" class="w-5 h-5" /></button>
        </header>
        <div class="sig-ventana-cuerpo">{{ $slot }}</div>
    </div>
</dialog>
