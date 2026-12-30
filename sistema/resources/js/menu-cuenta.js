// Menú de la cuenta: se abre con clic, Enter o flecha abajo, se recorre con flechas y se cierra con Escape.
export default () => ({
    abierto: false,
    opciones() {
        return [...this.$refs.menu.querySelectorAll('[role=menuitem]')];
    },
    alternar() {
        this.abierto ? this.cerrar() : this.abrir();
    },
    abrir() {
        this.abierto = true;
        this.$nextTick(() => this.opciones()[0]?.focus());
    },
    cerrar(devolverFoco = false) {
        if (this.abierto && devolverFoco) this.$refs.boton.focus();
        this.abierto = false;
    },
    mover(paso) {
        const lista = this.opciones();
        lista[(lista.indexOf(document.activeElement) + paso + lista.length) % lista.length]?.focus();
    },
});
