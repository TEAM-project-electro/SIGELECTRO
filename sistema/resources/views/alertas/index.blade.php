@extends('layouts.app')

@section('title', 'Alertas de la cartera')

@section('content')
@php
    $severidades = ['ALTA' => ['Alta', 'danger', 'rojo', 'triangle-alert', 'border-l-rose-600'], 'MEDIA' => ['Media', 'warning', 'ambar', 'circle-alert', 'border-l-amber-500'], 'BAJA' => ['Baja', 'neutral', 'azul', 'info', 'border-l-slate-400']];
    $iconoTipo = ['Hito vencido' => 'calendar-clock', 'Hito próximo a vencer' => 'hourglass', 'Proyecto sin actualizar' => 'history', 'Desfase de devengado' => 'trending-down', 'Gasto sobre el plan' => 'trending-up', 'Riesgo crítico' => 'shield-alert', 'Priorización incompleta' => 'star'];
    $sevActiva = $filtros['severidad'] ?? '';
    $con = fn (array $cambios) => route('alertas.index', array_filter(array_merge(request()->only('fecha', 'alcance', 'severidad'), $cambios)));
    $porProyecto = $alertas->groupBy('id_proyecto');
    $nombresParametro = ['dias_aviso_hito' => ['Aviso antes del vencimiento', 'hourglass'], 'dias_sin_actualizar' => ['Proyecto sin actualizar', 'history'], 'exigir_acta_cierre' => ['Exigir acta para cerrar', 'file-text'], 'exposicion_critica' => ['Riesgo crítico desde', 'triangle-alert'], 'exposicion_media' => ['Riesgo medio desde', 'circle-alert'], 'umbral_desviacion' => ['Gasto por debajo del plan', 'trending-down'], 'umbral_sobregasto' => ['Gasto por encima del plan', 'trending-up']];
