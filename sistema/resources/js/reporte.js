// Paso previo de un reporte: la vista previa responde a lo elegido.
export default ({ proyectos, rutas, ...inicio }) => ({
    ...inicio,
    proyectos,
    rutas,
    formato: 'pdf',
    tiene(clave) {
        return this.secciones.includes(clave);
    },
    /** Clase de la vista previa según la tinta elegida. */
    tono(color, gris = 'bg-slate-900') {
        return this.tinta === 'color' ? color : gris;
    },
    get cantidad() {
        const igual = (elegido, valor) => elegido === '' || elegido === String(valor);
        return this.proyectos.filter((p) => igual(this.estado, p.estado) && igual(this.objetivo, p.id_objetivo) && igual(this.responsable, p.id_responsable)).length;
    },
});
