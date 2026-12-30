@extends('layouts.acceso')

@section('formulario')
    <h1 class="text-[28px] leading-9 font-bold tracking-tight text-slate-900">Iniciar Sesión</h1>
    <p class="text-sm text-slate-600 mt-1.5">Ingrese con la cuenta que le asignó el Administrador.</p>

    @include('auth.partials.avisos')

    {{-- Sin autocompletado: los campos se habilitan al enfocarlos. --}}
    <form method="POST" action="{{ route('login.store') }}" autocomplete="off" class="mt-7 space-y-5" @submit="enviando = true">
        @csrf
        <x-campo-usuario sinAutocompletar />
        <div>
            <x-campo-clave id="clave" etiqueta="Contraseña" placeholder="Escriba su contraseña" readonly onfocus="this.removeAttribute('readonly')" />
            <p class="mt-2.5 text-right"><a href="{{ route('clave.olvidada') }}" class="inline-block py-1 text-sm font-semibold text-brand-700 hover:text-brand-800 hover:underline">¿Olvidó su contraseña?</a></p>
        </div>
        <x-boton-acceso texto="Ingresar" espera="Ingresando…" icono="arrow-right" />
    </form>
@endsection
