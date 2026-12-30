import './bootstrap';
import Alpine from 'alpinejs';
import './asistente';
import './marco';
import './rotulos';
import './ventanas';
import './tablero';
import fichaPestanas from './ficha';
import menuCuenta from './menu-cuenta';
import calificacion from './calificacion';
import riesgo from './riesgo';
import reporte from './reporte';
import carrusel from './carrusel';

window.Alpine = Alpine;
window.fichaPestanas = fichaPestanas;

Alpine.data('menuCuenta', menuCuenta);
Alpine.data('calificacion', calificacion);
Alpine.data('riesgo', riesgo);
Alpine.data('reporte', reporte);
Alpine.data('carrusel', carrusel);
Alpine.data('asistenteFlotante', () => ({
    abierto: false,
    fijar(valor) {
        this.abierto = valor;
        this.$nextTick(() => (valor ? this.$refs.panel.querySelector('textarea') : this.$refs.boton)?.focus());
        if (valor) this.$nextTick(() => this.$refs.panel.querySelector('[data-chat-log]')?.scrollTo({ top: 1e6 }));
    },
}));

Alpine.start();
