{{-- Conversación con el asistente. Se usa en su página y en el panel flotante: $id único, $compacto, $sugerencias. --}}
@php
    $compacto = $compacto ?? false;
    $resultado = $resultado ?? null;
@endphp
<div class="flex flex-col min-h-0 flex-1" data-chat data-usuario="{{ Auth::id() }}" data-limite-minuto="{{ config('rag.consultas_por_minuto') }}">
    <div data-chat-log role="log" aria-live="polite" aria-label="Conversación con el asistente" tabindex="0"
         class="flex-1 min-h-0 overflow-y-auto overscroll-contain {{ $compacto ? 'px-4 py-4 space-y-4' : 'px-4 sm:px-6 py-5 space-y-5' }} bg-canvas/60">
        <div class="flex items-start gap-3" data-chat-bienvenida>
            <span class="shrink-0 w-9 h-9 rounded-xl bg-brand-600 text-white grid place-items-center" aria-hidden="true"><x-icon name="bot" class="w-5 h-5" /></span>
            <div class="min-w-0 flex-1 max-w-[46rem]">
                <div class="rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 text-sm text-slate-700">
                    <p>Hola, {{ \Illuminate\Support\Str::of(Auth::user()->nombre)->before(' ') }}. Pregúnteme por un proyecto, un indicador o un procedimiento. Cada respuesta muestra sus fuentes, como <span class="inline-flex px-1.5 rounded bg-brand-50 text-brand-800 border border-brand-200 text-2xs font-semibold">[F1]</span>, y no cambia ningún dato.</p>
                </div>
                <div class="mt-3 flex flex-wrap gap-2" aria-label="Preguntas sugeridas">
                    @foreach ($sugerencias as $s)
                        <button type="button" data-sugerencia="{{ $s }}" class="text-left text-xs font-medium px-3 py-2 rounded-xl border border-brand-200 bg-white text-brand-800 hover:bg-brand-50 hover:border-brand-400 transition-colors">{{ $s }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Intercambio escrito por el servidor (envío sin JavaScript) --}}
        @if ($resultado)
            <div class="flex justify-end" data-mensaje="usuario">
                <div class="max-w-[36rem] rounded-2xl rounded-tr-md bg-brand-700 text-white px-4 py-2.5 text-sm whitespace-pre-line break-words">{{ $pregunta }}</div>
            </div>
            @include('asistente.partials.respuesta', ['resultado' => $resultado])
        @endif
    </div>

    <form method="POST" action="{{ route('asistente.preguntar') }}" autocomplete="off" data-chat-form class="shrink-0 border-t border-slate-200 bg-white px-3 sm:px-4 pt-3 pb-3">
        @csrf
        <label for="{{ $id }}" class="sr-only">Su pregunta</label>
        <div class="flex items-end gap-2 rounded-2xl border border-slate-300 bg-white pl-3.5 pr-1.5 py-1.5 focus-within:border-brand-600 focus-within:ring-2 focus-within:ring-brand-600/20 transition-colors">
            <textarea id="{{ $id }}" name="pregunta" rows="1" required minlength="{{ config('rag.pregunta_min') }}" maxlength="{{ config('rag.pregunta_max') }}"
                      placeholder="Escriba su pregunta" class="flex-1 min-w-0 resize-none border-0 bg-transparent p-0 py-2 text-sm text-slate-900 placeholder:text-slate-500 focus:ring-0 max-h-32"></textarea>
            <button type="submit" data-chat-enviar class="shrink-0 w-10 h-10 rounded-xl bg-brand-600 text-white grid place-items-center hover:bg-brand-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors" aria-label="Enviar pregunta"><x-icon name="send" class="w-[18px] h-[18px]" /></button>
        </div>
        <div class="flex items-center justify-between gap-3 text-2xs text-slate-500 mt-1.5 px-1">
            <span>{{ $compacto ? 'Solo consulta, no modifica datos' : 'Enter para enviar, Shift + Enter para otra línea' }}</span>
            <span class="tabular-nums"><span data-chat-contador>0</span> / {{ config('rag.pregunta_max') }}</span>
        </div>
    </form>
</div>
