<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reporte Gerencial PGD - Electrocentro S. A.</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @media print {
            @page {
                size: A4 {{ $orientacion }};
                margin: 8mm 10mm;
            }
            body {
                background: #ffffff !important;
                color: #0f172a !important;
                font-size: 10px;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .no-print {
                display: none !important;
            }
            table {
                font-size: 9.5px;
            }
            thead {
                display: table-header-group;
            }
            tr {
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen p-4 md:p-6 antialiased font-sans">

    <!-- Barra de Acciones (No imprimible) -->
    <div class="no-print {{ $orientacion === 'portrait' ? 'max-w-4xl' : 'max-w-7xl' }} mx-auto mb-4 flex flex-wrap items-center justify-between gap-3 bg-white p-3 rounded-xl border border-slate-200">
        <a href="{{ route('reportes.index', request()->query()) }}" class="sig-btn-secondary"><x-icon name="sliders-horizontal" class="w-4 h-4" />Cambiar contenido</a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('reportes.csv', request()->query()) }}" class="sig-btn-secondary"><x-icon name="file-spreadsheet" class="w-4 h-4" />Descargar CSV</a>
            <button type="button" onclick="window.print()" class="sig-btn-primary"><x-icon name="printer" class="w-4 h-4" />Imprimir o guardar como PDF</button>
        </div>
    </div>

    <!-- Documento Imprimible -->
    <div class="{{ $orientacion === 'portrait' ? 'max-w-4xl' : 'max-w-7xl' }} mx-auto bg-white p-4 sm:p-6 rounded-xl border border-slate-200">

        <!-- Encabezado -->
        <div class="border-b border-slate-300 pb-4 mb-5">
            <div class="flex flex-wrap justify-between items-start gap-4">
                <div>
                    <p class="text-[11px] font-bold tracking-wider text-brand-900 uppercase">
                        ELECTROCENTRO S. A. &middot; SEGUIMIENTO DEL PLAN DE GOBIERNO DIGITAL
                    </p>
                    <h1 class="text-xl font-bold text-slate-900 mt-0.5">
                        {{ $titulo }}
                    </h1>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[12px] text-slate-600">
                        <span class="px-2 py-0.5 rounded font-semibold bg-amber-50 text-amber-900 border border-amber-200 text-[10px]">
                            DATOS DEMOSTRATIVOS
                        </span>
                        <span>Modalidad: <strong>{{ $datos['contexto']['modo'] }}</strong></span>
                        <span>Corte: <strong class="tabular-nums">{{ $datos['contexto']['fecha_corte'] }}</strong> ({{ $datos['contexto']['rango_fechas_texto'] }})</span>
                        <span>Origen: <strong>{{ $origen === 'DW' ? 'Data Mart Analítico' : 'Base Operativa' }}</strong></span>
                        <span>Revisión: <strong class="tabular-nums">v{{ $revision_actual }}</strong></span>
                    </div>
                </div>
                <div class="sm:text-right text-[12px] text-slate-600 shrink-0">
                    <div>Emisión: <span class="tabular-nums text-slate-700">{{ $fecha_emision }}</span></div>
                    <div>Usuario: {{ $usuario_emisor }}</div>
                </div>
            </div>

            @if($revision_discrepancia)
                <div class="mt-3 p-2.5 bg-amber-50 border border-amber-300 text-amber-900 text-[12px] rounded-lg">
                    <strong>Aviso de concurrencia:</strong> Los datos cambiaron después de abrir la consulta (versión previa: v{{ $revision_esperada }}, versión actual: v{{ $revision_actual }}).
                </div>
            @endif
        </div>

        <!-- Indicadores Principales -->
        @php
            $resumen = $datos['resumen'];
            $celda = 'py-1.5 px-2 border border-slate-200';
        @endphp
        @if($observaciones)
            <div class="mb-5 rounded-lg border-l-4 border-brand-600 bg-brand-50/60 px-3.5 py-2.5 text-[12px] text-slate-800"><strong>Observaciones:</strong> <span class="whitespace-pre-line">{{ $observaciones }}</span></div>
        @endif
        @if(in_array('indicadores', $secciones, true))
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5">
            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                <div class="text-[10px] font-bold text-slate-600 uppercase">Avance Hitos (LB)</div>
                <div class="text-xl font-bold text-slate-900 mt-0.5">{{ $resumen['avance_hitos']['valor_formateado'] }}</div>
                <div class="text-[10px] text-slate-600 mt-0.5">
                    {{ $resumen['avance_hitos']['numerador'] }} de {{ $resumen['avance_hitos']['denominador'] }} hitos ({{ $resumen['avance_hitos']['cobertura_proyectos'] }} proy.)
                </div>
            </div>

            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                <div class="text-[10px] font-bold text-slate-600 uppercase">Proyectos con Retraso</div>
                <div class="text-xl font-bold {{ $resumen['proyectos_retraso']['numerador'] > 0 ? 'text-rose-700' : 'text-slate-900' }} mt-0.5">
                    {{ $resumen['proyectos_retraso']['valor_formateado'] }}
                </div>
                <div class="text-[10px] text-slate-600 mt-0.5">
                    {{ $resumen['proyectos_retraso']['numerador'] }} de {{ $resumen['proyectos_retraso']['denominador'] }} activos
                </div>
            </div>

            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                <div class="text-[10px] font-bold text-slate-600 uppercase">Desviación Presupuestal</div>
                <div class="text-xl font-bold text-slate-900 mt-0.5">{{ $resumen['desviacion_presupuestal']['valor_formateado'] }}</div>
                <div class="text-[10px] text-slate-600 mt-0.5 tabular-nums">
                    Gasto: S/ {{ number_format($resumen['desviacion_presupuestal']['gasto_acumulado'], 2) }} / Plan: S/ {{ number_format($resumen['desviacion_presupuestal']['presupuesto_planificado'], 2) }}
                </div>
            </div>

            <div class="p-3 rounded-lg border border-slate-200 bg-slate-50/50">
                <div class="text-[10px] font-bold text-slate-600 uppercase">Cartera PGD</div>
                <div class="text-xl font-bold text-slate-900 mt-0.5">{{ $resumen['total_proyectos'] }} Proyectos</div>
                <div class="text-[10px] text-slate-600 mt-0.5 tabular-nums">
                    Total: S/ {{ number_format($resumen['monto_total_cartera'], 2) }}
                </div>
            </div>
        </div>

        @endif

        @if(in_array('objetivos', $secciones, true))
            <h2 class="text-sm font-bold text-slate-900 mb-2">Resumen por objetivo</h2>
            <div class="overflow-x-auto mb-5">
                <table class="w-full border-collapse text-left text-[10px]">
                    <thead><tr class="bg-slate-100 text-slate-700">@foreach(['Objetivo', 'Proyectos', 'Monto (S/)', 'Hitos concluidos', 'Avance', 'Vencidos'] as $t)<th class="{{ $celda }} {{ $loop->first ? '' : 'text-right' }}">{{ $t }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach($por_objetivo as $o)
                            <tr class="tabular-nums"><td class="{{ $celda }}"><strong class="text-brand-900">{{ $o['codigo'] }}</strong> {{ $o['descripcion'] }}</td><td class="{{ $celda }} text-right">{{ $o['proyectos'] }}</td><td class="{{ $celda }} text-right whitespace-nowrap">{{ number_format($o['monto'], 2) }}</td><td class="{{ $celda }} text-right whitespace-nowrap">{{ $o['concluidos'] }} de {{ $o['total'] }}</td><td class="{{ $celda }} text-right whitespace-nowrap">{{ $o['total'] ? number_format($o['concluidos'] / $o['total'] * 100, 1).' %' : 'Sin línea base' }}</td><td class="{{ $celda }} text-right {{ $o['vencidos'] ? 'font-bold text-rose-700' : '' }}">{{ $o['vencidos'] }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if(in_array('detalle', $secciones, true))
        <h2 class="text-sm font-bold text-slate-900 mb-2">Detalle por proyecto</h2>
        <!-- Tabla de Proyectos -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse border border-slate-300 text-[9.5px]">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 uppercase font-bold border-b border-slate-300 text-[9px]">
                        <th class="py-1.5 px-2 border-r border-slate-300">Cód.</th>
                        <th class="py-1.5 px-2 border-r border-slate-300">Proyecto</th>
                        <th class="py-1.5 px-2 border-r border-slate-300">Responsable</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-center">Estado</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-right">Monto (S/)</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-center">Corte</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-center">Hitos LB</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-center">Avance</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-right">Plan (S/)</th>
                        <th class="py-1.5 px-2 border-r border-slate-300 text-right">Gasto (S/)</th>
                        <th class="py-1.5 px-2 text-center">Desviación</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @foreach($datos['proyectos'] as $p)
                        <tr>
                            <td class="py-1.5 px-2 tabular-nums font-bold text-brand-900 border-r border-slate-200 whitespace-nowrap">
                                {{ $p['codigo_pgd'] }}
                            </td>
                            <td class="py-1.5 px-2 font-semibold text-slate-900 border-r border-slate-200">
                                {{ $p['nombre'] }}
                            </td>
                            <td class="py-1.5 px-2 border-r border-slate-200 whitespace-nowrap text-slate-700">
                                {{ $p['responsable']['nombre'] }}
                            </td>
                            <td class="py-1.5 px-2 text-center border-r border-slate-200 whitespace-nowrap">
                                {{ $p['estado'] }}
                            </td>
                            <td class="py-1.5 px-2 text-right tabular-nums border-r border-slate-200 whitespace-nowrap">
                                {{ number_format($p['monto'], 2) }}
                            </td>
                            <td class="py-1.5 px-2 text-center tabular-nums border-r border-slate-200 whitespace-nowrap text-slate-600">
                                {{ $p['fecha_evaluacion'] ?? 'Sin corte' }}
                            </td>
                            <td class="py-1.5 px-2 text-center border-r border-slate-200 whitespace-nowrap tabular-nums">
                                @if($p['hitos']['evaluable'])
                                    {{ $p['hitos']['concluidos_lb'] }}/{{ $p['hitos']['total_lb'] }}
                                @else
                                    Sin LB
                                @endif
                            </td>
                            <td class="py-1.5 px-2 text-center font-semibold border-r border-slate-200 whitespace-nowrap">
                                {{ $p['hitos']['avance_formateado'] }}
                            </td>
                            <td class="py-1.5 px-2 text-right tabular-nums border-r border-slate-200 whitespace-nowrap">
                                {{ $p['financiero']['tiene_corte'] && $p['financiero']['presupuesto_planificado'] !== null ? number_format($p['financiero']['presupuesto_planificado'], 2) : '-' }}
                            </td>
                            <td class="py-1.5 px-2 text-right tabular-nums border-r border-slate-200 whitespace-nowrap">
                                {{ $p['financiero']['tiene_corte'] && $p['financiero']['gasto_acumulado'] !== null ? number_format($p['financiero']['gasto_acumulado'], 2) : '-' }}
                            </td>
                            <td class="py-1.5 px-2 text-center font-semibold whitespace-nowrap">
                                {{ $p['financiero']['tiene_corte'] ? $p['financiero']['desviacion_formateada'] : 'Sin corte' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @if(in_array('vencidos', $secciones, true))
            <h2 class="text-sm font-bold text-slate-900 mt-5 mb-2">Hitos vencidos en la fecha evaluada</h2>
            @if($vencidos->isEmpty())<p class="text-[11px] text-slate-700">Ningún hito de línea base estaba vencido.</p>@else
            <div class="overflow-x-auto"><table class="w-full border-collapse text-left text-[10px]">
                <thead><tr class="bg-slate-100 text-slate-700">@foreach(['Proyecto', 'Hito', 'Fecha prevista', 'Días de atraso', 'Responsable'] as $t)<th class="{{ $celda }}">{{ $t }}</th>@endforeach</tr></thead>
                <tbody>@foreach($vencidos as $h)<tr><td class="{{ $celda }}"><strong class="text-brand-900">{{ $h['codigo'] }}</strong> {{ $h['proyecto'] }}</td><td class="{{ $celda }}">{{ $h['hito'] }}</td><td class="{{ $celda }} whitespace-nowrap tabular-nums">{{ $h['prevista'] }}</td><td class="{{ $celda }} tabular-nums font-bold text-rose-700">{{ $h['dias'] }}</td><td class="{{ $celda }} whitespace-nowrap">{{ $h['responsable'] }}</td></tr>@endforeach</tbody>
            </table></div>@endif
        @endif

        @if(in_array('riesgos', $secciones, true))
            <h2 class="text-sm font-bold text-slate-900 mt-5 mb-2">Riesgos abiertos al {{ substr($fecha_emision, 0, 10) }}</h2>
            @if($riesgos->isEmpty())<p class="text-[11px] text-slate-700">No hay riesgos abiertos en estos proyectos.</p>@else
            <div class="overflow-x-auto"><table class="w-full border-collapse text-left text-[10px]">
                <thead><tr class="bg-slate-100 text-slate-700">@foreach(['Proyecto', 'Riesgo', 'Nivel', 'Plan de respuesta', 'Dueño', 'Estado'] as $t)<th class="{{ $celda }}">{{ $t }}</th>@endforeach</tr></thead>
                <tbody>@foreach($riesgos as $g)<tr><td class="{{ $celda }} font-bold text-brand-900">{{ $g->codigo_pgd }}</td><td class="{{ $celda }}">{{ $g->descripcion }}</td><td class="{{ $celda }} whitespace-nowrap font-bold {{ ['Crítico' => 'text-rose-700', 'Medio' => 'text-amber-800', 'Bajo' => 'text-energy-700'][$g->nivel] }}">{{ $g->nivel }} ({{ $g->exposicion }})</td><td class="{{ $celda }}">{{ $g->plan_respuesta }}</td><td class="{{ $celda }} whitespace-nowrap">{{ $g->dueno }}</td><td class="{{ $celda }} whitespace-nowrap">{{ $g->estado }}</td></tr>@endforeach</tbody>
            </table></div>@endif
        @endif
    </div>

</body>
</html>
