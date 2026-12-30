// Pestañas de la ficha. Un enlace como /proyectos/1#riesgos abre esa sección; al guardar un formulario se vuelve a la última usada.
const ALIAS = { presupuesto: 'cortes', cronograma: 'hitos' };

export default (claves, idProyecto) => ({
    pestana: claves[0],
    init() {
        let guardada = null;
        try {
            guardada = JSON.parse(sessionStorage.getItem('sig-ficha'));
        } catch {
            // Sin almacenamiento se abre la primera sección.
        }
        if (guardada?.id === idProyecto && claves.includes(guardada.pestana)) this.pestana = guardada.pestana;
        this.leerEnlace();
    },
    leerEnlace() {
        const pedida = location.hash.slice(1);
        const clave = ALIAS[pedida] ?? pedida;
        if (claves.includes(clave)) this.elegir(clave);
    },
    elegir(clave) {
        this.pestana = clave;
        history.replaceState(null, '', `#${clave}`);
        try {
            sessionStorage.setItem('sig-ficha', JSON.stringify({ id: idProyecto, pestana: clave }));
        } catch {
            // La sección sigue abierta aunque no se pueda recordar.
        }
    },
    mover(paso) {
        const clave = claves[(claves.indexOf(this.pestana) + paso + claves.length) % claves.length];
        this.elegir(clave);
        document.getElementById(`tab-${clave}`)?.focus();
    },
});