@endphp
<div class="space-y-5" x-data="{ tipo: '' }">
    <x-encabezado icono="bell-ring" titulo="Alertas de la cartera">
        <span>{{ $resumen['total'] }} avisos en {{ $resumen['proyectos'] }} proyectos activos, al {{ $fecha }}</span>
        <x-slot:acciones>
            <form method="GET" action="{{ route('alertas.index') }}" class="flex items-center gap-2">
                @if($sevActiva)<input type="hidden" name="severidad" value="{{ $sevActiva }}">@endif
                @if ($esResponsable)
                    <label for="alcance" class="sr-only">Alcance</label>
                    <select id="alcance" name="alcance" class="sig-input h-10" onchange="this.form.requestSubmit()">
                        <option value="cartera" @selected($filtros['alcance'] === 'cartera')>Toda la cartera</option>
                        <option value="mios" @selected($filtros['alcance'] === 'mios')>Mis proyectos</option>
                    </select>
                @endif
                <label for="fecha" class="text-xs font-semibold text-slate-700 whitespace-nowrap">Ver al</label>
                <input id="fecha" type="date" name="fecha" value="{{ $filtros['fecha'] ?? $fecha }}" class="sig-input h-10 tabular-nums" onchange="this.value && this.form.requestSubmit()">
                <noscript><button class="sig-btn-secondary h-10">Aplicar</button></noscript>
            </form>
            <button type="button" data-abrir="ventana-umbrales" class="sig-btn-secondary h-10 px-4 text-sm"><x-icon name="sliders-horizontal" class="w-4 h-4" />{{ $esAdmin ? 'Configurar umbrales' : 'Ver umbrales' }}</button>
        </x-slot:acciones>
    </x-encabezado>

    <section class="grid grid-cols-2 xl:grid-cols-4 gap-4" aria-label="Filtrar por severidad">
        <x-dato icono="bell" titulo="Todas" :valor="$resumen['total']" :nota="'En '.$resumen['proyectos'].' proyectos'" :href="$con(['severidad' => null])" :activo="$sevActiva === ''" />
        @foreach ($severidades as $sev => [$texto, , $tono, $icono])
            <x-dato :icono="$icono" :tono="$tono" :titulo="'Severidad '.mb_strtolower($texto)" :valor="$resumen['por_severidad'][$sev]" :alerta="$sev === 'ALTA' && $resumen['por_severidad'][$sev] > 0"
                    :nota="['ALTA' => 'Atender primero', 'MEDIA' => 'Revisar pronto', 'BAJA' => 'Completar cuando se pueda'][$sev]" :href="$con(['severidad' => $sev])" :activo="$sevActiva === $sev" />
        @endforeach
    </section>

    @if ($alertas->isEmpty())
        <section class="sig-panel px-5 py-14"><x-vacio icono="circle-check" texto="No hay alertas con estos filtros."><a href="{{ route('alertas.index') }}" class="sig-btn-secondary">Ver todas</a></x-vacio></section>
    @else
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por tipo de aviso">
            <button type="button" @click="tipo = ''" :aria-pressed="(tipo === '').toString()" class="sig-ficha">Todos los tipos</button>
            @foreach ($alertas->countBy('tipo')->sortDesc() as $t => $n)
                <button type="button" @click="tipo = @js($t)" :aria-pressed="(tipo === @js($t)).toString()" class="sig-ficha"><x-icon :name="$iconoTipo[$t] ?? 'bell'" class="w-4 h-4" />{{ $t }}<span class="tabular-nums font-bold">{{ $n }}</span></button>
            @endforeach
        </div>

        <div class="xl:columns-2 gap-4 -mb-4">
            @foreach ($porProyecto as $id => $avisos)
                @php $p = $avisos->first(); [, , $tono, , $borde] = $severidades[$p->severidad]; @endphp
                <section class="sig-panel overflow-hidden mb-4 break-inside-avoid" x-show="tipo === '' || @js($avisos->pluck('tipo')->unique()->values()).includes(tipo)" aria-labelledby="alerta-{{ $id }}">
                    <header class="flex items-center gap-3 px-4 py-3 border-b border-slate-200">
                        <span class="sig-codigo">{{ $p->codigo_pgd }}</span>
                        <div class="min-w-0 flex-1">
                            <h2 id="alerta-{{ $id }}" class="text-sm font-bold text-slate-900 leading-snug">{{ $p->proyecto }}</h2>
                            <p class="text-xs text-slate-600">{{ $p->responsable }}</p>
                        </div>
                        <x-accion icono="eye" texto="Ver la ficha del proyecto" :href="route('proyectos.show', $id)" />
                    </header>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($avisos as $a)
                            @php [$texto, $var, $tonoA] = $severidades[$a->severidad]; @endphp
                            <li x-show="tipo === '' || tipo === @js($a->tipo)">
                                <a href="{{ $a->url }}" class="group flex items-start gap-3 px-4 py-3 hover:bg-brand-50/50 transition-colors">
                                    <x-icon-tile :icon="$iconoTipo[$a->tipo] ?? 'bell'" :tono="$tonoA" size="sm" />
                                    <span class="min-w-0 flex-1"><span class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm font-semibold text-slate-900">{{ $a->tipo }}<x-badge size="sm" :variant="$var">{{ $texto }}</x-badge></span><span class="block text-xs text-slate-600 mt-0.5">{{ $a->detalle }}</span></span>
                                    <x-icon name="chevron-right" class="w-4 h-4 mt-1 text-slate-400 group-hover:text-brand-700" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    @endif

    <x-ventana id="ventana-umbrales" titulo="Umbrales de las alertas" icono="sliders-horizontal" tono="ambar" ancho="lg" :abierta="$errors->any()" :descripcion="$esAdmin ? 'Definen cuándo se crea cada aviso. Los cambios quedan registrados.' : 'Los define el Administrador.'">
        <x-errores />
        <form method="POST" action="{{ route('alertas.parametros') }}">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                @foreach ($parametrosEditables as $pa)
                    @php [$nombre, $icono] = $nombresParametro[$pa->clave] ?? [$pa->clave, 'settings']; @endphp
                    <div class="rounded-xl border border-slate-200 p-3.5 flex flex-col gap-2.5">
                        <div class="flex items-start gap-2.5"><x-icon :name="$icono" class="w-5 h-5 mt-0.5 text-brand-600" /><div><label for="param-{{ $pa->clave }}" class="text-sm font-semibold text-slate-900">{{ $nombre }}</label><p class="text-xs text-slate-600">{{ str_replace('Si vale 1, un', 'Si elige Sí, un', $pa->descripcion) }}</p></div></div>
                        <div class="mt-auto flex items-center gap-2">
                            @if ($esAdmin && $pa->clave === 'exigir_acta_cierre')
                                <select id="param-{{ $pa->clave }}" name="valores[{{ $pa->clave }}]" class="sig-input"><option value="0" @selected((float) $pa->valor == 0)>No</option><option value="1" @selected((float) $pa->valor == 1)>Sí</option></select>
                            @elseif ($esAdmin)
                                <input id="param-{{ $pa->clave }}" type="number" step="0.5" name="valores[{{ $pa->clave }}]" value="{{ old('valores.'.$pa->clave, (float) $pa->valor) }}" required class="sig-input tabular-nums"><span class="text-xs text-slate-600 w-14">{{ $pa->unidad }}</span>
                            @else
                                <span class="text-base font-bold text-slate-900 tabular-nums">{{ $pa->clave === 'exigir_acta_cierre' ? ($pa->valor == 1 ? 'Sí' : 'No') : ((float) $pa->valor).' '.$pa->unidad }}</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($esAdmin)
                <x-campo etiqueta="Motivo del cambio" para="motivo-umbrales" obligatorio class="mt-4"><input id="motivo-umbrales" name="motivo" type="text" value="{{ old('motivo') }}" required minlength="5" maxlength="200" class="sig-input" placeholder="Ej.: acuerdo del comité sobre plazos de aviso"></x-campo>
                <x-pie-ventana boton="Guardar umbrales" />
            @endif
        </form>
    </x-ventana>
</div>
@endsection
