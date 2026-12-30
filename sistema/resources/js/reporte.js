// Paso previo de un reporte: la vista previa responde a lo elegido.
export default ({ proyectos, rutas, ...inicio }) => ({
    ...inicio,
    proyectos,
    rutas,
    formato: 'pdf',
    tiene(clave) {
        return this.secciones.includes(clave);
    },
    get cantidad() {
        const igual = (elegido, valor) => elegido === '' || elegido === String(valor);
        return this.proyectos.filter((p) => igual(this.estado, p.estado) && igual(this.objetivo, p.id_objetivo) && igual(this.responsable, p.id_responsable)).length;
    },
});
