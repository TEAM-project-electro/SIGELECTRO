// Carrusel del ingreso. Avanza solo, salvo que la persona lo pause, lo esté usando o prefiera menos movimiento.
export default (total) => ({
    actual: 0,
    pausado: matchMedia('(prefers-reduced-motion: reduce)').matches,
    enUso: false,
    reloj: null,
    init() {
        this.reloj = setInterval(() => {
            if (!this.pausado && !this.enUso && !document.hidden) this.actual = (this.actual + 1) % total;
        }, 6000);
    },
    destroy() {
        clearInterval(this.reloj);
    },
    ir(n) {
        this.actual = (n + total) % total;
        this.pausado = true;
    },
});
