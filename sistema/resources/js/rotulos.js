// Rótulo de los botones que solo muestran un icono: aparece al pasar el cursor o al llegar con el teclado.
let rotulo = null;

function ocultar() {
    rotulo?.remove();
    rotulo = null;
}

function mostrar(el) {
    ocultar();
    const caja = el.getBoundingClientRect();
    rotulo = Object.assign(document.createElement('div'), { className: 'sig-rotulo', textContent: el.dataset.rotulo });
    rotulo.setAttribute('aria-hidden', 'true');
    // Dentro de una ventana, el rótulo debe vivir en ella para verse por encima.
    (el.closest('dialog') ?? document.body).append(rotulo);
    const ancho = rotulo.offsetWidth;
    const arriba = caja.top > 48;
    rotulo.style.left = `${Math.min(innerWidth - ancho - 8, Math.max(8, caja.left + caja.width / 2 - ancho / 2))}px`;
    rotulo.style.top = `${arriba ? caja.top - rotulo.offsetHeight - 6 : caja.bottom + 6}px`;
}

const objetivo = (e) => e.target.closest?.('[data-rotulo]');
document.addEventListener('mouseover', (e) => (objetivo(e) ? mostrar(objetivo(e)) : ocultar()));
document.addEventListener('focusin', (e) => objetivo(e)?.matches(':focus-visible') && mostrar(objetivo(e)));
document.addEventListener('focusout', ocultar);
document.addEventListener('click', ocultar);
document.addEventListener('scroll', ocultar, true);
