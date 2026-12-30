@extends('layouts.app')

@section('title', 'Mi perfil')

@section('content')
@php
    $permisos = [
        'Administrador' => ['Registrar y editar toda la cartera, hitos y cortes', 'Cerrar y reabrir proyectos', 'Gestionar usuarios, objetivos, pesos y umbrales', 'Consultar el registro de cambios'],
        'Responsable' => ['Actualizar los hitos, cortes, riesgos y documentos de sus proyectos', 'Consultar toda la cartera, las alertas y los reportes', 'Usar el asistente de consulta'],
        'Consulta' => ['Consultar la cartera, las alertas y los reportes', 'Usar el asistente de consulta'],
    ][$usuario->perfil] ?? [];
    $entidades = ['objetivo_gd' => 'Objetivo', 'responsable' => 'Usuario', 'proyecto' => 'Proyecto', 'hito' => 'Hito', 'avance_presupuestal' => 'Corte presupuestal',
        'riesgo_proyecto' => 'Riesgo', 'compromiso_presupuestal' => 'Compromiso', 'documento_proyecto' => 'Documento', 'beneficio_proyecto' => 'Beneficio', 'evaluacion_priorizacion' => 'Priorización', 'hito_peso' => 'Peso de hito', 'parametro_alerta' => 'Umbral de alerta', 'criterio_priorizacion' => 'Criterio de priorización'];
@endphp

<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="flex items-center gap-4 min-w-0">
        <span class="grid place-items-center w-16 h-16 rounded-full bg-brand-600 text-xl font-bold text-white shrink-0" aria-hidden="true">{{ \App\Support\Navegacion::iniciales($usuario->nombre) }}</span>
        <div class="min-w-0">
            <h1 class="sig-titulo">{{ $usuario->nombre }}</h1>
            <p class="text-sm text-slate-600 mt-0.5">{{ $usuario->perfil }} · {{ $usuario->area }}</p>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('perfil.cuenta.edit') }}" class="sig-btn-primary"><x-icon name="settings" class="w-4 h-4" />Configurar cuenta</a>
        <a href="{{ route('perfil.clave.edit') }}" class="sig-btn-secondary"><x-icon name="lock-keyhole" class="w-4 h-4" />Cambiar contraseña</a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
    <section class="sig-panel p-5" aria-labelledby="titulo-datos">
        <h2 id="titulo-datos" class="text-base font-bold text-slate-900">Datos de la cuenta</h2>
        <dl class="mt-3 divide-y divide-slate-100 text-sm">
            @foreach ([['id-card', 'Usuario', $usuario->usuario], ['building-2', 'Área', $usuario->area], ['key-round', 'Perfil de acceso', $usuario->perfil], ['circle-check', 'Estado', $usuario->activo ? 'Activa' : 'Inactiva']] as [$icono, $rotulo, $valor])
                <div class="flex items-center gap-3 py-3">
                    <x-icon :name="$icono" class="w-5 h-5 text-slate-500" />
                    <dt class="w-36 text-slate-600">{{ $rotulo }}</dt>
                    <dd class="font-semibold text-slate-900 min-w-0 break-words">{{ $valor }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <section class="sig-panel p-5" aria-labelledby="titulo-permisos">
        <h2 id="titulo-permisos" class="text-base font-bold text-slate-900">Qué puede hacer en el sistema</h2>
        <ul class="mt-4 space-y-3 text-sm text-slate-700">
            @foreach ($permisos as $permiso)
                <li class="flex items-start gap-3"><x-icon name="circle-check" class="w-5 h-5 text-energy-600" />{{ $permiso }}</li>
            @endforeach
        </ul>
    </section>

    <section class="sig-panel p-5" aria-labelledby="titulo-mis-proyectos">
        <h2 id="titulo-mis-proyectos" class="text-base font-bold text-slate-900">Proyectos a su cargo ({{ $proyectos->count() }})</h2>
        <ul class="mt-3 divide-y divide-slate-100 text-sm">
            @forelse ($proyectos as $p)
                <li>
                    <a href="{{ route('proyectos.show', $p) }}" class="group flex items-center gap-3 py-3">
                        <span translate="no" class="sig-codigo">{{ $p->codigo_pgd }}</span>
                        <span class="flex-1 min-w-0 font-medium text-slate-900 group-hover:text-brand-700 group-hover:underline">{{ $p->nombre }}</span>
                        <x-estado-proyecto :estado="$p->estado" />
                    </a>
                </li>
            @empty
                <li class="py-3 text-slate-600">No tiene proyectos asignados.</li>
            @endforelse
        </ul>
    </section>

    <section class="sig-panel p-5" aria-labelledby="titulo-mi-actividad">
        <h2 id="titulo-mi-actividad" class="text-base font-bold text-slate-900">Sus últimos cambios</h2>
        <ul class="mt-3 divide-y divide-slate-100 text-sm">
            @forelse ($cambios as $c)
                <li class="flex items-center gap-3 py-3">
                    <x-icon name="history" class="w-5 h-5 text-slate-500" />
                    <span class="flex-1 min-w-0 text-slate-800">{{ $entidades[$c->tabla_afectada] ?? $c->tabla_afectada }} <span class="text-slate-600">· {{ $c->campo === 'CREACION' ? 'registro creado' : str_replace('_', ' ', $c->campo) }}</span></span>
                    <time class="text-xs text-slate-600 tabular-nums whitespace-nowrap">{{ $c->fecha_hora->format('d/m/Y H:i') }}</time>
                </li>
            @empty
                <li class="py-3 text-slate-600">Aún no registra cambios en el sistema.</li>
            @endforelse
        </ul>
    </section>
</div>
@endsection
