@extends('layouts.app')

@section('title', 'Asistente de consulta')

@section('content')
@php
    $descripcionEscenarios = [
        'priorizar_cartera' => ['list-ordered', 'azul', '¿Qué proyecto debo atender primero?', 'Ordena la cartera por hitos vencidos, desviación, monto y compras pendientes.'],
        'desfase_presupuestal' => ['wallet', 'ambar', '¿Dónde se está gastando distinto a lo planificado?', 'Da más peso a la diferencia entre el gasto y el plan.'],
        'riesgo_proyecto' => ['flag', 'violeta', '¿Qué impide cerrar los proyectos?', 'Revisa los hitos de línea base que siguen pendientes.'],
    ];
    $pasosAgente = [
        ['Lee la cartera', 'Solo los datos que su perfil puede ver'],
        ['Calcula el riesgo', 'Puntaje de 0 a 100 con reglas fijas'],
        ['Redacta el dictamen', $iaDisponible ? 'La IA explica las cifras ya calculadas' : 'El motor local explica las cifras'],
        ['Usted decide', 'Ninguna acción se ejecuta sola'],
    ];
    $pestanas = array_filter([
        'consulta' => ['Consultar', 'message-circle', null],
        'decision' => ['Agente de decisión', 'scale', null],
        'documentos' => Auth::user()->esAdmin() ? ['Documentos', 'book-open', count($documentosIndexados)] : null,
    ]);
@endphp

