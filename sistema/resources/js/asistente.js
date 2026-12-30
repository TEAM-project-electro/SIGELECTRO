/**
 * Asistente de consulta y Agente de Decisión (DSS) sin recargar la página.
 *
 * Seguridad: el servidor devuelve fragmentos HTML ya escapados por Blade y RagFormato;
 * el texto del usuario se pinta solo con textContent. Si algo falla (validación,
 * sesión vencida, red), el formulario se envía de forma tradicional.
 */

const MENSAJES_ESPERA = [
    'Buscando en las fuentes autorizadas…',
    'Contrastando con los datos de la cartera…',
    'Verificando las citas…',
    'Redactando la respuesta…',
];

/** Barras horizontales del puntaje de cada proyecto, con las líneas de los niveles Alto (40) y Crítico (65). */
export async function dibujarRanking(raiz = document) {
    const cajas = [...raiz.querySelectorAll('[data-grafico-ranking]')].filter((c) => !c.dataset.dibujado);
    if (!cajas.length) return;
    const { crearGrafico, TINTA } = await import('./graficos');
    cajas.forEach((caja) => {
        const datos = JSON.parse(caja.dataset.graficoRanking);
        caja.dataset.dibujado = '1';
        crearGrafico(caja, {
            grid: { left: 4, right: 40, top: 22, bottom: 4, containLabel: true },
            tooltip: { trigger: 'item', formatter: ({ dataIndex: i }) => `<b>${datos[i].codigo}</b> ${datos[i].nombre}<br>${datos[i].nivel}: ${datos[i].puntaje} de 100` },
            xAxis: { type: 'value', min: 0, max: 100, interval: 25, axisLabel: { color: TINTA.suave }, splitLine: { lineStyle: { color: TINTA.rejilla } } },
            yAxis: { type: 'category', inverse: true, data: datos.map((d) => d.codigo), axisTick: { show: false }, axisLine: { show: false }, axisLabel: { color: TINTA.fuerte, fontWeight: 600 } },
            series: [{
                type: 'bar', barMaxWidth: 18,
                data: datos.map((d) => ({ value: d.puntaje, itemStyle: { color: d.color, borderRadius: [0, 4, 4, 0] } })),
                label: { show: true, position: 'right', color: TINTA.fuerte, fontWeight: 600 },
                markLine: {
                    symbol: 'none', silent: true, lineStyle: { color: '#8494a8', type: 'dashed' },
                    label: { formatter: '{b}', color: TINTA.suave, fontWeight: 600 },
                    data: [{ name: 'Alto', xAxis: 40 }, { name: 'Crítico', xAxis: 65 }],
                },
            }],
        });
    });
}

/** Envía el formulario y devuelve el fragmento HTML, o null si hay que recurrir al envío tradicional. */
async function enviarParcial(form) {
    const respuesta = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        headers: { 'X-Asistente-Parcial': '1', Accept: 'text/html' },
    });
    if (respuesta.status === 429) {
        return { limite: true };
    }
    if (respuesta.redirected || !respuesta.ok) {
        return null;
    }
    return { html: await respuesta.text() };
}

function envioTradicional(form) {
    // submit() no dispara el evento "submit", así que no se repite la vía AJAX.
    HTMLFormElement.prototype.submit.call(form);
}

