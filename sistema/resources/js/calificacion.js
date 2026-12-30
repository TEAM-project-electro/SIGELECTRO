// Calificación por criterios: un grupo a la vez, con el puntaje estimado en vivo (misma fórmula que PriorizacionService).
export default ({ criterios, puntajes, sustentos }) => ({
    enviando: false,
    grupo: criterios[0]?.grupo,
    grupos: [...new Set(criterios.map((c) => c.grupo))],
    puntajes,
    sustentos,
    hecho(c) {
        return Number(this.puntajes[c.id]) > 0 && (this.sustentos[c.id] ?? '').trim().length >= 10;
    },
    get completos() {
        return criterios.filter((c) => this.hecho(c)).length;
    },
    get total() {
        return criterios.length;
    },
    avance(grupo) {
        const lista = criterios.filter((c) => c.grupo === grupo);
        return `${lista.filter((c) => this.hecho(c)).length}/${lista.length}`;
    },
    get puntaje() {
        const calificados = criterios.filter((c) => Number(this.puntajes[c.id]) > 0);
        if (calificados.length < criterios.length) return null;
        const suma = criterios.reduce((t, c) => t + c.peso, 0);
        return criterios.reduce((t, c) => t + (c.peso * (this.puntajes[c.id] - 1)) / 4, 0) / suma * 100;
    },
    get esUltimo() {
        return this.grupos.indexOf(this.grupo) === this.grupos.length - 1;
    },
    pasar(paso) {
        this.grupo = this.grupos[this.grupos.indexOf(this.grupo) + paso];
        this.$root.closest('.sig-ventana-cuerpo')?.scrollTo({ top: 0 });
    },
    /** Al guardar con datos pendientes, lleva al primer criterio incompleto en lugar de no hacer nada. */
    revisar(evento) {
        const falta = criterios.find((c) => !this.hecho(c));
        if (!falta) return;
        evento.preventDefault();
        this.grupo = falta.grupo;
        this.$nextTick(() => {
            const campo = document.getElementById(`sustento-${falta.id}`);
            campo.closest('fieldset').scrollIntoView({ block: 'center' });
            (Number(this.puntajes[falta.id]) > 0 ? campo : campo.closest('fieldset').querySelector('input[type=radio]')).focus();
        });
    },
});
