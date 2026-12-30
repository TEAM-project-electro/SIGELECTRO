@props(['boton', 'icono' => 'save'])
{{-- Botones de un formulario en ventana: quedan siempre a la vista al pie. --}}
<div class="sig-ventana-pie">
    {{ $slot }}
    <button type="button" data-cerrar class="sig-btn-secondary">Cancelar</button>
    <button type="submit" class="sig-btn-primary"><x-icon :name="$icono" class="w-4 h-4" />{{ $boton }}</button>
</div>
