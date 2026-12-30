/**
 * Ventanas del sistema: formularios emergentes, confirmaciones y resultados animados.
 *
 * Todo es mejora progresiva: sin JavaScript, los enlaces abren la página completa del formulario
 * y los avisos quedan escritos en la página.
 *
 *  - [data-abrir="id"]           abre la ventana <dialog id="id"> de la página.
 *  - a[data-ventana]             carga el formulario de ese enlace en la ventana compartida.
 *  - form[data-confirmar="…"]    pide confirmación antes de enviarse.
 *  - Los formularios que están dentro de una ventana se envían sin recargar y muestran sus errores ahí mismo.
 */

const MENSAJES_ESTADO = {
    401: 'Su sesión terminó. Vuelva a iniciar sesión para guardar los cambios.',
    403: 'Su perfil no tiene permiso para esta acción.',
    404: 'El registro ya no existe. Recargue la página.',
    413: 'El archivo supera el tamaño permitido.',
    419: 'La página estuvo abierta demasiado tiempo. Recárguela e inténtelo de nuevo.',
    429: 'Hizo demasiados intentos seguidos. Espere un momento.',
};

const porId = (id) => document.getElementById(id);

/* ---------- Abrir y cerrar ---------- */

export function abrirVentana(ventana) {
    if (!ventana || ventana.open) return;
    ventana.showModal();
    document.documentElement.classList.add('ventana-abierta');
    const campo = ventana.querySelector('[data-foco]')
        ?? ventana.querySelector('.sig-ventana-cuerpo :is(input:not([type=hidden], [type=radio], [type=checkbox]), select, textarea):not([disabled], [readonly])');
    campo?.focus({ preventScroll: true });
}

function cerrarVentana(ventana) {
    if (!ventana?.open) return;
    ventana.close();
}

/** Cierra la ventana; si hay datos escritos sin guardar, primero pregunta. */
async function intentarCerrar(ventana) {
    if (ventana.querySelector('form[data-modificado]')) {
        const seguro = await confirmar({
            titulo: '¿Descartar los cambios?',
            detalle: 'Los datos que escribió en este formulario se perderán.',
            boton: 'Descartar cambios',
            tono: 'aviso',
        });
        if (!seguro) return;
        ventana.querySelectorAll('form[data-modificado]').forEach((f) => {
            f.reset();
            delete f.dataset.modificado;
        });
    }
    cerrarVentana(ventana);
}

/* ---------- Confirmación ---------- */

let resolverConfirmacion = null;

export function confirmar({ titulo, detalle = '', boton = 'Aceptar', tono = 'aviso', motivo = false, etiquetaMotivo = '' }) {
    const ventana = porId('sig-confirmar');
    if (!ventana) return Promise.resolve(false);
    ventana.dataset.tono = tono;
    ventana.querySelector('[data-titulo]').textContent = titulo;
    const texto = ventana.querySelector('[data-detalle]');
    texto.textContent = detalle;
    texto.hidden = detalle === '';
    ventana.querySelector('[data-aceptar]').textContent = boton;
    const bloque = ventana.querySelector('[data-motivo]');
    const campo = bloque.querySelector('textarea');
    bloque.hidden = !motivo;
    campo.required = motivo;
    campo.disabled = !motivo;
    campo.value = '';
    bloque.querySelector('label').textContent = etiquetaMotivo || 'Motivo';
    ventana.returnValue = '';
    ventana.showModal();
    // En una acción que no se puede deshacer, el foco inicia en «Cancelar».
    (motivo ? campo : ventana.querySelector(tono === 'peligro' ? '[data-cancelar]' : '[data-aceptar]')).focus();
    return new Promise((ok) => {
        resolverConfirmacion = ok;
    });
}

function iniciarConfirmacion() {
    const ventana = porId('sig-confirmar');
    if (!ventana) return;
    ventana.addEventListener('close', () => {
        const aceptada = ventana.returnValue === 'aceptar';
        resolverConfirmacion?.(aceptada ? (ventana.querySelector('textarea').value.trim() || true) : false);
        resolverConfirmacion = null;
    });

    // Fase de captura: se adelanta a los demás manejadores del formulario.
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        const { confirmar: titulo, confirmado } = form.dataset;
        if (!titulo) return;
        if (confirmado) {
            delete form.dataset.confirmado;
            return;
        }
        e.preventDefault();
        e.stopImmediatePropagation();
        const enviador = e.submitter;
        const respuesta = await confirmar({
            titulo,
            detalle: form.dataset.detalle,
            boton: form.dataset.boton,
            tono: form.dataset.tono,
            motivo: Boolean(form.dataset.motivo),
            etiquetaMotivo: form.dataset.etiquetaMotivo,
        });
        if (!respuesta) return;
        if (form.dataset.motivo) form.elements[form.dataset.motivo].value = respuesta;
        form.dataset.confirmado = '1';
        form.requestSubmit(enviador?.form === form ? enviador : undefined);
    }, true);
}

