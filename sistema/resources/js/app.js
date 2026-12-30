import './bootstrap';
import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import './asistente';
import './marco';
import fichaPestanas from './ficha';
import menuCuenta from './menu-cuenta';

window.Alpine = Alpine;
window.Chart = Chart;
window.fichaPestanas = fichaPestanas;

Alpine.data('menuCuenta', menuCuenta);

Alpine.start();
