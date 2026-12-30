<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }} - Electrocentro S. A.</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('reportes.partials.estilo')
</head>
@php
    $contexto = $datos['contexto'];
    $resumen = $datos['resumen'];
    $proyectos = collect($datos['proyectos']);
    $montoTotal = (float) $resumen['monto_total_cartera'];
    $incluye = fn ($s) => in_array($s, $secciones, true);
    $numero = 0;
    $soles = fn ($n) => number_format((float) $n, 2);
    $ancho = fn ($n) => number_format(max(0, min(100, (float) $n)), 1, '.', '');
    $hito = $resumen['avance_hitos'];
    $retraso = $resumen['proyectos_retraso'];
    $desvio = $resumen['desviacion_presupuestal'];
    $ejecutado = $desvio['presupuesto_planificado'] > 0 ? $desvio['gasto_acumulado'] / $desvio['presupuesto_planificado'] * 100 : null;
@endphp
<body class="bg-slate-100 min-h-screen p-3 md:p-6 antialiased font-sans">

    <div class="no-print {{ $orientacion === 'portrait' ? 'max-w-[210mm]' : 'max-w-[297mm]' }} mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-xl border border-slate-200">
        <a href="{{ route('reportes.index', request()->query()) }}" class="sig-btn-secondary"><x-icon name="sliders-horizontal" class="w-4 h-4" />Cambiar contenido</a>
        <div class="flex flex-wrap items-center gap-2">
            <nav class="sig-segmento" aria-label="Tinta del reporte">@foreach(['gris' => 'Blanco y negro', 'color' => 'Color'] as $t => $n)<a href="{{ route('reportes.imprimir', array_merge(request()->query(), ['tinta' => $t])) }}" @if($tinta === $t) aria-current="true" @endif>{{ $n }}</a>@endforeach</nav>
            <a href="{{ route('reportes.csv', request()->query()) }}" class="sig-btn-secondary"><x-icon name="file-spreadsheet" class="w-4 h-4" />Descargar CSV</a>
            <button type="button" onclick="window.print()" class="sig-btn-primary"><x-icon name="printer" class="w-4 h-4" />Imprimir o guardar como PDF</button>
        </div>
    </div>

    <main class="rep {{ $tinta }}">
        <header>
            <div class="rep-cabecera">
                <img src="{{ asset('images/logo-electrocentro.png') }}" alt="ELECTROCENTRO S. A." width="165" height="34">
                <p><b>Seguimiento del Plan de Gobierno Digital</b>SIGELECTRO, cartera 2023 a 2026</p>
            </div>
            <div class="rep-titulo"><h1>{{ $titulo }}</h1><span class="rep-sello">DATOS DEMOSTRATIVOS</span></div>
            <dl class="rep-ficha">
                <div><dt>Fecha de los datos</dt><dd class="num">{{ $contexto['fecha_corte'] }}</dd></div>
                <div><dt>Modalidad</dt><dd>{{ $contexto['modo'] === 'CORTE_COMUN' ? 'Todos en la misma fecha' : 'Último reporte de cada proyecto' }}<small>{{ $contexto['modo'] }}</small></dd></div>
                <div><dt>Origen de los datos</dt><dd>{{ $origen === 'DW' ? 'Data Mart analítico' : 'Base operativa' }}<small>Revisión v{{ $revision_actual }}</small></dd></div>
                <div><dt>Emitido</dt><dd class="num">{{ $fecha_emision }}<small>Hora de Lima</small></dd></div>
                <div class="ancho"><dt>Proyectos incluidos</dt><dd>{{ $proyectos->count() }} {{ $filtros_texto === [] ? '(toda la cartera)' : '('.implode('; ', $filtros_texto).')' }}</dd></div>
                <div class="ancho"><dt>Emitido por</dt><dd>{{ $usuario_emisor }}</dd></div>
            </dl>
            @if($revision_discrepancia)
                <p class="rep-nota"><strong>Aviso de concurrencia:</strong> Los datos cambiaron después de abrir la consulta (versión previa: v{{ $revision_esperada }}, versión actual: v{{ $revision_actual }}).</p>
            @endif
            @if($observaciones)
                <div class="rep-nota"><strong>Observaciones</strong><div class="whitespace-pre-line">{{ $observaciones }}</div></div>
            @endif
        </header>

        @if($incluye('indicadores'))
        <section class="rep-seccion">
            <h2><span>{{ ++$numero }}</span>Indicadores principales</h2>
            <dl class="rep-cifras">
                <div class="k-avance"><dt>Avance Hitos (LB)</dt><dd><b>{{ $hito['valor_formateado'] }}</b><i class="rep-barra"><i style="width:{{ $ancho($hito['valor']) }}%"></i></i><span>{{ $hito['numerador'] }} de {{ $hito['denominador'] }} hitos concluidos</span></dd></div>
                <div class="k-retraso"><dt>Proyectos con Retraso</dt><dd><b class="{{ $retraso['numerador'] ? 'alerta' : '' }}">{{ $retraso['valor_formateado'] }}</b><i class="rep-barra"><i style="width:{{ $ancho($retraso['valor']) }}%"></i></i><span>{{ $retraso['numerador'] }} de {{ $retraso['denominador'] }} activos con línea base</span></dd></div>
                <div class="k-desvio"><dt>Desviación Presupuestal</dt><dd><b>{{ $desvio['valor_formateado'] }}</b><i class="rep-barra"><i style="width:{{ $ancho($ejecutado) }}%"></i></i><span>{{ $ejecutado === null ? 'Sin cortes en la fecha' : 'Ejecutado: '.number_format($ejecutado, 1).' % del plan' }}</span></dd></div>
                <div><dt>Cartera PGD</dt><dd><b>{{ $resumen['total_proyectos'] }} {{ $resumen['total_proyectos'] === 1 ? 'proyecto' : 'proyectos' }}</b><span class="num">S/ {{ $soles($montoTotal) }}</span></dd></div>
            </dl>
            @if($proyectos->isNotEmpty())
            <div class="rep-dos">
                <div>
                    <h3>Cartera por estado</h3>
                    <div class="rep-tabla"><table>
                        <thead><tr><th>Estado</th><th class="der">Proyectos</th><th class="der">Monto (S/)</th><th>Parte del monto</th></tr></thead>
                        <tbody>
                            @foreach($por_estado as $estado => $ps)
                                @php $parte = $montoTotal > 0 ? $ps->sum('monto') / $montoTotal * 100 : 0; @endphp
                                <tr class="e-{{ Str::slug($estado) }}"><td class="cod">{{ $estado }}</td><td class="der num">{{ $ps->count() }}</td><td class="der num">{{ $soles($ps->sum('monto')) }}</td><td><span class="rep-avance"><i class="rep-barra"><i style="width:{{ $ancho($parte) }}%"></i></i><b class="num">{{ number_format($parte, 1) }} %</b></span></td></tr>
                            @endforeach
                            <tr class="total"><td>Total</td><td class="der num">{{ $proyectos->count() }}</td><td class="der num">{{ $soles($montoTotal) }}</td><td></td></tr>
                        </tbody>
                    </table></div>
                </div>
                <div>
                    <h3>Lectura de los resultados</h3>
                    <ul class="rep-lectura">@foreach($lectura as $frase)<li>{{ $frase }}</li>@endforeach</ul>
                </div>
            </div>
            @endif
        </section>
        @endif

        @if($incluye('objetivos'))
        <section class="rep-seccion junta">
            <h2><span>{{ ++$numero }}</span>Resumen por objetivo</h2>
            <div class="rep-tabla"><table>
                <thead><tr><th>Objetivo</th><th></th><th class="der">Proyectos</th><th class="der">Monto (S/)</th><th class="der">Hitos concluidos</th><th style="width:20%">Avance</th><th class="der">Vencidos</th></tr></thead>
                <tbody>
                    @forelse($por_objetivo as $o)
                        <tr><td class="cod num">{{ $o['codigo'] }}</td><td class="nom">{{ $o['descripcion'] }}</td><td class="der num">{{ $o['proyectos'] }}</td><td class="der num">{{ $soles($o['monto']) }}</td>
                            @if($o['total'])
                                <td class="der num">{{ $o['concluidos'] }} de {{ $o['total'] }}</td><td class="t-avance"><span class="rep-avance"><i class="rep-barra"><i style="width:{{ $ancho($o['concluidos'] / $o['total'] * 100) }}%"></i></i><b class="num">{{ number_format($o['concluidos'] / $o['total'] * 100, 1) }} %</b></span></td>
                            @else
                                <td class="der nada">Ninguno</td><td class="nada">Sin línea base</td>
                            @endif
                            <td class="der num">@if($o['vencidos'])<span class="rep-marca fuerte">{{ $o['vencidos'] }}</span>@else 0 @endif</td></tr>
                    @empty
                        <tr><td colspan="7" class="nada">Ningún proyecto cumple los filtros.</td></tr>
                    @endforelse
                    @if($por_objetivo->isNotEmpty())
                        @php $tot = $por_objetivo->sum('total'); $con = $por_objetivo->sum('concluidos'); @endphp
                        <tr class="total"><td colspan="2">Total</td><td class="der num">{{ $por_objetivo->sum('proyectos') }}</td><td class="der num">{{ $soles($por_objetivo->sum('monto')) }}</td><td class="der num">{{ $con }} de {{ $tot }}</td><td class="der num">{{ $tot ? number_format($con / $tot * 100, 1).' %' : '' }}</td><td class="der num">{{ $por_objetivo->sum('vencidos') }}</td></tr>
                    @endif
                </tbody>
            </table></div>
        </section>
        @endif

        @if($incluye('detalle'))
        <section class="rep-seccion rep-detalle">
            <h2><span>{{ ++$numero }}</span>Detalle por proyecto<small>Montos en soles. El guion indica que no hay registro.</small></h2>
            <div class="rep-tabla"><table>
                <thead>
                    <tr><th rowspan="2">Cód.</th><th rowspan="2">Proyecto</th><th rowspan="2">Responsable</th><th rowspan="2" class="der">Monto</th><th colspan="2" class="grupo">Hitos de línea base</th><th colspan="4" class="grupo">Presupuesto acumulado</th></tr>
                    <tr><th class="der">Concluidos</th><th class="der">Avance</th><th class="der">Corte</th><th class="der">Plan</th><th class="der">Gasto</th><th class="der">Desviación</th></tr>
                </thead>
                <tbody>
                    @forelse($por_estado as $estado => $ps)
                        <tr class="estado e-{{ Str::slug($estado) }}"><td colspan="3">{{ $estado }} ({{ $ps->count() }})</td><td class="der num">{{ $soles($ps->sum('monto')) }}</td><td colspan="6"></td></tr>
                        @foreach($ps as $p)
                            @php $f = $p['financiero']; @endphp
                            <tr>
                                <td class="cod num">{{ $p['codigo_pgd'] }}</td>
                                <td class="nom">{{ $p['nombre'] }}@if($p['hitos']['con_retraso']) <span class="rep-marca fuerte">Con retraso</span>@endif</td>
                                <td class="num">{{ $p['responsable']['nombre'] }}</td>
                                <td class="der num">{{ $soles($p['monto']) }}</td>
                                @if($p['hitos']['evaluable'])<td class="der num">{{ $p['hitos']['concluidos_lb'] }} de {{ $p['hitos']['total_lb'] }}</td><td class="der num"><b>{{ $p['hitos']['avance_formateado'] }}</b></td>@else<td class="der nada">-</td><td class="der nada">-</td>@endif
                                @if($f['tiene_corte'])
                                    <td class="der num">{{ $f['fecha_reporte'] ?? $p['fecha_evaluacion'] }}</td><td class="der num">{{ $f['presupuesto_planificado'] !== null ? $soles($f['presupuesto_planificado']) : '-' }}</td><td class="der num">{{ $f['gasto_acumulado'] !== null ? $soles($f['gasto_acumulado']) : '-' }}</td><td class="der num"><b>{{ $f['desviacion_formateada'] }}</b></td>
                                @else
                                    <td class="der nada">-</td><td class="der nada">-</td><td class="der nada">-</td><td class="der nada">-</td>
                                @endif
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="10" class="nada">Ningún proyecto cumple los filtros.</td></tr>
                    @endforelse
                    @if($proyectos->isNotEmpty())
                        <tr class="total"><td colspan="3">Total ({{ $proyectos->count() }})</td><td class="der num">{{ $soles($montoTotal) }}</td><td class="der num">{{ $hito['numerador'] }} de {{ $hito['denominador'] }}</td><td class="der num">{{ $hito['valor_formateado'] }}</td><td></td><td class="der num">{{ $soles($desvio['presupuesto_planificado']) }}</td><td class="der num">{{ $soles($desvio['gasto_acumulado']) }}</td><td class="der num">{{ $desvio['valor_formateado'] }}</td></tr>
                    @endif
                </tbody>
            </table></div>
        </section>
        @endif

        @if($incluye('vencidos'))
        <section class="rep-seccion junta">
            <h2><span>{{ ++$numero }}</span>Hitos vencidos en la fecha evaluada<small>Del más antiguo al más reciente</small></h2>
            <div class="rep-tabla"><table>
                <thead><tr><th>Cód.</th><th>Proyecto</th><th>Hito</th><th>Responsable</th><th class="der">Fecha prevista</th><th class="der">Días de atraso</th></tr></thead>
                <tbody>
                    @forelse($vencidos as $h)
                        <tr><td class="cod num">{{ $h['codigo'] }}</td><td class="nom">{{ $h['proyecto'] }}</td><td>{{ $h['hito'] }}</td><td class="num">{{ $h['responsable'] }}</td><td class="der num">{{ $h['prevista'] }}</td><td class="der num"><b class="alerta">{{ $h['dias'] }}</b></td></tr>
                    @empty
                        <tr><td colspan="6" class="nada">Ningún hito de línea base estaba vencido.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
        @endif

        @if($incluye('riesgos'))
        <section class="rep-seccion junta">
            <h2><span>{{ ++$numero }}</span>Riesgos abiertos al {{ substr($fecha_emision, 0, 10) }}<small>Del más al menos expuesto</small></h2>
            <div class="rep-tabla"><table>
                <thead><tr><th>Cód.</th><th>Nivel</th><th class="der">Exposición</th><th>Riesgo</th><th>Plan de respuesta</th><th>Dueño</th><th>Estado</th></tr></thead>
                <tbody>
                    @forelse($riesgos as $g)
                        <tr><td class="cod num">{{ $g->codigo_pgd }}</td><td><span class="rep-marca {{ ['Crítico' => 'fuerte', 'Medio' => 'media'][$g->nivel] ?? '' }}">{{ $g->nivel }}</span></td><td class="der num"><b>{{ $g->exposicion }}</b></td><td class="nom">{{ $g->descripcion }}</td><td>{{ $g->plan_respuesta }}</td><td class="num">{{ $g->dueno }}</td><td class="num">{{ $g->estado }}</td></tr>
                    @empty
                        <tr><td colspan="7" class="nada">No hay riesgos abiertos en estos proyectos.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
        </section>
        @endif

        <footer class="rep-pie">
            <dl>
                <div><dt><b>Línea base (LB):</b></dt> <dd>hitos aprobados al planificar el proyecto.</dd></div>
                <div><dt><b>Con retraso:</b></dt> <dd>proyecto activo con al menos un hito de línea base vencido.</dd></div>
                <div><dt><b>Diferencia entre gasto y plan:</b></dt> <dd>si es negativa, se gastó menos de lo planificado. No equivale a ahorro.</dd></div>
                <div><dt><b>Datos:</b></dt> <dd>proyectos y montos del PGD 2023 a 2026; hitos, cortes y riesgos demostrativos.</dd></div>
            </dl>
        </footer>
    </main>
</body>
</html>
