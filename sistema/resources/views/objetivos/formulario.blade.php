{{-- Alta y edición de un objetivo, dentro de su ventana. --}}
@php $id = $objetivo->id_objetivo ?? 'nuevo'; @endphp
<form method="POST" action="{{ $objetivo ? route('objetivos.update', $objetivo) : route('objetivos.store') }}" class="space-y-4" data-exito="{{ $objetivo ? 'Objetivo actualizado.' : 'Objetivo registrado.' }}">
    @csrf
    @if($objetivo) @method('PUT') @endif
    <x-campo etiqueta="Código" :para="'codigo-'.$id" obligatorio class="!mt-0"><input id="codigo-{{ $id }}" name="codigo" value="{{ $objetivo->codigo ?? '' }}" required maxlength="10" placeholder="Ej.: OGD 07" spellcheck="false" autocomplete="off" class="sig-input tabular-nums"></x-campo>
    <x-campo etiqueta="Descripción" :para="'descripcion-'.$id" obligatorio ayuda="Como figura en el Plan de Gobierno Digital, hasta 200 caracteres."><textarea id="descripcion-{{ $id }}" name="descripcion" rows="4" required maxlength="200" class="sig-input">{{ $objetivo->descripcion ?? '' }}</textarea></x-campo>
    <x-pie-ventana :boton="$objetivo ? 'Guardar cambios' : 'Registrar objetivo'" />
</form>
