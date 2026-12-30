{{-- Ventanas comunes: formulario cargado desde otra página, confirmación y resultado animado. --}}
<x-ventana id="sig-formulario" titulo="Formulario" ancho="lg"></x-ventana>

<dialog id="sig-confirmar" class="sig-ventana sig-ventana-sm" role="alertdialog" aria-labelledby="sig-confirmar-titulo" aria-describedby="sig-confirmar-detalle">
    <form method="dialog" class="sig-ventana-caja p-6 text-center">
        <span class="sig-sello" aria-hidden="true">
            <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
                <circle class="sig-sello-aro" cx="32" cy="32" r="28"/>
                <g class="sig-sello-signo"><path d="M32 18v17"/><path d="M32 45v.5"/></g>
            </svg>
        </span>
        <h2 id="sig-confirmar-titulo" class="mt-4 text-xl font-bold text-slate-900 leading-snug" data-titulo></h2>
        <p id="sig-confirmar-detalle" class="mt-2 text-sm text-slate-600" data-detalle></p>
        <div class="mt-4 text-left" data-motivo hidden>
            <label for="sig-confirmar-motivo" class="block text-xs font-semibold text-slate-700 mb-1.5">Motivo</label>
            <textarea id="sig-confirmar-motivo" rows="2" minlength="5" maxlength="200" class="sig-input" placeholder="Entre 5 y 200 caracteres"></textarea>
        </div>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <button type="submit" value="cancelar" formnovalidate class="sig-btn-secondary h-11 text-sm" data-cancelar>Cancelar</button>
            <button type="submit" value="aceptar" class="sig-btn-confirmar h-11" data-aceptar>Aceptar</button>
        </div>
    </form>
</dialog>

<div id="sig-resultado" class="sig-resultado" role="status" aria-live="polite" hidden>
    <span class="sig-sello" aria-hidden="true">
        <svg viewBox="0 0 64 64" fill="none" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
            <circle class="sig-sello-aro" cx="32" cy="32" r="28"/>
            <path class="sig-sello-bien" d="M20 33l8.5 8.5L45 25"/>
            <path class="sig-sello-mal" d="M23 23l18 18M41 23L23 41"/>
        </svg>
    </span>
    <div class="min-w-0">
        <p class="text-lg font-bold text-slate-900" data-resultado-titulo></p>
        <p class="text-sm text-slate-700 mt-0.5" data-resultado-texto></p>
    </div>
    <button type="button" class="sig-ventana-cerrar" data-resultado-cerrar aria-label="Cerrar aviso"><x-icon name="x" class="w-5 h-5" /></button>
</div>
