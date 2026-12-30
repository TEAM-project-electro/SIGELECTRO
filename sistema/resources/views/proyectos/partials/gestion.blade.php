{{-- Valor ganado, riesgos, documentos, beneficios e historial. Recibe $gestion (FichaGerencialService) y $proyecto. --}}
@php
    $puede = Gate::allows('gestionar-proyecto', $proyecto);
    $esAdmin = Gate::allows('administrar-cartera');
    $abierto = $proyecto->estado !== 'Cerrado';
    $vg = $gestion['valor_ganado'];
    $soles = fn ($v) => $v === null ? 'Sin dato' : 'S/ '.number_format((float) $v, 2);
    $variante = ['Crítico' => 'danger', 'Medio' => 'warning', 'Bajo' => 'success'];
    $icoRiesgo = ['Crítico' => ['triangle-alert', 'rojo'], 'Medio' => ['circle-alert', 'ambar'], 'Bajo' => ['shield-check', 'verde']];
@endphp


    {{-- ===================== AVANCE Y VALOR GANADO ===================== --}}
    <div id="panel-avance" aria-labelledby="tab-avance" x-show="pestana === 'avance'" x-cloak class="sig-panel p-5 space-y-5" role="tabpanel">
        <div class="flex flex-wrap items-start justify-between gap-3">
        <h2 class="text-base font-bold text-slate-900">Avance y valor ganado</h2>
        @if ($esAdmin && $abierto && $vg['hitos']->isNotEmpty())<button type="button" data-abrir="ventana-pesos" class="sig-btn-secondary"><x-icon name="scale" class="w-4 h-4" />Ajustar pesos</button>@endif
        </div>
        <p class="text-sm text-slate-600 !mt-1">
            Evaluado al <span class="tabular-nums font-semibold">{{ $vg['fecha'] }}</span>{{ $vg['fecha_corte'] ? ' (último corte del proyecto)' : '' }}.
            El avance físico pondera los hitos de línea base cerrados{{ $vg['ponderado'] ? ($demostrativo ? ' con pesos demostrativos' : ' con los pesos aprobados') : '; sin pesos aprobados usa igual peso para todos' }}.
        </p>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ([
                ['Avance físico', $vg['avance_fisico'] !== null ? number_format($vg['avance_fisico'], 2).' %' : 'Sin dato', $vg['ponderado'] ? 'Ponderado' : 'Sin ponderar'],
                ['Valor ganado (EV)', $soles($vg['ev']), 'Avance por presupuesto vigente'],
                ['Valor planificado (PV)', $soles($vg['pv']), 'Plan acumulado del corte'],
                ['Costo real (AC)', $soles($vg['ac']), 'Gasto acumulado del corte'],
            ] as [$titulo, $valor, $nota])
                <div class="rounded-xl border border-slate-200 p-3.5">
                    <p class="text-xs font-semibold text-slate-600">{{ $titulo }}</p>
                    <p class="text-base font-bold text-slate-900 tabular-nums mt-1">{{ $valor }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $nota }}</p>
                </div>
            @endforeach
        </div>

        @if ($vg['motivo_sin_indices'])
            <x-alert type="info">SPI, CPI y EAC no se calculan: {{ $vg['motivo_sin_indices'] }} Sin esa base, un índice parecería exacto sin serlo.</x-alert>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach ([
                    ['SPI (cronograma)', $vg['spi'], $vg['spi'] >= 1 ? 'Avanza igual o mejor que lo planificado.' : 'Avanza más lento que lo planificado.'],
                    ['CPI (costo)', $vg['cpi'], $vg['cpi'] >= 1 ? 'Cada sol gastado rinde lo previsto o más.' : 'Cada sol gastado rinde menos de lo previsto.'],
                ] as [$titulo, $valor, $lectura])
                    <div class="rounded-xl border p-3.5 {{ $valor >= 1 ? 'border-energy-100 bg-energy-50/50' : ($valor >= 0.9 ? 'border-amber-200 bg-amber-50/50' : 'border-rose-200 bg-rose-50/50') }}">
                        <p class="text-xs font-semibold text-slate-600">{{ $titulo }}</p>
                        <p class="text-2xl font-bold text-slate-900 tabular-nums mt-0.5">{{ number_format($valor, 2) }}</p>
                        <p class="text-xs text-slate-600 mt-0.5">{{ $lectura }}</p>
                    </div>
                @endforeach
                <div class="rounded-xl border border-slate-200 p-3.5">
                    <p class="text-xs font-semibold text-slate-600">EAC (costo estimado al terminar)</p>
                    <p class="text-base font-bold text-slate-900 tabular-nums mt-1">{{ $soles($vg['eac']) }}</p>
                    <p class="text-xs {{ $vg['vac'] < 0 ? 'text-rose-700' : 'text-slate-600' }} mt-0.5">Variación al terminar: {{ $soles($vg['vac']) }}</p>
                </div>
            </div>
        @endif

        <div class="space-y-2.5">
            <h3 class="text-sm font-bold text-slate-900">Peso de cada hito de línea base</h3>
            @if ($vg['hitos']->isEmpty())
                <p class="text-sm text-slate-600">El proyecto no tiene hitos de línea base.</p>
            @else
                <ul class="rounded-xl border border-slate-200 divide-y divide-slate-100 text-sm">
                    @foreach ($vg['hitos'] as $h)
                        <li class="px-3.5 py-2.5 grid grid-cols-[auto_1fr_auto] sm:grid-cols-[auto_1fr_8rem_4.5rem] items-center gap-3">
                            <x-icon :name="$h->fecha_cierre ? 'circle-check' : 'circle-dot'" class="w-5 h-5 {{ $h->fecha_cierre ? 'text-energy-600' : 'text-slate-500' }}" />
                            <span class="min-w-0"><span class="block text-slate-900">{{ $h->descripcion }}</span><span class="block text-xs text-slate-600 tabular-nums">Previsto {{ $h->fecha_prevista }}, {{ $h->fecha_cierre ? 'cerrado '.$h->fecha_cierre : 'sin cerrar' }}</span></span>
                            <span class="hidden sm:block h-2 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true"><span class="block h-full rounded-full {{ $h->fecha_cierre ? 'bg-energy-500' : 'bg-slate-400' }}" style="width: {{ (float) $h->peso }}%"></span></span>
                            <span class="tabular-nums font-semibold text-right">{{ $h->peso !== null ? number_format((float) $h->peso, 2).' %' : 'Sin peso' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @if ($esAdmin && $abierto && $vg['hitos']->isNotEmpty())
        <x-ventana id="ventana-pesos" titulo="Ajustar los pesos de los hitos" icono="scale" tono="violeta" descripcion="Los pesos deben sumar 100. Un hito con más peso aporta más al avance físico.">
            <form method="POST" action="{{ route('proyectos.pesos', $proyecto) }}"
                  x-data="{ pesos: @js($vg['hitos']->mapWithKeys(fn ($h) => [$h->id_hito => $h->peso !== null ? (float) $h->peso : round(100 / max(1, $vg['hitos']->count()), 2)])), get suma() { return Object.values(this.pesos).reduce((a, b) => a + (+b || 0), 0) } }">
                @csrf
                @method('PUT')
                <div class="space-y-3">
                    @foreach ($vg['hitos'] as $h)
                        <div class="grid grid-cols-[1fr_6rem] items-center gap-x-4 gap-y-1">
                            <label for="peso-hito-{{ $h->id_hito }}" class="text-sm font-medium text-slate-900">{{ $h->descripcion }}</label>
                            <input id="peso-hito-{{ $h->id_hito }}" type="number" step="0.01" min="0.01" max="100" required name="pesos[{{ $h->id_hito }}]" x-model.number="pesos[{{ $h->id_hito }}]" class="sig-input text-right tabular-nums row-span-2">
                            <input type="range" min="1" max="100" step="1" x-model.number="pesos[{{ $h->id_hito }}]" class="w-full accent-brand-600" aria-label="Peso de {{ $h->descripcion }}">
                        </div>
                    @endforeach
                </div>
                <p class="mt-4 rounded-lg px-3.5 py-2.5 text-sm font-semibold tabular-nums" :class="Math.abs(suma - 100) < 0.01 ? 'bg-energy-50 text-energy-700' : 'bg-rose-50 text-rose-700'" aria-live="polite">Suma: <span x-text="suma.toFixed(2)"></span> de 100</p>
                <x-campo etiqueta="Motivo del cambio" para="motivo-pesos-hitos" obligatorio class="mt-4"><input id="motivo-pesos-hitos" name="motivo" required minlength="5" maxlength="200" class="sig-input" placeholder="Ej.: pesos acordados con el responsable según esfuerzo"></x-campo>
                <x-pie-ventana boton="Guardar pesos" />
            </form>
        </x-ventana>
    @endif

    {{-- ===================== RIESGOS ===================== --}}
    <div id="panel-riesgos" aria-labelledby="tab-riesgos" x-show="pestana === 'riesgos'" x-cloak class="sig-panel p-5 space-y-5" role="tabpanel">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-base font-bold text-slate-900">Riesgos e incidencias ({{ $gestion['riesgos']->count() }})</h2>
            @if ($puede)<a href="{{ route('riesgos.create', ['proyecto' => $proyecto->id_proyecto]) }}" data-ventana="Registrar riesgo o incidencia" class="sig-btn-primary"><x-icon name="plus" class="w-4 h-4" />Registrar riesgo</a>@endif
        </div>
        <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
            <div class="xl:col-span-4">@include('riesgos.partials.matriz', ['matriz' => $gestion['matriz'], 'parametros' => $gestion['parametros']])</div>
            <ul class="xl:col-span-8 space-y-3">
                @forelse ($gestion['riesgos'] as $g)
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 {{ $g->estado === 'Cerrado' ? 'opacity-70' : '' }}">
                        <x-icon-tile :icon="$g->tipo === 'Incidencia' ? 'zap' : 'shield-alert'" :tono="$icoRiesgo[$g->nivel][1]" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-900 leading-snug">{{ $g->descripcion }}</p>
                            <p class="text-sm text-slate-700 mt-1"><span class="font-medium">Respuesta:</span> {{ $g->plan_respuesta }}</p>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5 mt-2 text-xs text-slate-600"><x-badge size="sm" :variant="$variante[$g->nivel]" :icon="$icoRiesgo[$g->nivel][0]">{{ $g->nivel }}, {{ $g->probabilidad }} × {{ $g->impacto }}</x-badge><span>{{ $g->tipo }}, {{ mb_strtolower($g->estado) }}</span><span>A cargo de {{ $g->dueno }}</span><span class="tabular-nums">Desde {{ $g->fecha_identificacion }}{{ $g->fecha_cierre ? ' hasta '.$g->fecha_cierre : '' }}</span></div>
                        </div>
                        @if ($puede)<x-accion icono="pencil" tono="azul" texto="Actualizar el riesgo" :href="route('riesgos.edit', $g->id_riesgo)" data-ventana="Actualizar riesgo" class="shrink-0" />@endif
                    </li>
                @empty
                    <li class="py-10"><x-vacio icono="shield-check" texto="Sin riesgos ni incidencias registrados." /></li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- ===================== DOCUMENTOS ===================== --}}
    <div id="panel-documentos" aria-labelledby="tab-documentos" x-show="pestana === 'documentos'" x-cloak class="sig-panel overflow-hidden" role="tabpanel">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="text-base font-bold text-slate-900">Documentos ({{ $gestion['documentos']->count() }})</h2><p class="text-xs text-slate-600">No se modifican ni se borran: cada archivo queda con su huella SHA-256.</p></div>
            @if ($puede)<button type="button" data-abrir="ventana-documento" class="sig-btn-primary"><x-icon name="upload" class="w-4 h-4" />Registrar documento</button>@endif
        </div>
        @if ($gestion['documentos']->isEmpty())
            <div class="py-12 px-5"><x-vacio icono="paperclip" texto="Sin documentos registrados." /></div>
        @else
            <div class="overflow-x-auto">
                <table class="sig-tabla">
                    <thead><tr><th>Documento</th><th>Hito</th><th class="text-right">Tamaño</th><th>Registro</th><th class="text-right">Acciones</th></tr></thead>
                    <tbody>
                        @foreach ($gestion['documentos'] as $d)
                            <tr>
                                <td class="sig-celda-principal"><div class="flex items-center gap-3"><x-icon-tile icon="file-text" tono="turquesa" size="sm" /><div class="min-w-0"><p class="font-semibold text-slate-900">{{ $d->titulo }}</p><p class="text-xs text-slate-600 break-all" title="SHA-256 {{ $d->hash_sha256 }}">{{ $d->tipo }}, {{ $d->nombre_original }}, huella {{ substr($d->hash_sha256, 0, 12) }}</p></div></div></td>
                                <td data-etiqueta="Hito" class="text-slate-700">{{ $d->hito ?? 'Ninguno' }}</td>
                                <td data-etiqueta="Tamaño" class="text-right tabular-nums whitespace-nowrap">{{ number_format($d->tamano / 1024, 0) }} KB</td>
                                <td data-etiqueta="Registro"><div><p class="text-slate-800">{{ $d->responsable }}</p><p class="text-xs text-slate-600 tabular-nums">{{ $d->fecha_hora }}</p></div></td>
                                <td class="sig-celda-acciones text-right"><x-accion icono="download" tono="azul" texto="Descargar {{ $d->titulo }}" :href="route('documentos.descargar', $d->id_documento)" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if ($puede)
        <x-ventana id="ventana-documento" titulo="Registrar documento" icono="upload" tono="turquesa" descripcion="Una vez registrado, no se puede modificar ni borrar.">
            <form method="POST" action="{{ route('proyectos.documentos.store', $proyecto) }}" enctype="multipart/form-data">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-campo etiqueta="Título" para="doc-titulo" obligatorio class="sm:col-span-2"><input id="doc-titulo" name="titulo" required minlength="3" maxlength="150" class="sig-input" placeholder="Ej.: Acta de conformidad de la etapa 1"></x-campo>
                    <x-campo etiqueta="Tipo" para="doc-tipo" obligatorio><select id="doc-tipo" name="tipo" class="sig-input">@foreach (\App\Http\Controllers\GestionProyectoController::TIPOS_DOCUMENTO as $t)<option>{{ $t }}</option>@endforeach</select></x-campo>
                    <x-campo etiqueta="Hito relacionado (opcional)" para="doc-hito"><select id="doc-hito" name="id_hito" class="sig-input"><option value="">Ninguno</option>@foreach ($proyecto->hitos as $h)<option value="{{ $h->id_hito }}">{{ \Illuminate\Support\Str::limit($h->descripcion, 60) }}</option>@endforeach</select></x-campo>
                    <x-campo etiqueta="Archivo" para="doc-archivo" obligatorio ayuda="PDF, Office, imagen, TXT o CSV. Máximo 10 MB." class="sm:col-span-2"><input id="doc-archivo" name="archivo" type="file" required accept=".pdf,.docx,.xlsx,.pptx,.png,.jpg,.jpeg,.txt,.csv" class="block w-full text-sm text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-800 border border-slate-300 rounded-lg p-1 bg-white"></x-campo>
                </div>
                <x-pie-ventana boton="Registrar documento" icono="upload" />
            </form>
        </x-ventana>
    @endif

    {{-- ===================== BENEFICIOS ===================== --}}
    <div id="panel-beneficios" aria-labelledby="tab-beneficios" x-show="pestana === 'beneficios'" x-cloak class="sig-panel p-5 space-y-5" role="tabpanel">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div><h2 class="text-base font-bold text-slate-900">Beneficios ({{ $gestion['beneficios']->count() }})</h2>@if ((int) $gestion['parametros']['exigir_acta_cierre'] === 1 && $abierto)<p class="text-xs text-slate-600">El proyecto no se cierra sin un acta adjunta y al menos un beneficio planificado.</p>@endif</div>
            @if ($puede)<button type="button" data-abrir="ventana-beneficio" class="sig-btn-primary"><x-icon name="plus" class="w-4 h-4" />Planificar beneficio</button>@endif
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @forelse ($gestion['beneficios'] as $b)
                @php $medido = $b->logro !== null; @endphp
                <article class="rounded-xl border border-slate-200 p-4 flex flex-col gap-3">
                    <div class="flex items-start gap-3">
                        <x-icon-tile icon="trophy" tono="verde" />
                        <div class="min-w-0 flex-1"><h3 class="text-sm font-bold text-slate-900">{{ $b->indicador }}</h3><p class="text-sm text-slate-600">{{ $b->descripcion }}</p></div>
                        <x-badge :variant="!$medido ? 'neutral' : ($b->logro >= 100 ? 'success' : ($b->logro >= 70 ? 'warning' : 'danger'))">{{ $medido ? 'Logro '.number_format($b->logro, 1).' %' : 'Sin medir' }}</x-badge>
                    </div>
                    <dl class="grid grid-cols-3 gap-2 text-center text-xs text-slate-600 rounded-lg bg-slate-50 py-2.5 tabular-nums">
                        <div><dd class="text-base font-bold text-slate-900">{{ (float) $b->linea_base }}</dd><dt>línea base</dt></div>
                        <div><dd class="text-base font-bold text-slate-900">{{ $b->valor_logrado !== null ? (float) $b->valor_logrado : 'Sin dato' }}</dd><dt>logrado</dt></div>
                        <div><dd class="text-base font-bold text-slate-900">{{ (float) $b->meta }}</dd><dt>meta</dt></div>
                    </dl>
                    <div class="h-2 rounded-full bg-slate-100 overflow-hidden" aria-hidden="true">@if($medido)<div class="h-full rounded-full {{ $b->logro >= 100 ? 'bg-energy-500' : ($b->logro >= 70 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ max(0, min(100, $b->logro)) }}%"></div>@endif</div>
                    <div class="flex items-center justify-between gap-3 mt-auto"><p class="text-xs text-slate-600 tabular-nums">Unidad: {{ $b->unidad }}{{ $b->fecha_medicion ? '. Medido el '.$b->fecha_medicion : '' }}</p>@if ($puede)<button type="button" data-abrir="ventana-medir-{{ $b->id_beneficio }}" class="sig-btn-secondary"><x-icon name="gauge" class="w-4 h-4" />Registrar medición</button>@endif</div>
                </article>
            @empty
                <div class="lg:col-span-2 py-8"><x-vacio icono="trophy" texto="Sin beneficios planificados." /></div>
            @endforelse
        </div>
    </div>
    @if ($puede)
        <x-ventana id="ventana-beneficio" titulo="Planificar beneficio" icono="trophy" tono="verde" descripcion="Qué debe mejorar gracias al proyecto y cómo se medirá.">
            <form method="POST" action="{{ route('proyectos.beneficios.store', $proyecto) }}">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-campo etiqueta="Indicador" para="ben-ind" obligatorio><input id="ben-ind" name="indicador" required minlength="3" maxlength="120" class="sig-input" placeholder="Ej.: Tiempo de atención de trámites"></x-campo>
                    <x-campo etiqueta="Unidad" para="ben-uni" obligatorio><input id="ben-uni" name="unidad" required maxlength="30" class="sig-input" placeholder="Ej.: días"></x-campo>
                    <x-campo etiqueta="Descripción" para="ben-desc" obligatorio class="sm:col-span-2"><input id="ben-desc" name="descripcion" required minlength="5" maxlength="200" class="sig-input"></x-campo>
                    <x-campo etiqueta="Línea base (valor actual)" para="ben-base" obligatorio><input id="ben-base" name="linea_base" type="number" step="0.01" required class="sig-input tabular-nums"></x-campo>
                    <x-campo etiqueta="Meta" para="ben-meta" obligatorio><input id="ben-meta" name="meta" type="number" step="0.01" required class="sig-input tabular-nums"></x-campo>
                </div>
                <x-pie-ventana boton="Registrar beneficio" />
            </form>
        </x-ventana>
        @foreach ($gestion['beneficios'] as $b)
            <x-ventana id="ventana-medir-{{ $b->id_beneficio }}" titulo="Registrar medición" icono="gauge" tono="verde" ancho="sm" descripcion="{{ $b->indicador }}: de {{ (float) $b->linea_base }} a {{ (float) $b->meta }} {{ $b->unidad }}">
                <form method="POST" action="{{ route('beneficios.medir', $b->id_beneficio) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <x-campo etiqueta="Valor logrado ({{ $b->unidad }})" para="logrado-{{ $b->id_beneficio }}" obligatorio class="!mt-0"><input id="logrado-{{ $b->id_beneficio }}" name="valor_logrado" type="number" step="0.01" required class="sig-input tabular-nums"></x-campo>
                    <x-campo etiqueta="Fecha de la medición" para="fmed-{{ $b->id_beneficio }}" obligatorio><input id="fmed-{{ $b->id_beneficio }}" name="fecha_medicion" type="date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="sig-input tabular-nums"></x-campo>
                    <x-campo etiqueta="Observación (opcional)" para="obs-{{ $b->id_beneficio }}"><input id="obs-{{ $b->id_beneficio }}" name="observacion" maxlength="250" class="sig-input"></x-campo>
                    <x-pie-ventana boton="Guardar medición" />
                </form>
            </x-ventana>
        @endforeach
    @endif

    {{-- ===================== HISTORIAL ===================== --}}
    <div id="panel-historial" aria-labelledby="tab-historial" x-show="pestana === 'historial'" x-cloak class="sig-panel overflow-hidden" role="tabpanel">
        <div class="px-5 py-3.5 border-b border-slate-200"><h2 class="text-base font-bold text-slate-900">Historial del proyecto</h2><p class="text-xs text-slate-600">Últimos {{ $gestion['historial']->count() }} cambios del proyecto y todo lo que contiene</p></div>
        @if ($gestion['historial']->isEmpty())
            <div class="py-12 px-5"><x-vacio icono="history" texto="Sin cambios registrados." /></div>
        @else
            <ol class="divide-y divide-slate-100">
                @foreach ($gestion['historial'] as $h)
                    @php
                        [$entidad, $icoE, $tonoE] = \App\Support\Presentacion::entidad($h->tabla_afectada);
                        [$tipoC, $icoC, $varC] = \App\Support\Presentacion::accion($h->campo);
                    @endphp
                    <li class="flex items-start gap-3 px-5 py-3.5">
                        <x-icon-tile :icon="$icoE" :tono="$tonoE" size="sm" />
                        <div class="min-w-0 flex-1 text-sm">
                            <p class="flex flex-wrap items-center gap-2 font-semibold text-slate-900">{{ $entidad }} n.º {{ $h->id_registro }}<x-badge size="sm" :variant="$varC" :icon="$icoC">{{ $tipoC }}</x-badge></p>
                            <p class="text-slate-700 mt-0.5 break-words">@if ($tipoC === 'Modificación'){{ \App\Support\Presentacion::campo($h->campo) }}: @if ($h->valor_anterior !== null)<del class="text-slate-600">{{ \Illuminate\Support\Str::limit($h->valor_anterior, 60) }}</del> <x-icon name="arrow-right" class="inline w-3.5 h-3.5 text-slate-500" label="cambió a" /> @endif @endif<span class="font-medium">{{ \Illuminate\Support\Str::limit($h->valor_nuevo ?? $h->valor_anterior ?? 'Vacío', 80) }}</span></p>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $h->responsable }}, <span class="tabular-nums">{{ $h->fecha_hora }}</span>{{ $h->motivo ? '. Motivo: '.$h->motivo : '' }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
