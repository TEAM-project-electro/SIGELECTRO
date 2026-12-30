// Formulario de riesgo: muestra en vivo la exposición (probabilidad × impacto) y su nivel.
export default (inicial, umbrales) => ({
    enviando: false,
    ...inicial,
    get p() {
        return this.tipo === 'Incidencia' ? 5 : Number(this.probabilidad);
    },
    get exposicion() {
        return this.p * Number(this.impacto);
    },
    get nivel() {
        if (this.exposicion >= umbrales.critica) return 'Crítico';
        return this.exposicion >= umbrales.media ? 'Medio' : 'Bajo';
    },
});
