// Marco común: barra lateral completa o contraída (se recuerda en este navegador) y rótulos de los iconos.
const raiz = document.documentElement;
const estaContraida = () => raiz.classList.contains('barra-mini');

export function fijarBarra(contraida) {
    raiz.classList.toggle('barra-mini', contraida);
    try {
        localStorage.setItem('sig-barra', contraida ? 'mini' : 'completa');
    } catch {
        // Sin almacenamiento, la elección dura solo esta página.
    }
    ocultarGlobo();
}

let globo = null;

function ocultarGlobo() {
    globo?.remove();
    globo = null;
}

function mostrarGlobo(el) {
    ocultarGlobo();
    if (!estaContraida() || !window.matchMedia('(min-width: 1024px)').matches) return;
    const caja = el.getBoundingClientRect();
    globo = Object.assign(document.createElement('div'), { className: 'sig-globo', textContent: el.dataset.globo });
    globo.setAttribute('aria-hidden', 'true');
    globo.style.left = `${caja.right + 10}px`;
    globo.style.top = `${caja.top + caja.height / 2}px`;
    document.body.append(globo);
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-contraer]').forEach((boton) => boton.addEventListener('click', () => {
        fijarBarra(!estaContraida());
        // El botón pulsado queda oculto: el foco pasa a su equivalente visible.
        [...document.querySelectorAll('[data-contraer]')].find((b) => b.offsetParent)?.focus();
    }));

    document.querySelectorAll('[data-globo]').forEach((el) => {
        el.addEventListener('mouseenter', () => mostrarGlobo(el));
        el.addEventListener('mouseleave', ocultarGlobo);
        el.addEventListener('focus', () => el.matches(':focus-visible') && mostrarGlobo(el));
        el.addEventListener('blur', ocultarGlobo);
    });

    document.querySelectorAll('input[name=preferencia_barra]').forEach((opcion) => {
        opcion.checked = (opcion.value === 'mini') === estaContraida();
        opcion.addEventListener('change', () => fijarBarra(opcion.value === 'mini'));
    });
});