/* ---------- Resultado animado ---------- */

let temporizador = null;

export function mostrarResultado(mensaje, tipo = 'exito') {
    const caja = porId('sig-resultado');
    if (!caja) return;
    clearTimeout(temporizador);
    caja.dataset.tipo = tipo;
    caja.querySelector('[data-resultado-titulo]').textContent = tipo === 'exito' ? '¡Listo!' : 'No se pudo completar';
    caja.querySelector('[data-resultado-texto]').textContent = mensaje;
    caja.hidden = false;
    // Reinicia la animación aunque se muestren dos resultados seguidos.
    caja.classList.remove('visible');
    void caja.offsetWidth;
    caja.classList.add('visible');
    const programar = () => {
        clearTimeout(temporizador);
        temporizador = setTimeout(ocultarResultado, tipo === 'exito' ? 3600 : 9000);
    };
    caja.onmouseenter = () => clearTimeout(temporizador);
    caja.onmouseleave = programar;
    programar();
}

function ocultarResultado() {
    const caja = porId('sig-resultado');
    caja.classList.remove('visible');
    caja.hidden = true;
}

/** Recarga la página y muestra allí el resultado. */
export function recargarCon(mensaje, destino = null) {
    try {
        sessionStorage.setItem('sig-resultado', mensaje);
    } catch {
        // Sin almacenamiento, la página se recarga sin el aviso.
    }
    if (destino && destino !== location.href) location.assign(destino);
    else location.reload();
}

/* ---------- Envío sin recargar ---------- */

function limpiarErrores(form) {
    form.querySelector('[data-errores]')?.remove();
    form.querySelectorAll('[data-error-campo]').forEach((n) => n.remove());
    form.querySelectorAll('[aria-invalid]').forEach((n) => {
        n.removeAttribute('aria-invalid');
        n.removeAttribute('aria-describedby');
    });
}

function mostrarErrores(form, mensaje, errores = {}) {
    limpiarErrores(form);
    const sueltos = [];
    let primero = null;
    Object.entries(errores).forEach(([clave, textos], i) => {
        const nombre = clave.replace(/\.([^.]+)/g, '[$1]');
        const campo = form.querySelector(`[name="${CSS.escape(nombre)}"]:not([type=hidden])`);
        if (!campo || campo.type === 'radio') {
            sueltos.push(textos[0]);
            return;
        }
        const nota = document.createElement('p');
        nota.id = `error-${i}-${Date.now()}`;
        nota.dataset.errorCampo = '';
        nota.className = 'mt-1 text-xs font-medium text-rose-700';
        nota.textContent = textos[0];
        campo.setAttribute('aria-invalid', 'true');
        campo.setAttribute('aria-describedby', nota.id);
        campo.insertAdjacentElement('afterend', nota);
        primero ??= campo;
    });
    const caja = document.createElement('div');
    caja.dataset.errores = '';
    caja.setAttribute('role', 'alert');
    caja.className = 'sig-errores';
    const titulo = document.createElement('p');
    titulo.className = 'font-semibold';
    titulo.textContent = Object.keys(errores).length ? 'Revise los datos marcados.' : mensaje;
    caja.append(titulo);
    [...new Set(sueltos)].forEach((t) => {
        const p = document.createElement('p');
        p.textContent = t;
        caja.append(p);
    });
    form.prepend(caja);
    form.dispatchEvent(new Event('sig-error'));
    if (primero) primero.focus();
    else caja.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
}

async function enviarEnVentana(form, boton) {
    if (form.dataset.enviando) return;
    form.dataset.enviando = '1';
    limpiarErrores(form);
    if (boton) {
        boton.disabled = true;
        boton.classList.add('sig-cargando');
    }
    let terminado = false;
    try {
        const r = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const datos = await r.json().catch(() => ({}));
        if (r.ok) {
            terminado = true;
            delete form.dataset.modificado;
            recargarCon(datos?.mensaje ?? form.dataset.exito ?? 'Los cambios se guardaron.', form.dataset.destino);
            return;
        }
        const propio = r.status === 422 || r.status === 409;
        mostrarErrores(
            form,
            (propio && (datos.error || datos.message)) || MENSAJES_ESTADO[r.status] || 'El servidor no pudo guardar los cambios. Inténtelo de nuevo.',
            datos.errors,
        );
    } catch {
        mostrarErrores(form, 'No hay conexión con el servidor. Revise la red e inténtelo de nuevo.');
    } finally {
        delete form.dataset.enviando;
        if (boton && !terminado) {
            boton.disabled = false;
            boton.classList.remove('sig-cargando');
        }
    }
}