function iniciarChat(chat) {
    // La conversación se guarda solo en esta pestaña y por usuario: sigue al cambiar de página y se borra al cerrar sesión.
    const clave = `sig-chat-${chat.dataset.usuario}`;

    const log = chat.querySelector('[data-chat-log]');
    const form = chat.querySelector('[data-chat-form]');
    const campo = form.querySelector('textarea[name="pregunta"]');
    const boton = form.querySelector('[data-chat-enviar]');
    const contador = form.querySelector('[data-chat-contador]');
    const tplEscribiendo = document.getElementById('tpl-escribiendo');
    const tplAviso = document.getElementById('tpl-aviso');
    const limite = chat.dataset.limiteMinuto;
    let ocupado = false;

    const guardar = () => {
        try {
            const mensajes = [...log.querySelectorAll('[data-mensaje]:not([data-mensaje=escribiendo])')].slice(-12);
            sessionStorage.setItem(clave, mensajes.map((n) => n.outerHTML).join(''));
        } catch {
            // Sin espacio o sin almacenamiento, la conversación dura solo esta página.
        }
    };
    const recuperar = () => {
        if (log.querySelector('[data-mensaje]')) return guardar();
        try {
            // Es el mismo HTML que el servidor ya devolvió escapado en esta sesión.
            log.insertAdjacentHTML('beforeend', (sessionStorage.getItem(clave) ?? '').replaceAll('sig-burbuja-entrada', ''));
        } catch {
            // Se empieza una conversación nueva.
        }
    };

    const ajustarCampo = () => {
        campo.style.height = 'auto';
        // Con el campo vacío manda la altura de una línea: el texto de ayuda no debe estirarlo ni recortarse.
        if (campo.value !== '') campo.style.height = `${Math.min(campo.scrollHeight, 160)}px`;
        contador.textContent = String(campo.value.length);
    };

    const alFinal = () => {
        log.scrollTop = log.scrollHeight;
    };

    const agregarUsuario = (texto) => {
        const fila = document.createElement('div');
        fila.className = 'flex justify-end sig-burbuja-entrada';
        fila.dataset.mensaje = 'usuario';
        const burbuja = document.createElement('div');
        burbuja.className = 'max-w-[36rem] rounded-2xl rounded-tr-md bg-brand-700 text-white px-4 py-2.5 text-sm whitespace-pre-line break-words';
        burbuja.textContent = texto;
        fila.appendChild(burbuja);
        log.appendChild(fila);
    };

    const agregarAviso = (texto) => {
        const nodo = tplAviso.content.firstElementChild.cloneNode(true);
        nodo.querySelector('[data-aviso-texto]').textContent = texto;
        log.appendChild(nodo);
    };

    campo.addEventListener('input', ajustarCampo);
    campo.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            form.requestSubmit();
        }
    });

    chat.querySelectorAll('[data-sugerencia]').forEach((b) => {
        b.addEventListener('click', () => {
            campo.value = b.dataset.sugerencia;
            ajustarCampo();
            form.requestSubmit();
        });
    });

    document.querySelector('[data-chat-reiniciar]')?.addEventListener('click', () => {
        log.querySelectorAll('[data-mensaje]').forEach((n) => n.remove());
        guardar();
        log.scrollTop = 0;
        campo.value = '';
        ajustarCampo();
        campo.focus();
    });

    form.addEventListener('submit', async (e) => {
        const texto = campo.value.trim();
        if (!form.checkValidity() || texto === '') return; // deja actuar la validación nativa
        e.preventDefault();
        if (ocupado) return;
        ocupado = true;
        boton.disabled = true;

        agregarUsuario(texto);
        const escribiendo = tplEscribiendo.content.firstElementChild.cloneNode(true);
        log.appendChild(escribiendo);
        alFinal();

        const textoEspera = escribiendo.querySelector('[data-escribiendo-texto]');
        let paso = 0;
        const rotador = setInterval(() => {
            paso = Math.min(paso + 1, MENSAJES_ESPERA.length - 1);
            textoEspera.textContent = MENSAJES_ESPERA[paso];
        }, 1400);

        try {
            const r = await enviarParcial(form);
            if (r === null) {
                envioTradicional(form);
                return;
            }
            escribiendo.remove();
            if (r.limite) {
                agregarAviso(`Alcanzó el límite de ${limite} consultas por minuto. Es una protección contra abuso del servicio: espere un momento y vuelva a intentarlo.`);
            } else {
                const contenedor = document.createElement('div');
                contenedor.innerHTML = r.html;
                const nuevo = contenedor.firstElementChild;
                if (nuevo) {
                    log.appendChild(nuevo);
                    // Desplaza solo la conversación (no la página) hasta el inicio de la respuesta.
                    const desplazamiento = nuevo.getBoundingClientRect().top - log.getBoundingClientRect().top - 12;
                    log.scrollBy({ top: desplazamiento, behavior: 'smooth' });
                }
                campo.value = '';
                ajustarCampo();
            }
        } catch {
            escribiendo.remove();
            agregarAviso('No se pudo contactar con el servidor. Revise la conexión e inténtelo de nuevo.');
        } finally {
            clearInterval(rotador);
            guardar();
            ocupado = false;
            boton.disabled = false;
            campo.focus();
        }
    });

    recuperar();
    ajustarCampo();
    if (log.querySelector('[data-mensaje]')) alFinal();
}

function iniciarAgente() {
    const form = document.querySelector('[data-agente-form]');
    if (!form) return;

    const destino = document.querySelector('[data-agente-resultado]');
    const pasos = [...document.querySelectorAll('[data-agente-pipeline] .sig-paso')];
    const boton = form.querySelector('[data-agente-enviar]');
    const textoBoton = form.querySelector('[data-agente-texto]');
    const textoOriginal = textoBoton.textContent;
    let ocupado = false;

    const marcar = (indiceActivo, todosHechos = false) => {
        pasos.forEach((p, i) => {
            p.dataset.estado = todosHechos || i < indiceActivo ? 'hecho' : i === indiceActivo ? 'activo' : 'pendiente';
        });
    };

    form.addEventListener('submit', async (e) => {
        if (!form.checkValidity()) return;
        e.preventDefault();
        if (ocupado) return;
        ocupado = true;
        boton.disabled = true;
        textoBoton.textContent = 'Analizando cartera…';
        destino.querySelector('[data-dictamen]')?.classList.add('opacity-40');

        let activo = 0;
        marcar(activo);
        const avance = setInterval(() => {
            activo = Math.min(activo + 1, pasos.length - 2); // el control humano se marca al terminar
            marcar(activo);
        }, 700);
        const minimo = new Promise((ok) => setTimeout(ok, 1600)); // deja ver el recorrido del agente

        try {
            const [r] = await Promise.all([enviarParcial(form), minimo]);
            if (r === null) {
                envioTradicional(form);
                return;
            }
            clearInterval(avance);
            if (r.limite) {
                marcar(-1);
                destino.innerHTML = '';
                const aviso = document.createElement('div');
                aviso.className = 'rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900';
                aviso.textContent = 'Alcanzó el límite de ejecuciones por minuto (protección contra abuso). Espere un momento.';
                destino.appendChild(aviso);
                return;
            }
            marcar(pasos.length, true);
            destino.innerHTML = r.html;
            dibujarRanking(destino);
            destino.firstElementChild?.scrollIntoView({ block: 'start', behavior: 'smooth' });
        } catch {
            marcar(-1);
            destino.querySelector('[data-dictamen]')?.classList.remove('opacity-40');
        } finally {
            clearInterval(avance);
            ocupado = false;
            boton.disabled = false;
            textoBoton.textContent = textoOriginal;
        }
    });
}

function iniciar() {
    document.querySelectorAll('[data-chat]').forEach(iniciarChat);
    document.querySelector('form[action$="/logout"]')?.addEventListener('submit', () => {
        Object.keys(sessionStorage).filter((k) => k.startsWith('sig-chat-')).forEach((k) => sessionStorage.removeItem(k));
    });
    iniciarAgente();
    dibujarRanking();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', iniciar);
} else {
    iniciar();
}
