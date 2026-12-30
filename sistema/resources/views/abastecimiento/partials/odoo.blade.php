{{-- Comparación entre Odoo y lo registrado. Nada se guarda hasta confirmar. --}}
@php
    $porGuardar = $odoo['resumen']['nueva'] + $odoo['resumen']['actualizacion'];
    $estados = ['error' => ['Por corregir', 'danger', 'circle-alert'], 'nueva' => ['Nueva', 'success', 'circle-plus'], 'actualizacion' => ['Con cambios', 'primary', 'square-pen'], 'sin_cambios' => ['Al día', 'neutral', 'check']];
    $filas = collect($odoo['filas'])->sortBy(fn ($f) => array_search($f['estado_validacion'], array_keys($estados)));
@endphp
@if($cambioEnOdoo)
    <x-alert type="warning" title="Odoo cambió mientras usted revisaba">No se guardó nada. Revise la lista actualizada y confirme otra vez.</x-alert>
@endif
@if($odoo['avisos'])
    <x-alert type="warning" title="Compras que ya no coinciden con Odoo">@foreach($odoo['avisos'] as $aviso)<p>{{ $aviso }}</p>@endforeach</x-alert>
@endif
<section class="sig-panel overflow-hidden" aria-labelledby="titulo-odoo">
    <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 id="titulo-odoo" class="text-base font-bold text-slate-900">{{ $porGuardar ? 'Revise antes de guardar' : 'No hay cambios por guardar' }}</h2>
            <div class="flex flex-wrap gap-2 mt-2">
                @foreach($estados as $clave => [$texto, $variante, $icono])
                    @if($odoo['resumen'][$clave])<x-badge :variant="$variante" :icon="$icono">{{ $texto }}: {{ $odoo['resumen'][$clave] }}</x-badge>@endif
                @endforeach
            </div>
        </div>
        @if($porGuardar)
            <form method="POST" action="{{ route('abastecimiento.sincronizar.confirmar') }}">
                @csrf
                @if($proyecto)<input type="hidden" name="id_proyecto" value="{{ $proyecto->id_proyecto }}">@endif
                <input type="hidden" name="huella" value="{{ $odoo['huella'] }}">
                <button type="submit" class="sig-btn-primary h-11 px-5 text-sm"><x-icon name="save" class="w-4 h-4" />Guardar {{ $porGuardar }} {{ $porGuardar === 1 ? 'compra' : 'compras' }}</button>
            </form>
        @endif
    </div>
    <div class="overflow-x-auto">
        <table class="sig-tabla">
            <thead><tr><th>Orden y producto</th><th>Estado</th><th>Proyecto</th><th class="text-right">Recibida</th><th class="text-right">Total (S/)</th><th>Detalle</th></tr></thead>
            <tbody>
            @forelse($filas as $f)
                @php [$texto, $variante, $icono] = $estados[$f['estado_validacion']]; @endphp
                <tr>
                    <td class="sig-celda-principal"><p class="font-semibold text-slate-900">{{ $f['producto'] }}</p><p class="text-xs text-slate-600">{{ $f['orden_compra'] }}, {{ $f['proveedor'] }}</p></td>
                    <td data-etiqueta="Estado"><x-badge :variant="$variante" :icon="$icono">{{ $texto }}</x-badge></td>
                    <td data-etiqueta="Proyecto">@if($f['id_proyecto'])<span class="font-semibold text-slate-900" title="{{ $f['nombre_proyecto'] }}">PGD {{ $f['codigo_pgd'] }}</span>@else<span class="text-slate-600 whitespace-nowrap">Sin asignar</span>@endif</td>
                    <td data-etiqueta="Recibida" class="text-right tabular-nums whitespace-nowrap">{{ number_format($f['cantidad_recibida'], 2) }} de {{ number_format($f['cantidad_comprada'], 2) }}</td>
                    <td data-etiqueta="Total (S/)" class="text-right tabular-nums font-semibold">{{ $f['importe_total'] !== null ? number_format($f['importe_total'], 2) : 'Sin dato' }}</td>
                    <td data-etiqueta="Detalle" class="text-xs md:max-w-xs">
                        @foreach($f['errores'] as $e)<p class="font-semibold text-rose-800">{{ $e }}</p>@endforeach
                        @foreach($f['cambios'] as $c)<p class="text-slate-700">{{ $c }}</p>@endforeach
                        @if($f['nota'])<p class="text-amber-800">{{ $f['nota'] }}</p>@endif
                        @if(! $f['errores'] && ! $f['cambios'] && ! $f['nota'])<span class="text-slate-600">Sin observaciones</span>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="!py-12"><x-vacio icono="shopping-cart" texto="Odoo no tiene órdenes de compra confirmadas." /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