/* ---------- Formularios de otra página en la ventana compartida ---------- */

async function cargarFormulario(enlace) {
    const ventana = porId('sig-formulario');
    const cuerpo = ventana.querySelector('.sig-ventana-cuerpo');
    const url = new URL(enlace.href, location.href);
    url.searchParams.set('ventana', '1');
    ventana.querySelector('[data-titulo]').textContent = enlace.dataset.ventana || enlace.textContent.trim();
    cuerpo.innerHTML = '<div class="sig-esqueleto" aria-label="Cargando el formulario"><i></i><i></i><i></i><i></i></div>';
    abrirVentana(ventana);
    try {
        const r = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'text/html' } });
        if (!r.ok || r.redirected) throw new Error('sin formulario');
        const contenido = new DOMParser().parseFromString(await r.text(), 'text/html').querySelector('[data-ventana-contenido]');
        if (!contenido) throw new Error('sin formulario');
        ventana.querySelector('[data-titulo]').textContent = contenido.dataset.titulo;
        cuerpo.replaceChildren(...contenido.childNodes);
        cuerpo.scrollTop = 0;
        cuerpo.querySelector(':is(input:not([type=hidden]), select, textarea):not([disabled], [readonly])')?.focus({ preventScroll: true });
    } catch {
        location.assign(enlace.href); // La página completa siempre funciona.
    }
}

/* ---------- Inicio ---------- */

function iniciar() {
    iniciarConfirmacion();

    document.addEventListener('click', (e) => {
        const abrir = e.target.closest('[data-abrir]');
        if (abrir) {
            e.preventDefault();
            abrirVentana(porId(abrir.dataset.abrir));
            return;
        }
        const enlace = e.target.closest('a[data-ventana]');
        if (enlace && !e.ctrlKey && !e.metaKey && !e.shiftKey && e.button === 0) {
            e.preventDefault();
            cargarFormulario(enlace);
            return;
        }
        const cerrar = e.target.closest('[data-cerrar]');
        const ventana = cerrar?.closest('dialog');
        if (ventana) {
            e.preventDefault();
            intentarCerrar(ventana);
            return;
        }
        // Clic en el fondo oscuro.
        if (e.target.matches?.('dialog.sig-ventana') && e.target.id !== 'sig-confirmar') intentarCerrar(e.target);
    });

    document.querySelectorAll('dialog.sig-ventana').forEach((v) => {
        v.addEventListener('close', () => {
            if (!document.querySelector('dialog[open]')) document.documentElement.classList.remove('ventana-abierta');
        });
        if (v.id === 'sig-confirmar') return;
        v.addEventListener('cancel', (e) => {
            if (e.target !== v) return;
            e.preventDefault();
            intentarCerrar(v);
        });
        v.addEventListener('input', (e) => {
            const form = e.target.closest('form[method=POST i]');
            if (form) form.dataset.modificado = '1';
        });
        v.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.method !== 'post' || form.dataset.normal !== undefined) return;
            e.preventDefault();
            enviarEnVentana(form, e.submitter ?? form.querySelector('[type=submit], button:not([type])'));
        });
        if (v.dataset.abierta !== undefined) abrirVentana(v);
    });

    porId('sig-resultado')?.querySelector('[data-resultado-cerrar]')?.addEventListener('click', ocultarResultado);

    // Resultado de la página anterior: el servidor lo escribe y aquí se anima.
    const aviso = document.querySelector('[data-aviso-exito]');
    let guardado = null;
    try {
        guardado = sessionStorage.getItem('sig-resultado');
        sessionStorage.removeItem('sig-resultado');
    } catch {
        // Sin almacenamiento solo se muestran los avisos del servidor.
    }
    if (aviso) {
        mostrarResultado(aviso.textContent.trim());
        aviso.hidden = true;
    } else if (guardado) {
        mostrarResultado(guardado);
    }
}

document.addEventListener('DOMContentLoaded', iniciar);

window.sig = { confirmar, mostrarResultado, recargarCon, abrirVentana: (id) => abrirVentana(porId(id)) };
