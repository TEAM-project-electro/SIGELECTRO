{{-- Asistente disponible en todas las páginas: botón flotante y panel lateral. La conversación se conserva al cambiar de página. --}}
<div x-data="asistenteFlotante" class="no-print" @keydown.escape="fijar(false)">
    <button type="button" x-ref="boton" x-show="!abierto" @click="fijar(true)" aria-controls="panel-asistente" :aria-expanded="abierto.toString()" aria-expanded="false" aria-label="Abrir el asistente" data-rotulo="Pregunte al asistente"
            class="sig-asistente-boton group">
        <x-icon name="bot" class="w-7 h-7" />
    </button>

    <section id="panel-asistente" x-ref="panel" x-show="abierto" x-cloak aria-label="Asistente SIGELECTRO"
             x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0"
             class="sig-asistente-panel">
        <header class="flex items-center gap-3 px-4 py-3 bg-brand-900 text-white shrink-0">
            <span class="grid place-items-center w-10 h-10 rounded-xl bg-white/15" aria-hidden="true"><x-icon name="bot" class="w-6 h-6" /></span>
            <div class="min-w-0 flex-1">
                <h2 class="text-sm font-bold leading-tight">Asistente SIGELECTRO</h2>
                <p class="text-xs text-brand-100">Responde con fuentes verificables</p>
            </div>
            @foreach ([['rotate-ccw', 'Nueva conversación', 'reiniciar'], ['maximize-2', 'Abrir en página completa', 'pagina'], ['x', 'Cerrar el asistente', 'cerrar']] as [$icono, $texto, $accion])
                @if ($accion === 'pagina')
                    <a href="{{ route('asistente.index') }}" data-rotulo="{{ $texto }}" aria-label="{{ $texto }}" class="grid place-items-center w-9 h-9 rounded-lg text-brand-100 hover:text-white hover:bg-white/10"><x-icon :name="$icono" class="w-[18px] h-[18px]" /></a>
                @else
                    <button type="button" data-rotulo="{{ $texto }}" aria-label="{{ $texto }}" @if($accion === 'cerrar') @click="fijar(false)" @else data-chat-reiniciar @endif class="grid place-items-center w-9 h-9 rounded-lg text-brand-100 hover:text-white hover:bg-white/10"><x-icon :name="$icono" class="w-[18px] h-[18px]" /></button>
                @endif
            @endforeach
        </header>
        @include('asistente.partials.chat', ['id' => 'pregunta-flotante', 'compacto' => true, 'sugerencias' => \App\Support\Navegacion::sugerenciasAsistente()])
        <a href="{{ route('asistente.index', ['modo' => 'decision']) }}" class="shrink-0 flex items-center gap-2 px-4 py-2.5 border-t border-slate-200 bg-brand-50 text-xs font-semibold text-brand-800 hover:bg-brand-100">
            <x-icon name="scale" class="w-4 h-4" />¿Necesita decidir qué atender primero? Use el agente de decisión<x-icon name="arrow-right" class="w-4 h-4 ml-auto" />
        </a>
    </section>
</div>
