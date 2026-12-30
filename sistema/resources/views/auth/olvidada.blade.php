@extends('layouts.acceso')

@section('title', 'Recuperar contraseña')

@section('formulario')
    @if (session('enviada'))
        <span class="grid place-items-center w-14 h-14 rounded-2xl bg-energy-50 text-energy-700"><x-icon name="circle-check" class="w-7 h-7" /></span>
        <h1 class="mt-5 text-[28px] leading-9 font-bold tracking-tight text-slate-900">Pedido recibido</h1>
        <p class="text-sm text-slate-600 mt-1.5">Si la cuenta existe y está activa, el Administrador ya puede verlo.</p>
        <ol class="mt-6 space-y-3 text-sm text-slate-800">
            @foreach(['Comuníquese con el Administrador para confirmar que es usted.', 'Le entregará un enlace que vence en 60 minutos.', 'Ábralo y elija su nueva contraseña.'] as $paso)
                <li class="flex gap-3"><b class="grid place-items-center w-6 h-6 shrink-0 rounded-full bg-brand-50 text-xs text-brand-700">{{ $loop->iteration }}</b><span class="pt-0.5">{{ $paso }}</span></li>
            @endforeach
        </ol>
        <a href="{{ route('login') }}" class="mt-8 w-full h-12 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 text-base font-semibold text-white hover:bg-brand-700 transition-colors duration-150">Volver al ingreso</a>
    @else
        <h1 class="text-[28px] leading-9 font-bold tracking-tight text-slate-900">¿Olvidó su contraseña?</h1>
        <p class="text-sm text-slate-600 mt-1.5">Escriba su usuario. El Administrador le entregará un enlace para elegir una nueva.</p>
        @include('auth.partials.avisos')
        <form method="POST" action="{{ route('clave.solicitar') }}" class="mt-7 space-y-5" @submit="enviando = true">
            @csrf
            <x-campo-usuario />
            <x-boton-acceso texto="Pedir enlace" espera="Enviando…" icono="send" />
        </form>
        <p class="mt-5 text-center"><a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 py-1 text-sm font-semibold text-brand-700 hover:underline"><x-icon name="arrow-left" class="w-4 h-4" />Volver al ingreso</a></p>
    @endif
@endsection
