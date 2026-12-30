{{-- Presupuesto vigente, compromisos y versiones. Recibe $gestion (FichaGerencialService) y $proyecto. --}}
@php
    $esAdmin = Gate::allows('administrar-cartera');
    $pp = $gestion['presupuesto'];
    $soles = fn ($v) => $v === null ? '—' : 'S/ '.number_format((float) $v, 2);
    $demostrativo = \Illuminate\Support\Facades\DB::table('compromiso_presupuestal')->where('id_proyecto', $proyecto->id_proyecto)->where('documento', 'like', 'DEMO-%')->exists();
@endphp


    @if ($demostrativo)
        <p class="rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-sm text-amber-900" role="note">
            Este bloque contiene ejemplos demostrativos (pesos de hitos, compromisos, riesgos y beneficios). No son datos oficiales de la empresa.
        </p>
    @endif

    <section class="sig-panel p-5 space-y-5" aria-labelledby="titulo-presupuesto">
        <h2 id="titulo-presupuesto" class="text-base font-bold text-slate-900">Presupuesto vigente y compromisos</h2>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach ([
                ['Aprobado inicial', $pp['inicial'], 'Primera versión registrada'],
                ['Vigente', $pp['vigente'], count($pp['versiones']) > 1 ? (count($pp['versiones']) - 1).' modificación(es)' : 'Sin modificaciones'],
                ['Comprometido', $pp['comprometido'], $pp['compromisos']->where('estado', 'Vigente')->count().' compromiso(s) vigente(s)'],
                ['Devengado', $pp['devengado'], $pp['fecha_devengado'] ? 'Corte del '.$pp['fecha_devengado'] : 'Sin cortes'],
                ['Por comprometer', $pp['por_comprometer'], 'Vigente − comprometido'],
            ] as [$titulo, $valor, $nota])
                <div class="rounded-xl border border-slate-200 p-3.5">
                    <p class="text-2xs font-semibold text-slate-500">{{ $titulo }}</p>
                    <p class="text-base font-bold text-slate-900 tabular-nums mt-1">{{ $soles($valor) }}</p>
                    <p class="text-2xs text-slate-500 mt-0.5">{{ $nota }}</p>
                </div>
            @endforeach
        </div>

        @if ($pp['vigente'] > 0)
            @php
                $pctComp = min(100, $pp['comprometido'] / $pp['vigente'] * 100);
                $pctDev = min(100, $pp['devengado'] / $pp['vigente'] * 100);
            @endphp
            <div>
                <div class="relative h-3 w-full rounded-full bg-slate-100 overflow-hidden" role="img"
                     aria-label="Del presupuesto vigente: {{ number_format($pctComp, 1) }} % comprometido y {{ number_format($pctDev, 1) }} % devengado">
                    <div class="absolute inset-y-0 left-0 bg-brand-200" style="width: {{ $pctComp }}%"></div>
                    <div class="absolute inset-y-0 left-0 bg-brand-700" style="width: {{ $pctDev }}%"></div>
                </div>
                <div class="flex flex-wrap gap-x-4 mt-1.5 text-2xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-brand-700" aria-hidden="true"></span>Devengado {{ number_format($pctDev, 1) }} %</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-brand-200" aria-hidden="true"></span>Comprometido {{ number_format($pctComp, 1) }} %</span>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="space-y-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Compromisos (órdenes, contratos)</h3>
                @if ($pp['compromisos']->isEmpty())
                    <p class="text-xs text-slate-500">Sin compromisos registrados.</p>
                @else
                    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                        @foreach ($pp['compromisos'] as $c)
                            <li class="px-3.5 py-2.5 text-xs {{ $c->estado === 'Anulado' ? 'opacity-60' : '' }}">
                                <div class="flex flex-wrap justify-between gap-2">
                                    <span><span class="tabular-nums font-semibold text-slate-800">{{ $c->documento }}</span> · {{ $c->descripcion }}</span>
                                    <span class="tabular-nums font-semibold {{ $c->estado === 'Anulado' ? 'line-through' : '' }}">{{ $soles($c->monto) }}</span>
                                </div>
                                <p class="text-2xs text-slate-500 mt-0.5">{{ $c->fecha }} · {{ $c->estado }} · {{ $c->responsable }}</p>
                                @if ($esAdmin && $c->estado === 'Vigente')
                                    <details class="mt-1.5">
                                        <summary class="cursor-pointer text-2xs font-semibold text-rose-700">Anular</summary>
                                        <form method="POST" action="{{ route('compromisos.anular', $c->id_compromiso) }}" class="flex gap-2 mt-1.5">
                                            @csrf @method('PATCH')
                                            <label class="sr-only" for="motivo-anular-{{ $c->id_compromiso }}">Motivo de anulación</label>
                                            <input id="motivo-anular-{{ $c->id_compromiso }}" name="motivo" required minlength="5" maxlength="200" class="sig-input text-xs py-1.5" placeholder="Motivo de la anulación…">
                                            <button class="sig-btn-secondary py-1.5 text-rose-700">Anular</button>
                                        </form>
                                    </details>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                @if ($esAdmin)
                    <details class="rounded-xl border border-dashed border-slate-300 p-3.5">
                        <summary class="cursor-pointer text-xs font-semibold text-brand-800">Registrar compromiso</summary>
                        <form method="POST" action="{{ route('proyectos.compromisos.store', $proyecto) }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                            @csrf
                            <div><label class="block text-2xs font-semibold text-slate-700 mb-1" for="comp-doc">Documento</label><input id="comp-doc" name="documento" required maxlength="60" class="sig-input text-xs" placeholder="OC-2026-0045"></div>
                            <div><label class="block text-2xs font-semibold text-slate-700 mb-1" for="comp-monto">Monto (S/)</label><input id="comp-monto" name="monto" type="number" step="0.01" min="0.01" required class="sig-input text-xs tabular-nums"></div>
                            <div class="sm:col-span-2"><label class="block text-2xs font-semibold text-slate-700 mb-1" for="comp-desc">Descripción</label><input id="comp-desc" name="descripcion" required minlength="5" maxlength="200" class="sig-input text-xs"></div>
                            <div><label class="block text-2xs font-semibold text-slate-700 mb-1" for="comp-fecha">Fecha</label><input id="comp-fecha" name="fecha" type="date" required value="{{ now()->toDateString() }}" class="sig-input text-xs tabular-nums"></div>
                            <div class="flex items-end"><button class="sig-btn-primary w-full">Registrar</button></div>
                        </form>
                    </details>
                @endif
            </div>

            <div class="space-y-2">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Versiones del presupuesto</h3>
                <ol class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($pp['versiones']->sortByDesc('version') as $v)
                        <li class="px-3.5 py-2.5 text-xs">
                            <div class="flex justify-between gap-2">
                                <span class="font-semibold text-slate-800">v{{ $v->version }}
                                    @if ($v->monto_anterior !== null)
                                        <span class="font-normal text-slate-500 tabular-nums">{{ $soles($v->monto_anterior) }} →</span>
                                    @endif
                                </span>
                                <span class="tabular-nums font-semibold">{{ $soles($v->monto) }}</span>
                            </div>
                            <p class="text-2xs text-slate-500 mt-0.5">{{ $v->fecha_hora }} · {{ $v->responsable }}{{ $v->motivo ? ' · '.$v->motivo : '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>
