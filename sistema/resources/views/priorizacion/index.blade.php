@extends('layouts.app')

@section('title', 'Priorización de la cartera')

@section('content')
@php
    $colores = [
        'Estratégico' => ['bg-[#1672c2]', 'bg-brand-50 text-brand-800 border-brand-200', 'landmark'],
        'Servicio eléctrico' => ['bg-[#d97706]', 'bg-amber-50 text-amber-800 border-amber-200', 'zap'],
        'Económico' => ['bg-[#0e93a0]', 'bg-cyan-50 text-cyan-800 border-cyan-200', 'coins'],
        'Ejecución' => ['bg-[#7c4dcb]', 'bg-violet-50 text-violet-800 border-violet-200', 'list-checks'],
    ];
    $grupoDe = $criterios->pluck('grupo', 'id_criterio');
    $completos = $filas->where('completo', true)->values();
    $incompletos = $filas->where('completo', false)->values();
    $demostrativo = \Illuminate\Support\Facades\DB::table('evaluacion_priorizacion')->where('sustento', 'like', '[Demostrativo]%')->exists();
    $pestanas = ['ranking' => ['Ranking', 'trophy', $completos->count()], 'criterios' => ['Criterios y pesos', 'scale', $vigentes->count()]];
@endphp

<div class="space-y-5" x-data="fichaPestanas(@js(array_keys($pestanas)), 'priorizacion')" @hashchange.window="leerEnlace()">
    <x-encabezado icono="list-ordered" titulo="Priorización de la cartera">
        <span>Puntaje de 0 a 100 según {{ $vigentes->count() }} criterios calificados de 1 a 5</span>
        @if ($demostrativo)<x-badge variant="warning" icon="info">Calificaciones demostrativas</x-badge>@endif
        <x-slot:acciones>
            <button type="button" @click="elegir('criterios')" class="sig-btn-secondary h-10 px-4 text-sm"><x-icon name="scale" class="w-4 h-4" />{{ $esAdmin ? 'Ajustar pesos' : 'Ver pesos' }}</button>
            @if ($esAdmin)
                <button type="button" data-abrir="ventana-elegir" class="sig-btn-primary h-10 px-4 text-sm"><x-icon name="star" class="w-4 h-4" />Calificar un proyecto</button>
            @endif
        </x-slot:acciones>
    </x-encabezado>

    <section class="grid grid-cols-1 sm:grid-cols-3 gap-4" aria-label="Resumen de la priorización">
        <x-dato icono="list-checks" tono="azul" titulo="Proyectos evaluados" :valor="$evaluados.' de '.$filas->count()" :nota="$incompletos->isEmpty() ? 'Todos entran al ranking' : $incompletos->count().' con calificación incompleta'" />
        <x-dato icono="scale" tono="turquesa" titulo="Pesos" :valor="$pesos_iguales ? 'Iguales' : 'Definidos'" :nota="$pesos_iguales ? 'Hasta que el Comité apruebe los definitivos' : 'Suma de pesos: '.number_format($suma_pesos, 2)" />
        @if (!$sensibilidad['aplica'])
            <x-dato icono="activity" tono="azul" titulo="Firmeza del primer lugar" valor="Sin datos" nota="Se necesitan al menos 2 proyectos evaluados" />
        @elseif ($sensibilidad['estable'])
            <x-dato icono="shield-check" tono="verde" titulo="Firmeza del primer lugar" valor="Estable" nota="No cambia aunque un peso varíe 10 %" />
        @else
            <x-dato icono="activity" tono="ambar" titulo="Firmeza del primer lugar" valor="Sensible" :nota="'Cambia al variar 10 %: '.implode(', ', $sensibilidad['criterios'])" />
        @endif
    </section>

    <x-pestanas :items="$pestanas" etiqueta="Secciones de priorización" />

    <section id="panel-ranking" role="tabpanel" aria-labelledby="tab-ranking" x-show="pestana === 'ranking'" class="sig-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-slate-900">Orden de atención recomendado</h2>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-700">
                @foreach ($colores as $grupo => [$barra])<span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded {{ $barra }}" aria-hidden="true"></span>{{ $grupo }}</span>@endforeach
            </div>
        </div>
        @if ($completos->isEmpty())
            <div class="px-5 py-14"><x-vacio icono="star" :texto="'Aún no hay proyectos con todas las calificaciones. '.($esAdmin ? 'Empiece por calificar uno.' : 'El Administrador debe calificarlos.')">@if($esAdmin)<button type="button" data-abrir="ventana-elegir" class="sig-btn-primary">Calificar un proyecto</button>@endif</x-vacio></div>
        @else
            <ol class="divide-y divide-slate-100">
                @foreach ($completos as $f)
                    @php $porGrupo = collect($f['aportes'])->groupBy(fn ($v, $id) => $grupoDe[$id] ?? 'Ejecución', true)->map(fn ($g) => $g->sum()); @endphp
                    <li class="grid grid-cols-[auto_1fr_auto] lg:grid-cols-[auto_minmax(0,1fr)_minmax(0,1fr)_4rem_auto] items-center gap-x-4 gap-y-3 px-5 py-4 hover:bg-brand-50/40 transition-colors">
                        <span class="grid place-items-center w-10 h-10 rounded-full text-sm font-bold tabular-nums {{ $loop->iteration === 1 ? 'bg-amber-100 text-amber-800' : ($loop->iteration <= 3 ? 'bg-brand-100 text-brand-800' : 'bg-slate-100 text-slate-700') }}">{{ $loop->iteration }}</span>
                        <div class="min-w-0">
                            <a href="{{ route('proyectos.show', $f['id_proyecto']) }}" class="block text-sm font-semibold text-slate-900 hover:text-brand-700 hover:underline leading-snug">{{ $f['nombre'] }}</a>
                            <p class="text-xs text-slate-600 mt-0.5"><span class="font-semibold text-brand-700">PGD {{ $f['codigo_pgd'] }}</span>, {{ $f['responsable'] }}, <span class="tabular-nums whitespace-nowrap">S/ {{ number_format($f['monto'], 2) }}</span></p>
                        </div>
                        <div class="h-5 w-full rounded-md bg-slate-100 overflow-hidden flex gap-0.5 order-last lg:order-none col-span-3 lg:col-span-1" role="img" aria-label="Puntaje {{ number_format($f['puntaje'], 1) }} de 100: {{ $porGrupo->map(fn ($v, $g) => $g.' '.number_format($v, 1))->implode(', ') }}">
                            @foreach ($colores as $grupo => [$barra])
                                @if (($porGrupo[$grupo] ?? 0) > 0)<div class="h-full {{ $barra }} sig-medidor" style="width: {{ $porGrupo[$grupo] }}%" data-rotulo="{{ $grupo }}: {{ number_format($porGrupo[$grupo], 1) }} puntos"></div>@endif
                            @endforeach
                        </div>
                        <span class="text-xl font-bold text-slate-900 tabular-nums text-right">{{ number_format($f['puntaje'], 1) }}</span>
                        @if ($esAdmin)
                            <span class="max-lg:col-start-3 max-lg:row-start-1 max-lg:hidden"><x-accion icono="square-pen" tono="azul" texto="Recalificar el proyecto {{ $f['codigo_pgd'] }}" :href="route('priorizacion.calificar', $f['id_proyecto'])" data-ventana="Calificar proyecto" /></span>
                            <a href="{{ route('priorizacion.calificar', $f['id_proyecto']) }}" data-ventana="Calificar proyecto" class="lg:hidden order-last col-span-3 sig-btn-secondary"><x-icon name="square-pen" class="w-4 h-4" />Recalificar</a>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
        @if ($incompletos->isNotEmpty())
            <div class="px-5 py-3.5 border-t border-slate-200 bg-amber-50/60 flex flex-wrap items-center gap-2 text-sm text-slate-700">
                <span class="font-semibold">Falta calificar:</span>
                @foreach ($incompletos as $f)
                    @if ($esAdmin)<a href="{{ route('priorizacion.calificar', $f['id_proyecto']) }}" data-ventana="Calificar proyecto" class="sig-btn-secondary py-1">{{ $f['codigo_pgd'] }}, {{ $f['faltantes'] }} criterios</a>
                    @else<span class="tabular-nums">{{ $f['codigo_pgd'] }} ({{ $f['faltantes'] }} criterios)</span>@endif
                @endforeach
            </div>
        @endif
    </section>

    <section id="panel-criterios" role="tabpanel" aria-labelledby="tab-criterios" x-show="pestana === 'criterios'" x-cloak class="sig-panel overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="text-base font-bold text-slate-900">Criterios y pesos</h2>
            <p class="text-xs text-slate-600 mt-0.5">Un peso mayor hace que el criterio influya más en el puntaje. Cada cambio queda registrado con su motivo.</p>
        </div>
        <form method="POST" action="{{ route('priorizacion.pesos') }}">
            @csrf
            @method('PUT')
            <div class="overflow-x-auto">
                <table class="sig-tabla">
                    <thead>
                        <tr>
                            <th>Criterio</th>
                            <th>Grupo</th>
                            <th class="text-right">Peso</th>
                            <th class="text-right">% del total</th>
                            <th class="text-center">Activo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($criterios as $c)
                            <tr class="{{ $c->activo ? '' : 'opacity-60' }}">
                                <td class="sig-celda-principal">
                                    <p class="font-semibold text-slate-800">{{ $c->nombre }}</p>
                                    <p class="text-2xs text-slate-500">{{ $c->descripcion }}</p>
                                </td>
                                <td data-etiqueta="Grupo"><span class="px-2 py-0.5 rounded-full border text-2xs font-medium {{ $colores[$c->grupo][1] ?? '' }}">{{ $c->grupo }}</span></td>
                                <td data-etiqueta="Peso" class="text-right">
                                    @if ($esAdmin)
                                        <label class="sr-only" for="peso-{{ $c->id_criterio }}">Peso de {{ $c->nombre }}</label>
                                        <input id="peso-{{ $c->id_criterio }}" type="number" name="pesos[{{ $c->id_criterio }}]" value="{{ old('pesos.'.$c->id_criterio, (float) $c->peso) }}" min="0" max="100" step="0.5"
                                               class="sig-input w-20 text-right text-xs py-1.5 tabular-nums">
                                    @else
                                        <span class="tabular-nums">{{ number_format((float) $c->peso, 2) }}</span>
                                    @endif
                                </td>
                                <td data-etiqueta="% del total" class="text-right tabular-nums text-slate-600">
                                    {{ $c->activo && $suma_pesos > 0 ? number_format((float) $c->peso / $suma_pesos * 100, 1).' %' : 'Sin peso' }}
                                </td>
                                <td data-etiqueta="Activo" class="text-center">
                                    @if ($esAdmin)
                                        <input type="checkbox" name="activos[{{ $c->id_criterio }}]" value="1" @checked($c->activo) aria-label="Criterio {{ $c->nombre }} activo"
                                               class="rounded border-slate-300 text-brand-700 focus:ring-brand-600">
                                    @else
                                        {{ $c->activo ? 'Sí' : 'No' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($esAdmin)
                <div class="px-5 py-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-end gap-3">
                    <div class="flex-1">
                        <label for="motivo-pesos" class="block text-xs font-semibold text-slate-700 mb-1.5">Motivo del cambio de pesos</label>
                        <input id="motivo-pesos" name="motivo" type="text" required minlength="5" maxlength="200" value="{{ old('motivo') }}"
                               placeholder="Ej.: Pesos aprobados en el acta 03-2026 del Comité de Gobierno Digital" class="sig-input">
                    </div>
                    <button type="submit" class="sig-btn-primary h-[38px]"><x-icon name="save" class="w-4 h-4" />Guardar pesos</button>
                </div>
            @endif
        </form>
    </section>

    @if ($esAdmin)
        <x-ventana id="ventana-elegir" titulo="¿Qué proyecto desea calificar?" icono="star" tono="ambar" ancho="md">
            <ul class="space-y-1.5">
                @foreach ($filas->sortBy('codigo_pgd') as $f)
                    <li><a href="{{ route('priorizacion.calificar', $f['id_proyecto']) }}" data-ventana="Calificar proyecto" class="flex items-center gap-3 rounded-xl border border-slate-200 px-3.5 py-3 hover:border-brand-400 hover:bg-brand-50/50 transition-colors">
                        <span class="sig-codigo">{{ $f['codigo_pgd'] }}</span>
                        <span class="min-w-0 flex-1 text-sm font-semibold text-slate-900 leading-snug">{{ $f['nombre'] }}</span>
                        <span class="text-xs whitespace-nowrap {{ $f['completo'] ? 'text-energy-700' : 'text-amber-800' }}">{{ $f['completo'] ? number_format($f['puntaje'], 1).' puntos' : 'Faltan '.$f['faltantes'] }}</span>
                        <x-icon name="chevron-right" class="w-4 h-4 text-slate-500" />
                    </a></li>
                @endforeach
            </ul>
        </x-ventana>
    @endif
</div>
@endsection
