@extends('layouts.acceso')

@section('title', 'Nueva contraseña')

@section('formulario')
    <h1 class="text-[28px] leading-9 font-bold tracking-tight text-slate-900">Elija su nueva contraseña</h1>
    <p class="text-sm text-slate-600 mt-1.5">Este enlace deja de servir al guardarla.</p>
    @include('auth.partials.avisos')
    <form method="POST" action="{{ request()->fullUrl() }}" class="mt-7 space-y-5" @submit="enviando = true">
        @csrf
        @method('PUT')
        <x-campo-clave id="clave_nueva" etiqueta="Nueva contraseña" minlength="12" maxlength="72" ayuda="Entre 12 y 72 caracteres, sin espacios al inicio ni al final." />
        <x-campo-clave id="clave_nueva_confirmation" etiqueta="Repita la contraseña" minlength="12" maxlength="72" />
        <x-boton-acceso texto="Guardar contraseña" espera="Guardando…" icono="check" />
    </form>
@endsection
