<!DOCTYPE html>
<html lang="es" class="h-full bg-canvas">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#001836">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tablero') | SIGELECTRO</title>
    <link rel="icon" type="image/png" href="{{ asset('images/emblema-electrocentro.png') }}">
    {{-- Antes de pintar la página, para que la barra contraída no salte al cargar. --}}
    <script>try { if (localStorage.getItem('sig-barra') === 'mini') document.documentElement.classList.add('barra-mini'); } catch (e) {}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-canvas" x-data="{ menu: false }" @keydown.escape.window="menu = false">
@php
    $totalAlertas = \App\Support\Navegacion::totalAlertas();
    [$moduloActual, $moduloUrl, $esPortada, $textoPortada] = \App\Support\Navegacion::ubicacion();
@endphp

<a href="#contenido-principal"
   class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-brand-800 focus:text-white focus:text-xs focus:font-semibold focus:shadow-lg">
    Saltar al contenido principal
</a>

<div class="min-h-full lg:flex">

    {{-- Fondo del menú móvil --}}
    <div x-show="menu" x-cloak @click="menu = false"
         class="fixed inset-0 z-40 bg-slate-950/60 lg:hidden"
         aria-hidden="true"></div>

    {{-- Navegación lateral: completa o solo iconos en escritorio, deslizable en celular --}}
    <aside id="barra-lateral" :class="{ 'max-lg:invisible': !menu, '-translate-x-full': !menu }"
           class="sig-lateral max-lg:invisible -translate-x-full fixed inset-y-0 left-0 z-50 max-lg:w-72 shrink-0 bg-gradient-to-b from-brand-900 to-brand-950 text-slate-200 flex flex-col max-lg:transition-transform max-lg:duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0 overscroll-contain">

        <div class="px-4 pt-4 pb-4 border-b border-white/15">
            {{-- Completa: logotipo, nombre del sistema y botón para contraer --}}
            <div class="sig-solo-completa">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('tablero') }}" class="inline-flex items-center rounded-xl bg-white px-3 h-12" aria-label="Electrocentro, ir al tablero">
                        <img src="{{ asset('images/logo-electrocentro.png') }}" alt="ELECTROCENTRO S. A." width="146" height="30" fetchpriority="high" class="h-[30px] w-auto">
                    </a>
                    <button type="button" data-contraer aria-controls="barra-lateral" aria-label="Contraer la barra lateral" title="Contraer la barra lateral"
                            class="hidden lg:grid place-items-center w-10 h-10 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition-colors duration-150">
                        <x-icon name="panel-left-close" class="w-5 h-5" />
                    </button>
                    <button type="button" @click="menu = false" aria-label="Cerrar menú de navegación"
                            class="lg:hidden grid place-items-center w-10 h-10 rounded-xl text-slate-300 hover:text-white hover:bg-white/10">
                        <x-icon name="x" class="w-5 h-5" />
                    </button>
                </div>
                <p translate="no" class="mt-3.5 text-xl font-bold tracking-tight text-white leading-none">SIGELECTRO</p>
                <span class="block w-14 h-1 rounded-full bg-energy-500 mt-2" aria-hidden="true"></span>
                <p class="text-xs text-slate-300 mt-2">Plan de Gobierno Digital</p>
            </div>

            {{-- Contraída: solo el emblema y el botón para expandir --}}
            <div class="sig-solo-mini">
                <a href="{{ route('tablero') }}" class="grid place-items-center w-12 h-12 mx-auto rounded-xl bg-white" aria-label="Electrocentro, ir al tablero" data-globo="SIGELECTRO">
                    <img src="{{ asset('images/emblema-electrocentro.png') }}" alt="" width="40" height="40" class="w-10 h-10">
                </a>
                <button type="button" data-contraer aria-controls="barra-lateral" aria-label="Expandir la barra lateral" data-globo="Expandir la barra"
                        class="grid place-items-center w-12 h-10 mx-auto mt-2 rounded-xl text-slate-300 hover:text-white hover:bg-white/10 transition-colors duration-150">
                    <x-icon name="panel-left-open" class="w-5 h-5" />
                </button>
            </div>
        </div>

        @include('layouts.partials.sidebar-nav')
    </aside>

    {{-- Área principal --}}
    <div class="flex-1 min-w-0 flex flex-col min-h-screen">
        <header class="sticky top-0 z-30 h-16 bg-white border-b border-slate-200/90 px-4 lg:px-8 flex items-center gap-3">
            <button type="button" @click="menu = true" class="lg:hidden grid place-items-center w-10 h-10 -ml-2 rounded-lg text-slate-700 hover:bg-slate-100" aria-label="Abrir menú de navegación">
                <x-icon name="menu" class="w-6 h-6" />
            </button>
            <a href="{{ route('tablero') }}" class="lg:hidden flex items-center gap-2 min-w-0" aria-label="SIGELECTRO, ir al tablero">
                <img src="{{ asset('images/emblema-electrocentro.png') }}" alt="" width="32" height="32" class="w-8 h-8">
                <span translate="no" class="text-base font-bold text-brand-900 tracking-tight">SIGELECTRO</span>
            </a>

            <nav class="hidden lg:block min-w-0" aria-label="Ubicación">
                <ol class="flex items-center gap-2 text-sm text-slate-600 min-w-0">
                    <li class="shrink-0">@if($moduloUrl)<a href="{{ $moduloUrl }}" class="hover:text-brand-700 hover:underline">{{ $moduloActual }}</a>@else{{ $moduloActual }}@endif</li>
                    <li aria-hidden="true"><x-icon name="chevron-right" class="w-4 h-4 text-slate-400" /></li>
                    <li class="font-semibold text-slate-900 truncate" aria-current="page">@if($esPortada){{ $textoPortada }}@else @yield('title') @endif</li>
                </ol>
            </nav>

            <div class="ml-auto flex items-center gap-1 sm:gap-2 shrink-0">
                <form method="GET" action="{{ route('proyectos.index') }}" role="search" class="relative hidden md:block">
                    <label for="busqueda-global" class="sr-only">Buscar proyecto o código</label>
                    <x-icon name="search" class="w-4 h-4 text-slate-500 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input id="busqueda-global" type="search" name="buscar" maxlength="100" autocomplete="off" placeholder="Buscar proyecto o código" class="sig-input w-56 xl:w-72 pl-9 py-2">
                </form>
                <a href="{{ route('alertas.index') }}" class="relative grid place-items-center w-10 h-10 rounded-xl text-slate-700 hover:bg-slate-100 transition-colors duration-150" aria-label="Alertas: {{ $totalAlertas }}">
                    <x-icon name="bell" class="w-5 h-5" />
                    @if($totalAlertas > 0)<span class="absolute top-0.5 right-0 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-700 text-white text-[11px] leading-[18px] font-bold text-center tabular-nums" aria-hidden="true">{{ $totalAlertas > 99 ? '99+' : $totalAlertas }}</span>@endif
                </a>
                <span class="hidden lg:block w-px h-7 bg-slate-200 mx-1" aria-hidden="true"></span>
                @include('layouts.partials.menu-usuario')
            </div>
        </header>

        <main id="contenido-principal" class="flex-1 w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-7 space-y-6">
            @if (session('success'))
                <div role="status" aria-live="polite" data-aviso-exito>
                    <x-alert type="success">{{ session('success') }}</x-alert>
                </div>
            @endif
            @if (session('error'))
                <div role="alert" aria-live="assertive">
                    <x-alert type="error">{{ session('error') }}</x-alert>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="no-print px-4 sm:px-6 lg:px-8 py-3.5 text-xs text-slate-600 flex flex-col sm:flex-row items-center justify-between gap-1 border-t border-slate-200/80 bg-white/60">
            <span>Prototipo académico local. Proyectos y montos del PGD 2023–2026; seguimiento y gastos demostrativos.</span>
            <span translate="no" class="font-medium">SIGELECTRO</span>
        </footer>
    </div>
</div>

@include('layouts.partials.ventanas')
@include('asistente.partials.plantillas')
@unless(request()->routeIs('asistente*'))
    @include('layouts.partials.asistente-flotante')
@endunless
</body>
</html>
