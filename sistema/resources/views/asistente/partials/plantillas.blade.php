{{-- Plantillas usadas por resources/js/asistente.js --}}
<template id="tpl-escribiendo">
    <div class="flex items-start gap-3 sig-burbuja-entrada" data-mensaje="escribiendo">
        <span class="shrink-0 w-8 h-8 rounded-xl bg-brand-900 text-white flex items-center justify-center" aria-hidden="true">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 3L4 14h7l-1 7 9-11h-7l1-7z"/></svg>
        </span>
        <div class="rounded-2xl rounded-tl-md border border-slate-200 bg-white px-4 py-3 shadow-panel flex items-center gap-3">
            <span class="flex items-center gap-1" aria-hidden="true">
                <span class="sig-punto"></span><span class="sig-punto"></span><span class="sig-punto"></span>
            </span>
            <span class="text-xs text-slate-500" data-escribiendo-texto>Buscando en las fuentes autorizadas…</span>
        </div>
    </div>
</template>

<template id="tpl-aviso">
    <div class="flex items-start gap-3 sig-burbuja-entrada" data-mensaje="aviso">
        <span class="shrink-0 w-8 h-8 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center" aria-hidden="true">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
        </span>
        <div class="max-w-[40rem] rounded-2xl rounded-tl-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" data-aviso-texto></div>
    </div>
</template>