<div class="space-y-4" x-data="{ enviandoDoc: false, pestana: @js($tabActiva), claves: @js(array_keys($pestanas)), elegir(c) { this.pestana = c }, mover(p) { this.elegir(this.claves[(this.claves.indexOf(this.pestana) + p + this.claves.length) % this.claves.length]); this.$nextTick(() => document.getElementById('tab-' + this.pestana).focus()) } }">
    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <x-icon-tile icon="bot" tono="solido" />
            <div class="min-w-0">
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Asistente de consulta y decisión</h1>
                <p class="text-xs text-slate-600">{{ $iaDisponible ? 'Respuestas redactadas con IA sobre fuentes verificadas' : 'Modo local: responde con fragmentos de las fuentes, sin internet' }}</p>
            </div>
        </div>
        <x-pestanas :items="$pestanas" etiqueta="Modos del asistente" />
    </div>

    @if ($errors->any())
        <x-alert type="error">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- Consulta: ocupa el alto de la pantalla para que el campo de texto se vea siempre. --}}
    <div id="panel-consulta" role="tabpanel" aria-labelledby="tab-consulta" x-show="pestana === 'consulta'" @if($tabActiva !== 'consulta') x-cloak @endif>
        <div class="sig-panel sig-chat-pagina overflow-hidden flex flex-col">
            <div class="px-4 sm:px-5 py-2.5 border-b border-slate-200 flex items-center justify-between gap-3 shrink-0">
                <p class="flex items-center gap-2 text-sm font-semibold text-slate-800"><span class="w-2 h-2 rounded-full bg-energy-500" aria-hidden="true"></span>Conversación</p>
                <button type="button" data-chat-reiniciar class="sig-btn-secondary py-1.5"><x-icon name="rotate-ccw" class="w-4 h-4" />Nueva conversación</button>
            </div>
            @include('asistente.partials.chat', ['id' => 'pregunta'])
        </div>
    </div>

    {{-- Agente de decisión --}}
    <div id="panel-decision" role="tabpanel" aria-labelledby="tab-decision" x-show="pestana === 'decision'" @if($tabActiva !== 'decision') x-cloak @endif class="space-y-5">
        <form method="POST" action="{{ route('asistente.decidir') }}" autocomplete="off" data-agente-form class="sig-panel overflow-hidden">
            @csrf
            <div class="px-5 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">¿Qué necesita decidir?</h2>
                    <p class="text-sm text-slate-600">Elija una pregunta, indique el alcance y pida el dictamen.</p>
                </div>
                <button type="button" data-abrir="ventana-guia" class="sig-btn-secondary"><x-icon name="circle-question-mark" class="w-4 h-4" />Cómo usarlo</button>
            </div>

            <div class="p-5 space-y-5">
                <fieldset>
                    <legend class="sr-only">Escenario de decisión</legend>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        @foreach ($escenarios as $clave => $etiqueta)
                            @php [$icono, $tono, $pregunta_, $detalle] = $descripcionEscenarios[$clave] ?? ['scale', 'azul', $etiqueta, '']; @endphp
                            <label class="sig-opcion flex-col">
                                <input type="radio" name="escenario" value="{{ $clave }}" @checked($escenarioSeleccionado === $clave) class="sr-only">
                                <span class="flex items-center justify-between w-full"><x-icon-tile :icon="$icono" :tono="$tono" /><x-icon name="circle-check" class="sig-opcion-marca w-6 h-6" /></span>
                                <span class="block text-sm font-bold text-slate-900 leading-snug">{{ $pregunta_ }}</span>
                                <span class="block text-xs text-slate-600">{{ $detalle }}</span>
                                <span class="mt-auto pt-1 text-2xs font-medium text-slate-500">{{ $etiqueta }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>

                <div class="grid grid-cols-1 md:grid-cols-[1fr_1fr_auto] gap-4 items-end">
                    <x-campo etiqueta="Alcance del análisis" para="id_proyecto">
                        <select id="id_proyecto" name="id_proyecto" class="sig-input">
                            <option value="">Toda la cartera ({{ count($proyectos) }} proyectos)</option>
                            @foreach ($proyectos as $p)
                                <option value="{{ $p->id_proyecto }}" @selected((string) $proyectoSeleccionado === (string) $p->id_proyecto)>{{ $p->codigo_pgd }} {{ \Illuminate\Support\Str::limit($p->nombre, 40) }} ({{ $p->estado }})</option>
                            @endforeach
                        </select>
                    </x-campo>
                    <x-campo etiqueta="Para qué usará el resultado (opcional)" para="objetivo">
                        <input id="objetivo" name="objetivo" type="text" maxlength="{{ config('rag.pregunta_max') }}" value="{{ $objetivoDecision }}" placeholder="Ej.: acuerdos para el Comité" class="sig-input">
                    </x-campo>
                    <button type="submit" data-agente-enviar class="sig-btn-primary h-[38px] px-5 text-sm"><x-icon name="sparkles" class="w-4 h-4" /><span data-agente-texto>Pedir dictamen</span></button>
                </div>
            </div>

            <ol class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 gap-y-3 px-5 py-4 bg-brand-900 text-white" data-agente-pipeline aria-label="Pasos del agente">
                @foreach ($pasosAgente as [$titulo, $detalle])
                    <li class="sig-paso flex items-start gap-3" data-estado="{{ $decision ? 'hecho' : 'pendiente' }}">
                        <span class="sig-paso-icono shrink-0 w-8 h-8 rounded-lg grid place-items-center text-xs font-bold" aria-hidden="true">
                            <span class="sig-paso-numero">{{ $loop->iteration }}</span><x-icon name="check" class="sig-paso-check w-4 h-4" />
                        </span>
                        <span class="min-w-0"><span class="block text-sm font-semibold">{{ $titulo }}</span><span class="block text-xs text-brand-100">{{ $detalle }}</span></span>
                    </li>
                @endforeach
            </ol>
        </form>

        <x-ventana id="ventana-guia" titulo="Cómo usar el agente de decisión" icono="lightbulb" tono="ambar" ancho="lg">
            <ol class="space-y-4">
                @foreach ([
                    ['Elija la pregunta', 'Marque la tarjeta que más se parece a lo que debe decidir hoy.'],
                    ['Indique el alcance', 'Deje toda la cartera para comparar proyectos, o elija uno solo para revisarlo a fondo.'],
                    ['Pida el dictamen', 'Verá una recomendación, tres opciones comparadas y el orden de atención con el motivo de cada puntaje.'],
                    ['Contraste y decida', 'Abra la ficha del proyecto desde el resultado. El agente no cambia datos: la decisión y el registro los hace usted.'],
                ] as [$titulo, $detalle])
                    <li class="flex items-start gap-3.5">
                        <span class="grid place-items-center w-8 h-8 shrink-0 rounded-full bg-brand-600 text-white text-sm font-bold" aria-hidden="true">{{ $loop->iteration }}</span>
                        <div><h3 class="text-sm font-bold text-slate-900">{{ $titulo }}</h3><p class="text-sm text-slate-600 mt-0.5">{{ $detalle }}</p></div>
                    </li>
                @endforeach
            </ol>
            <h3 class="text-sm font-bold text-slate-900 mt-6">Cómo leer el puntaje</h3>
            <ul class="mt-2.5 grid grid-cols-2 sm:grid-cols-4 gap-2 text-sm">
                @foreach ([['Crítico', '65 a 100', 'bg-rose-600'], ['Alto', '40 a 64', 'bg-amber-500'], ['Moderado', '20 a 39', 'bg-brand-500'], ['Controlado', '0 a 19', 'bg-energy-500']] as [$nivel, $rango, $color])
                    <li class="rounded-xl border border-slate-200 p-3"><span class="flex items-center gap-2 font-semibold text-slate-900"><span class="w-3 h-3 rounded-full {{ $color }}" aria-hidden="true"></span>{{ $nivel }}</span><span class="text-xs text-slate-600 tabular-nums">{{ $rango }} puntos</span></li>
                @endforeach
            </ul>
            <p class="text-xs text-slate-600 mt-5">Las cifras salen de reglas fijas del sistema. La IA, si está activa, solo redacta la explicación.</p>
        </x-ventana>

        <div data-agente-resultado aria-live="polite">
            @if ($decision)
                @include('asistente.partials.dictamen', ['decision' => $decision])
            @endif
        </div>
    </div>

    {{-- Base documental (solo Administrador) --}}
    @if (Auth::user()->esAdmin())
        <div id="panel-documentos" role="tabpanel" aria-labelledby="tab-documentos" x-show="pestana === 'documentos'" x-cloak class="space-y-5">
            @if ($resultadoCarga)
                <x-alert :type="$resultadoCarga['aceptado'] ? 'success' : 'error'">
                    <p class="font-semibold">{{ $resultadoCarga['mensaje'] }}</p>
                    @if ($resultadoCarga['aceptado'])
                        <p class="text-xs mt-1">
                            Ruta: <span class="tabular-nums">{{ $resultadoCarga['ruta'] }}</span> ·
                            Vectores Gemini: {{ $resultadoCarga['embeddings'] ? 'generados' : 'pendientes (BM25 local activo)' }}
                        </p>
                    @endif
                </x-alert>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-5 gap-5">
                <form method="POST" action="{{ route('asistente.documentos.subir') }}" enctype="multipart/form-data"
                      @submit="enviandoDoc = true" class="lg:col-span-3 sig-panel p-5 space-y-4">
                    @csrf
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Alimentar la base documental del RAG</h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Documentos institucionales en texto plano o Markdown (<code>.md</code>, <code>.txt</code>, máx. 500 KB).
                        </p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="titulo_doc" class="block text-xs font-semibold text-slate-700 mb-1.5">Título del documento</label>
                            <input id="titulo_doc" name="titulo" type="text" required minlength="3" maxlength="180"
                                   placeholder="Ej.: Resumen PEI 2022–2026 Electrocentro" class="sig-input">
                        </div>
                        <div>
                            <label for="archivo_doc" class="block text-xs font-semibold text-slate-700 mb-1.5">Archivo (.md o .txt)</label>
                            <input id="archivo_doc" name="archivo" type="file" accept=".md,.txt,text/plain,text/markdown" required
                                   class="block w-full text-xs text-slate-700 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-brand-50 file:text-brand-800 hover:file:bg-brand-100 border border-slate-300 rounded-lg p-1 bg-white">
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" :disabled="enviandoDoc" class="sig-btn-primary">
                            <span x-text="enviandoDoc ? 'Escaneando e indexando…' : 'Escanear e indexar documento'">Escanear e indexar documento</span>
                        </button>
                    </div>
                </form>

                <aside class="lg:col-span-2 sig-panel p-5 bg-brand-900 text-white border-brand-900">
                    <h3 class="text-sm font-bold">Antes de indexar</h3>
                    <ul class="mt-3 space-y-2.5 text-xs text-slate-200">
                        <li class="flex gap-2"><span class="text-energy-500 font-bold" aria-hidden="true">✓</span>Cada fragmento pasa por el escáner anti-inyección indirecta (OWASP LLM01).</li>
                        <li class="flex gap-2"><span class="text-energy-500 font-bold" aria-hidden="true">✓</span>Los fragmentos sospechosos se bloquean y no llegan al modelo.</li>
                        <li class="flex gap-2"><span class="text-energy-500 font-bold" aria-hidden="true">✓</span>Sin clave de Gemini, la búsqueda sigue funcionando con BM25 local.</li>
                    </ul>
                </aside>
            </div>

            <section class="sig-panel overflow-hidden">
                <div class="px-5 py-3 border-b border-slate-200/80">
                    <h3 class="text-base font-bold text-slate-900">Documentos indexados ({{ count($documentosIndexados) }})</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs divide-y divide-slate-200">
                        <thead class="bg-slate-50 text-slate-600">
                            <tr>
                                <th class="px-5 py-2.5 text-left font-semibold">Documento</th>
                                <th class="px-3 py-2.5 text-left font-semibold">Ruta</th>
                                <th class="px-3 py-2.5 text-right font-semibold">Fragmentos</th>
                                <th class="px-5 py-2.5 text-right font-semibold">Bloqueados</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach ($documentosIndexados as $doc)
                                <tr>
                                    <td class="px-5 py-2.5 font-medium text-slate-800">{{ $doc->titulo }}</td>
                                    <td class="px-3 py-2.5 tabular-nums text-2xs text-slate-500">{{ $doc->ruta }}</td>
                                    <td class="px-3 py-2.5 text-right tabular-nums text-slate-700">{{ $doc->fragmentos }}</td>
                                    <td class="px-5 py-2.5 text-right tabular-nums {{ $doc->fragmentos_bloqueados > 0 ? 'text-rose-600 font-semibold' : 'text-slate-400' }}">
                                        {{ $doc->fragmentos_bloqueados }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    @endif

</div>

@endsection
