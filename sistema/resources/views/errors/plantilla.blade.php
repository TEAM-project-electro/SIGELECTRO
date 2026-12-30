@extends('layouts.guest')

@section('title', $titulo)

@section('content')
<main class="min-h-screen flex items-center justify-center px-4 py-10 bg-canvas">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200/90 shadow-elevated overflow-hidden text-center">
        <div class="h-1 w-full electro-rail" aria-hidden="true"></div>
        <div class="p-8">
            <img src="{{ asset('images/logo-electrocentro.jpg') }}" alt="ELECTROCENTRO S. A." width="156" height="30" class="h-7 w-auto mx-auto object-contain">
            <p class="tabular-nums text-sm font-semibold text-slate-500 mt-7">Error {{ $codigo }}</p>
            <h1 class="text-xl font-bold text-slate-900 mt-1">{{ $titulo }}</h1>
            <p class="text-sm text-slate-600 mt-2 leading-relaxed">{{ $detalle }}</p>
            <a href="{{ url('/') }}" class="sig-btn-primary mt-6">Volver al inicio</a>
        </div>
    </div>
</main>
@endsection
