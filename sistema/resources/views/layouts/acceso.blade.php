@extends('layouts.guest')
{{-- Marco del ingreso: formulario a la izquierda y carrusel a la derecha. En el celular queda solo el formulario. --}}
@section('content')
<main class="sig-acceso">
    <div class="sig-acceso-tarjeta">
        <div class="flex flex-col px-6 py-8 sm:px-10 lg:px-14 lg:py-10">
            <div class="flex items-center gap-4 md:max-lg:gap-3">
                <img src="{{ asset('images/logo-electrocentro.png') }}" alt="ELECTROCENTRO S. A." width="165" height="34" fetchpriority="high" class="h-[30px] lg:h-[34px] md:max-lg:h-[26px] w-auto">
                <span class="w-px h-10 bg-slate-300" aria-hidden="true"></span>
                <div class="min-w-0">
                    <p translate="no" class="text-lg sm:text-xl font-extrabold tracking-tight text-brand-900 leading-none">SIG<span class="text-brand-600">ELECTRO</span></p>
                    <p class="text-xs text-slate-600 mt-1.5 leading-none whitespace-nowrap">Plan de Gobierno Digital</p>
                </div>
            </div>
            <div class="my-auto py-8 w-full" x-data="{ enviando: false }">
                @yield('formulario')
            </div>
            <div class="text-xs text-slate-600 text-center space-y-1">
                @include('layouts.partials.autoria')
            </div>
        </div>
        @include('auth.partials.carrusel')
    </div>
</main>
@endsection
