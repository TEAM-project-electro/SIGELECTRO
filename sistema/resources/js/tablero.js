// Tablero gerencial: los datos llegan en #tablero-datos y cada gráfico ocupa su [data-grafico].
const soles = new Intl.NumberFormat('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
const mes = new Intl.DateTimeFormat('es-PE', { month: 'short', year: 'numeric', timeZone: 'UTC' });
const corto = (v) => (v >= 1e6 ? `${+(v / 1e6).toFixed(2)} M` : v >= 1e3 ? `${Math.round(v / 1e3)} mil` : `${v}`);
const monto = (v) => `S/ ${soles.format(v)}`;
const seguro = (texto) => String(texto).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

function filtrar(clave, valor) {
    const url = new URL(location.href);
    if (url.searchParams.get(clave) === String(valor)) url.searchParams.delete(clave);
    else url.searchParams.set(clave, valor);
    url.hash = '';
    location.assign(url);
}

async function iniciarGraficos(origen) {
    const d = JSON.parse(origen.textContent);
    const { crearGrafico, TINTA } = await import('./graficos');
    const dibujar = (nombre, opciones, alPulsar) => {
        const caja = document.querySelector(`[data-grafico="${nombre}"]`);
        if (!caja) return;
        const grafico = crearGrafico(caja, opciones(caja));
        if (alPulsar) grafico.on('click', alPulsar);
    };
    const ejeMonto = { type: 'value', axisLabel: { color: TINTA.suave, formatter: corto }, splitLine: { lineStyle: { color: TINTA.rejilla } }, splitNumber: 4 };

    dibujar('avance', () => ({
        tooltip: { show: false },
        series: [{
            type: 'gauge', startAngle: 200, endAngle: -20, min: 0, max: 100, radius: '105%', center: ['50%', '64%'],
            progress: { show: d.avance !== null, width: 16, roundCap: true, itemStyle: { color: '#3ba62d' } },
            axisLine: { roundCap: true, lineStyle: { width: 16, color: [[1, 'rgba(255,255,255,.16)']] } },
            pointer: { show: false }, axisTick: { show: false }, splitLine: { show: false }, axisLabel: { show: false }, detail: { show: false },
            data: [{ value: d.avance ?? 0 }],
        }],
    }));

    dibujar('estados', () => ({
        tooltip: { trigger: 'item', formatter: (p) => `${p.name}: <b>${p.value}</b> (${Math.round(p.percent)} %)` },
        series: [{
            type: 'pie', radius: ['62%', '94%'], cursor: 'pointer', itemStyle: { borderColor: '#fff', borderWidth: 2, borderRadius: 5 },
            label: { show: true, position: 'center', formatter: `{n|${d.total}}\n{t|proyectos}`, rich: { n: { fontSize: 30, fontWeight: 700, color: TINTA.fuerte, lineHeight: 34 }, t: { fontSize: 12, color: TINTA.suave } } },
            emphasis: { scaleSize: 4 },
            data: d.estados.filter((e) => e.value).map((e) => ({ name: e.name, value: e.value, itemStyle: { color: e.color } })),
        }],
    }), (p) => filtrar('estado', p.name));

    dibujar('planGasto', (caja) => {
        const angosto = caja.clientWidth < 520;
        const barra = (name, campo, color, ancho, z) => ({
            name, type: 'bar', barWidth: ancho, barGap: '-100%', z, cursor: 'pointer', itemStyle: { color, borderRadius: [0, 4, 4, 0] }, data: d.planGasto.map((p) => p[campo]),
        });
        // La barra angosta de gasto va dentro de la de plan; se desplaza media diferencia para quedar centrada.
        const gasto = { ...barra('Gasto', 'gasto', '#1672c2', 8, 3), barGap: '-75%' };
        return {
            grid: { left: 4, right: 62, top: 6, bottom: 2, containLabel: true },
            tooltip: {
                trigger: 'axis', axisPointer: { type: 'shadow' },
                formatter: ([i]) => {
                    const p = d.planGasto[i.dataIndex];
                    return `<b>${seguro(p.codigo)} ${seguro(p.nombre)}</b><br>Plan: ${monto(p.plan)}<br>Gasto: ${monto(p.gasto)}<br>Desviación: ${seguro(p.desviacion)}`;
                },
            },
            xAxis: ejeMonto,
            yAxis: {
                type: 'category', inverse: true, data: d.planGasto.map((p) => (angosto ? p.codigo : `${p.codigo}  ${p.nombre}`)),
                axisLine: { show: false }, axisTick: { show: false }, axisLabel: { color: TINTA.media, width: angosto ? 40 : 230, overflow: 'truncate' },
            },
            series: [
                { ...barra('Plan', 'plan', '#b3d4f1', 20, 2), label: { show: true, position: 'right', color: TINTA.media, fontWeight: 600, formatter: (p) => d.planGasto[p.dataIndex].desviacion } },
                gasto,
            ],
        };
    }, (p) => location.assign(d.planGasto[p.dataIndex].url));

    dibujar('evolucion', () => {
        const linea = (name, campo, color, extra) => ({
            name, type: 'line', clip: false, symbol: 'circle', symbolSize: 9, lineStyle: { width: 2.5, color, ...extra?.lineStyle }, itemStyle: { color, borderColor: '#fff', borderWidth: 2 },
            data: d.evolucion.map((p) => [`${p.fecha}T00:00:00Z`, p[campo]]), ...(extra?.area ? { areaStyle: { color, opacity: 0.1 } } : {}),
        });
        const tiempos = d.evolucion.map((p) => Date.parse(`${p.fecha}T00:00:00Z`));
        return {
            useUTC: true,
            grid: { left: 4, right: 26, top: 12, bottom: 2, containLabel: true },
            tooltip: {
                trigger: 'axis', axisPointer: { type: 'line', lineStyle: { color: TINTA.suave } },
                formatter: (s) => { const p = d.evolucion[s[0].dataIndex]; return `<b>Corte ${p.fecha}</b><br>Plan: ${monto(p.plan)}<br>Gasto: ${monto(p.gasto)}`; },
            },
            // La distancia entre cortes corresponde a los meses transcurridos.
            xAxis: { type: 'time', min: tiempos[0], max: tiempos.at(-1), axisLine: { lineStyle: { color: TINTA.rejilla } }, axisTick: { show: false }, axisLabel: { color: TINTA.suave, customValues: tiempos, hideOverlap: true, formatter: (v) => mes.format(v) } },
            yAxis: ejeMonto,
            series: [linea('Plan', 'plan', '#5a6b80', { lineStyle: { type: 'dashed' } }), linea('Gasto', 'gasto', '#1672c2', { area: true })],
        };
    });

    dibujar('inversion', () => {
        // Un solo color, más oscuro cuanto mayor es el monto.
        const orden = [...d.objetivos].sort((a, b) => b.monto - a.monto);
        const tonos = ['#00244d', '#003266', '#004182', '#0057a8', '#1672c2', '#2a7fc9'];
        return {
            tooltip: { formatter: (p) => (p.data?.codigo ? `<b>${seguro(p.data.codigo)}</b> ${seguro(p.data.descripcion)}<br>${monto(p.value)} en ${p.data.proyectos} ${p.data.proyectos === 1 ? 'proyecto' : 'proyectos'}` : ''), extraCssText: 'max-width:18rem;white-space:normal' },
            series: [{
                type: 'treemap', roam: false, nodeClick: false, breadcrumb: { show: false }, left: 0, top: 0, width: '100%', height: '100%', cursor: 'pointer',
                itemStyle: { gapWidth: 3, borderWidth: 0, borderColor: '#fff' },
                label: { color: '#fff', padding: 6, fontSize: 14, fontWeight: 700, lineHeight: 20, position: 'insideTopLeft', formatter: (p) => `${p.data.codigo}\nS/ ${corto(p.value)}` },
                data: orden.map((o, i) => ({ ...o, name: o.codigo, value: o.monto, itemStyle: { color: tonos[Math.min(i, tonos.length - 1)] } })),
            }],
        };
    }, (p) => p.data?.id && filtrar('id_objetivo', p.data.id));
}

const origen = document.getElementById('tablero-datos');
if (origen) iniciarGraficos(origen);

document.addEventListener('click', async (evento) => {
    const boton = evento.target.closest('[data-actualizar-datamart]');
    if (!boton) return;
    const si = await window.sig.confirmar({ titulo: '¿Actualizar el Data Mart?', detalle: 'Se copiarán los datos registrados hasta este momento.', boton: 'Actualizar', tono: 'info' });
    if (!si) return;
    boton.disabled = true;
    try {
        const respuesta = await fetch(boton.dataset.actualizarDatamart, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, Accept: 'application/json' } });
        const datos = await respuesta.json();
        if (!datos.exito) throw new Error(datos.mensaje);
        window.sig.recargarCon('Data Mart actualizado.');
    } catch (error) {
        boton.disabled = false;
        window.sig.mostrarResultado(error.message || 'No hay conexión con el servidor. Intente otra vez.', 'error');
    }
});
