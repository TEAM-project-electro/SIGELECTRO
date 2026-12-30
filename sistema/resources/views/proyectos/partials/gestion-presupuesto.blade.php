{{-- Presupuesto vigente, compromisos y versiones. Recibe $gestion (FichaGerencialService) y $proyecto. --}}
@php
    $esAdmin = Gate::allows('administrar-cartera');
    $pp = $gestion['presupuesto'];
    $soles = fn ($v) => $v === null ? 'Sin dato' : 'S/ '.number_format((float) $v, 2);
@endphp


    <section class="sig-panel p-5 space-y-5" aria-labelledby="titulo-presupuesto">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 id="titulo-presupuesto" class="text-base font-bold text-slate-900">Presupuesto vigente y compromisos</h2>
            @if ($esAdmin)<button type="button" data-abrir="ventana-compromiso" class="sig-btn-secondary"><x-icon name="plus" class="w-4 h-4" />Registrar compromiso</button>@endif
        </div>
        <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
            @foreach ([
                ['Aprobado inicial', $pp['inicial'], 'Primera versión registrada'],
                ['Vigente', $pp['vigente'], count($pp['versiones']) > 1 ? (count($pp['versiones']) - 1).(count($pp['versiones']) === 2 ? ' modificación' : ' modificaciones') : 'Sin modificaciones'],
                ['Comprometido', $pp['comprometido'], 'Compromisos vigentes: '.$pp['compromisos']->where('estado', 'Vigente')->count()],
                ['Devengado', $pp['devengado'], $pp['fecha_devengado'] ? 'Corte del '.$pp['fecha_devengado'] : 'Sin cortes'],
                ['Por comprometer', $pp['por_comprometer'], 'Vigente menos comprometido'],
            ] as [$titulo, $valor, $nota])
                <div class="rounded-xl border border-slate-200 p-3.5">
                    <p class="text-xs font-semibold text-slate-600">{{ $titulo }}</p>
                    <p class="text-base font-bold text-slate-900 tabular-nums mt-1">{{ $soles($valor) }}</p>
                    <p class="text-xs text-slate-600 mt-0.5">{{ $nota }}</p>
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
                <div class="flex flex-wrap gap-x-4 mt-1.5 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-brand-700" aria-hidden="true"></span>Devengado {{ number_format($pctDev, 1) }} %</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-sm bg-brand-200" aria-hidden="true"></span>Comprometido {{ number_format($pctComp, 1) }} %</span>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-5">
            <div class="space-y-2">
                <h3 class="text-sm font-bold text-slate-900">Compromisos (órdenes, contratos)</h3>
                @if ($pp['compromisos']->isEmpty())
                    <p class="text-xs text-slate-500">Sin compromisos registrados.</p>
                @else
                    <ul class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                        @foreach ($pp['compromisos'] as $c)
                            <li class="px-3.5 py-2.5 text-xs {{ $c->estado === 'Anulado' ? 'opacity-60' : '' }}">
                                <div class="flex items-center gap-3">
                                    <x-icon-tile icon="handshake" :tono="$c->estado === 'Anulado' ? 'rojo' : 'ambar'" size="sm" />
                                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-900">{{ $c->descripcion }}</p><p class="text-xs text-slate-600">{{ $c->documento }}, {{ $c->fecha }}, {{ $c->responsable }}@if($c->estado === 'Anulado'), <span class="font-semibold text-rose-700">anulado</span>@endif</p></div>
                                    <span class="text-sm tabular-nums font-semibold whitespace-nowrap {{ $c->estado === 'Anulado' ? 'line-through' : '' }}">{{ $soles($c->monto) }}</span>
                                    @if ($esAdmin && $c->estado === 'Vigente')
                                        <form method="POST" action="{{ route('compromisos.anular', $c->id_compromiso) }}" data-tono="peligro" data-boton="Sí, anular" data-confirmar="¿Está seguro de que desea anular este compromiso?" data-detalle="{{ $c->documento }} por {{ $soles($c->monto) }}. Seguirá en el historial como anulado." data-motivo="motivo" data-etiqueta-motivo="Motivo (al menos 5 caracteres)">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="motivo" value="">
                                            <x-accion icono="circle-x" tono="rojo" type="submit" texto="Anular el compromiso" />
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="space-y-2">
                <h3 class="text-sm font-bold text-slate-900">Versiones del presupuesto</h3>
                <ol class="divide-y divide-slate-100 rounded-xl border border-slate-200">
                    @foreach ($pp['versiones']->sortByDesc('version') as $v)
                        <li class="px-3.5 py-2.5 text-xs">
                            <div class="flex justify-between gap-2">
                                <span class="font-semibold text-slate-800">v{{ $v->version }}
                                    @if ($v->monto_anterior !== null)
                                        <span class="font-normal text-slate-500 tabular-nums">{{ $soles($v->monto_anterior) }} a</span>
                                    @endif
                                </span>
                                <span class="tabular-nums font-semibold">{{ $soles($v->monto) }}</span>
                            </div>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $v->fecha_hora }}, {{ $v->responsable }}{{ $v->motivo ? '. '.$v->motivo : '' }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    @if ($esAdmin)
        <x-ventana id="ventana-compromiso" titulo="Registrar compromiso" icono="handshake" tono="ambar" descripcion="Orden de compra, contrato u otro documento que reserva presupuesto.">
            <form method="POST" action="{{ route('proyectos.compromisos.store', $proyecto) }}">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <x-campo etiqueta="Documento" para="comp-doc" obligatorio><input id="comp-doc" name="documento" required maxlength="60" class="sig-input" placeholder="Ej.: OC-2026-0045"></x-campo>
                    <x-campo etiqueta="Monto (S/)" para="comp-monto" obligatorio><input id="comp-monto" name="monto" type="number" step="0.01" min="0.01" required class="sig-input tabular-nums"></x-campo>
                    <x-campo etiqueta="Descripción" para="comp-desc" obligatorio class="sm:col-span-2"><input id="comp-desc" name="descripcion" required minlength="5" maxlength="200" class="sig-input"></x-campo>
                    <x-campo etiqueta="Fecha" para="comp-fecha" obligatorio><input id="comp-fecha" name="fecha" type="date" required value="{{ now()->toDateString() }}" class="sig-input tabular-nums"></x-campo>
                </div>
                <x-pie-ventana boton="Registrar compromiso" />
            </form>
        </x-ventana>
    @endif
