// Gráficos con Apache ECharts. Solo se importan las piezas usadas y se cargan en las páginas que tienen gráficos.
import * as echarts from 'echarts/core';
import { BarChart, GaugeChart, LineChart, PieChart, ScatterChart, TreemapChart } from 'echarts/charts';
import { GridComponent, MarkLineComponent, TooltipComponent } from 'echarts/components';
import { LabelLayout } from 'echarts/features';
import { SVGRenderer } from 'echarts/renderers';

echarts.use([BarChart, GaugeChart, LineChart, PieChart, ScatterChart, TreemapChart, GridComponent, MarkLineComponent, TooltipComponent, LabelLayout, SVGRenderer]);

export const TINTA = { fuerte: '#0f172a', media: '#334155', suave: '#5a6b80', rejilla: '#e6ecf3' };

export function crearGrafico(caja, opciones) {
    const quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const grafico = echarts.init(caja, null, { renderer: 'svg' });
    grafico.setOption({
        animation: !quieto,
        animationDuration: 700,
        textStyle: { fontFamily: getComputedStyle(document.body).fontFamily, fontSize: 12 },
        ...opciones,
        tooltip: {
            backgroundColor: '#001836', borderWidth: 0, padding: [8, 12], confine: true,
            textStyle: { color: '#fff', fontSize: 12.5 }, ...opciones.tooltip,
        },
    });
    // También se ajusta cuando una pestaña oculta pasa a verse.
    new ResizeObserver(() => caja.clientWidth && grafico.resize()).observe(caja);
    return grafico;
}
