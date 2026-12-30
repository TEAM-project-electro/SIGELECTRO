{{-- Hoja de estilo del documento. La base es en escala de grises; «.color» solo cambia los tonos, nunca la información. --}}
<style>
    .rep { --tinta: #111; --texto: #333; --tenue: #595959; --linea: #c9c9c9; --suave: #f3f3f3; --banda: #e4e4e4;
        width: 100%; max-width: {{ $orientacion === 'portrait' ? '210mm' : '297mm' }}; margin: 0 auto; padding: 12mm; background: #fff; color: var(--texto);
        font-size: 11px; line-height: 1.4; border: 1px solid var(--linea); box-shadow: 0 8px 30px rgb(0 0 0 / .08); }
    .rep strong, .rep b, .rep h1, .rep h2 { color: var(--tinta); font-weight: 700; }
    .rep .num { font-variant-numeric: tabular-nums; white-space: nowrap; }

    .rep-cabecera { display: flex; align-items: center; justify-content: space-between; gap: 6mm; padding-bottom: 4mm; border-bottom: 3px solid var(--tinta); }
    .rep-cabecera img { height: 9mm; width: auto; filter: grayscale(1) contrast(1.3); }
    .rep-cabecera p { text-align: right; font-size: 10px; color: var(--tenue); }
    .rep-cabecera p b { display: block; font-size: 11px; }
    .rep-titulo { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 3mm; margin: 5mm 0 4mm; }
    .rep-titulo h1 { font-size: 23px; line-height: 1.15; letter-spacing: -.01em; overflow-wrap: anywhere; }
    .rep-sello { border: 1.5px solid var(--tinta); padding: 1px 8px; font-size: 9.5px; font-weight: 700; color: var(--tinta); letter-spacing: .04em; }

    .rep-ficha { display: grid; grid-template-columns: repeat(4, 1fr); border: 1px solid var(--linea); border-width: 1px 0 0 1px; }
    .rep-ficha div { padding: 5px 9px; border: 1px solid var(--linea); border-width: 0 1px 1px 0; min-width: 0; }
    .rep-ficha dt { font-size: 9px; color: var(--tenue); }
    .rep-ficha dd { font-weight: 600; color: var(--tinta); overflow-wrap: anywhere; }
    .rep-ficha dd small { display: block; font-size: 9px; font-weight: 400; color: var(--tenue); }
    .rep-ficha .ancho { grid-column: span 2; }

    .rep-nota { margin-top: 4mm; padding: 7px 11px; border: 1px solid var(--linea); border-left: 4px solid var(--tinta); break-inside: avoid; }
    .rep-seccion { margin-top: 8mm; }
    .rep-seccion.junta { break-inside: avoid; }
    .rep-seccion > h2 { display: flex; align-items: center; gap: 8px; margin-bottom: 3mm; font-size: 14px; break-after: avoid; }
    .rep-seccion > h2 > span { display: grid; place-items: center; width: 20px; height: 20px; background: var(--tinta); color: #fff; font-size: 11px; }
    .rep-seccion > h2 > small { margin-left: auto; font-size: 10px; font-weight: 400; color: var(--tenue); }

    .rep-cifras { display: grid; grid-template-columns: repeat(4, 1fr); border: 1.5px solid var(--tinta); break-inside: avoid; }
    .rep-cifras > div { padding: 9px 12px; border-left: 1px solid var(--linea); min-width: 0; }
    .rep-cifras > div:first-child { border-left: 0; }
    .rep-cifras dt { font-size: 10px; font-weight: 600; color: var(--texto); }
    .rep-cifras dd b { display: block; margin: 1px 0 5px; font-size: 24px; line-height: 1.15; font-variant-numeric: tabular-nums; }
    .rep-cifras dd span { display: block; margin-top: 5px; font-size: 9.5px; color: var(--tenue); }
    .rep-dos { break-inside: avoid; display: grid; grid-template-columns: 1.15fr 1fr; gap: 6mm; margin-top: 5mm; align-items: start; }
    .rep-dos h3 { margin-bottom: 2mm; font-size: 11px; font-weight: 700; color: var(--tinta); }
    .rep-lectura li { padding: 4px 0 4px 12px; border-top: 1px solid var(--linea); position: relative; }
    .rep-lectura li::before { content: ""; position: absolute; left: 0; top: 10px; width: 5px; height: 5px; background: var(--tinta); }

    .rep-barra { display: block; height: 6px; min-width: 14mm; background: #dcdcdc; }
    .rep-barra i { display: block; height: 100%; background: var(--tinta); }
    .rep-avance { display: flex; align-items: center; gap: 6px; }
    .rep-avance .rep-barra { flex: 1; }
    .rep-avance b { min-width: 11mm; text-align: right; }

    .rep-tabla { overflow-x: auto; }
    .rep table { width: 100%; border-collapse: collapse; font-size: 10px; border-bottom: 1.5px solid var(--tinta); }
    .rep th { padding: 5px 7px; background: var(--tinta); color: #fff; font-size: 9.5px; font-weight: 600; text-align: left; vertical-align: bottom; }
    .rep th.grupo { text-align: center; border-left: 1px solid #777; border-bottom: 1px solid #777; }
    .rep td { padding: 5px 7px; border-bottom: 1px solid var(--linea); vertical-align: top; }
    .rep th.der, .rep td.der { text-align: right; }
    .rep td.cod { font-weight: 700; color: var(--tinta); }
    .rep td.nom { min-width: 38mm; color: var(--tinta); }
    .rep td.nada { color: var(--tenue); }
    .rep tr { break-inside: avoid; }
    .rep tr.estado td { background: var(--banda); font-weight: 700; color: var(--tinta); break-after: avoid; }
    .rep tr.total td { border-top: 1.5px solid var(--tinta); border-bottom: 0; background: var(--suave); font-weight: 700; color: var(--tinta); }
    .rep-marca { display: inline-block; padding: 0 6px; border: 1px solid var(--tinta); font-size: 9px; font-weight: 700; line-height: 1.5; color: var(--tinta); white-space: nowrap; }
    .rep-marca.fuerte { background: var(--tinta); color: #fff; }
    .rep-marca.media { background: #cfcfcf; }
    .rep-pie { margin-top: 8mm; padding-top: 3mm; border-top: 1px solid var(--linea); font-size: 9.5px; color: var(--tenue); break-inside: avoid; }
    .rep-pie dl { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 6mm; }
    .rep-pie dt, .rep-pie dd { display: inline; }

    @if($tinta === 'color')
    .rep.color { --tinta: #00244d; --texto: #334155; --tenue: #52627a; --linea: #cbd8e6; --suave: #eef5fc; --banda: #e6eff9; }
    .rep.color .rep-cabecera { border-bottom-color: #0057a8; position: relative; }
    .rep.color .rep-cabecera::after { content: ""; position: absolute; left: 0; bottom: -3px; width: 34mm; height: 3px; background: #3ba62d; }
    .rep.color .rep-cabecera img { filter: none; }
    .rep.color .rep-sello { border-color: #b45309; background: #fffbeb; color: #92400e; }
    .rep.color .rep-nota { border-left-color: #0057a8; background: #f6fafe; }
    .rep.color .rep-ficha div { background: #f8fbfe; }
    .rep.color .rep-seccion > h2 > span { background: #0057a8; }
    .rep.color .rep-cifras { border-color: var(--linea); }
    .rep.color .rep-cifras > div { border-top: 4px solid #0057a8; }
    .rep.color .rep-cifras .k-avance { border-top-color: #2d8821; }
    .rep.color .rep-cifras .k-retraso { border-top-color: #be123c; }
    .rep.color .rep-cifras .k-desvio { border-top-color: #b45309; }
    .rep.color .rep-barra { background: #dfe8f1; }
    .rep.color .rep-barra i { background: #1672c2; }
    .rep.color .k-avance .rep-barra i, .rep.color .t-avance .rep-barra i { background: #2d8821; }
    .rep.color .k-retraso .rep-barra i { background: #be123c; }
    .rep.color .k-retraso b.alerta, .rep.color td b.alerta { color: #be123c; }
    .rep.color .k-desvio .rep-barra i { background: #b45309; }
    .rep.color .rep-lectura li::before { background: #3ba62d; }
    .rep.color th { background: #00305f; }
    .rep.color th.grupo { border-color: #5f86ad; }
    .rep.color .e-pendiente .rep-barra i { background: #d97706; }
    .rep.color .e-cerrado .rep-barra i { background: #5b6b82; }
    .rep.color tr.estado td { background: #e3eefa; }
    .rep.color tr.estado.e-pendiente td { background: #fdf0db; }
    .rep.color tr.estado.e-cerrado td { background: #e8ecf1; }
    .rep.color .rep-marca { border-color: #2d8821; background: #effaf0; color: #236b1a; }
    .rep.color .rep-marca.fuerte { border-color: #be123c; background: #be123c; color: #fff; }
    .rep.color .rep-marca.media { border-color: #d97706; background: #fef3c7; color: #7c2d12; }
    @endif

    @media screen and (max-width: 760px) {
        .rep { padding: 5mm; }
        .rep-ficha, .rep-cifras { grid-template-columns: 1fr 1fr; }
        .rep-cifras > div:nth-child(3) { border-left: 0; }
        .rep-cifras > div:nth-child(n+3) { border-top: 1px solid var(--linea); }
        .rep-cifras dd b { font-size: 20px; }
        .rep-dos, .rep-pie dl { grid-template-columns: 1fr; }
        .rep-tabla table { min-width: 640px; }
        .rep-dos .rep-tabla table { min-width: 0; }
    }
    @page {
        size: A4 {{ $orientacion }};
        margin: 11mm 12mm 14mm;
        @bottom-left { content: "Electrocentro S. A.  |  Reporte emitido el {{ $fecha_emision }}"; font: 8px sans-serif; color: #595959; }
        @bottom-right { content: "Página " counter(page) " de " counter(pages); font: 8px sans-serif; color: #595959; }
    }
    @media print {
        body { background: #fff !important; padding: 0 !important; min-height: 0 !important; }
        .no-print { display: none !important; }
        .rep { max-width: none; padding: 0; border: 0; box-shadow: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .rep-tabla { overflow: visible; }
        .rep thead { display: table-header-group; }
        .rep-detalle tbody tr:nth-child(-n+4) { break-after: avoid; }
        .rep-seccion { margin-top: 6mm; }
        .rep-pie { margin-top: 4mm; padding-top: 2mm; font-size: 8.5px; }
        .rep-detalle td { padding-top: 3.5px; padding-bottom: 3.5px; line-height: 1.3; }
        @if($orientacion === 'portrait')
        .rep table { font-size: 9px; }
        .rep th { font-size: 8.5px; }
        .rep th, .rep td { padding: 4px 5px; }
        .rep td.nom { min-width: 30mm; }
        .rep-cifras dd b { font-size: 20px; }
        @endif
    }
</style>
