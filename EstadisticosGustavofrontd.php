<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sistema de Reportes — VentasPro-V1</title>

<link href="https://fonts.googleapis.com/css2?family=Nunito:wght@300;400;600;700;800;900&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<link  rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
<link  rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>

<style>
/* =========================================================
   VARIABLES
========================================================= */
:root {
  --c1: #667eea;
  --c2: #764ba2;
  --grad:        linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  --grad-r:      linear-gradient(135deg, #764ba2 0%, #667eea 100%);
  --grad-soft:   linear-gradient(135deg, rgba(102,126,234,.10) 0%, rgba(118,75,162,.10) 100%);

  --white:     #ffffff;
  --border-w:  rgba(102,126,234,.30);
  --border-w2: rgba(118,75,162,.18);

  --txt-d:  #1a1030;
  --txt-d2: #4a3f6a;
  --txt-d3: #8a7faa;

  --font:  'Nunito', sans-serif;
  --mono:  'Fira Code', monospace;
  --r:  14px;
  --r2: 20px;
  --r3: 28px;

  /* Card border-gradient style favorito */
  --card-border: 4px solid transparent;
  --card-bg: linear-gradient(#fff, #fff) padding-box,
             linear-gradient(135deg, #667eea 0%, #764ba2 100%) border-box;
}

/* =========================================================  RESET */
*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
html { scroll-behavior: smooth; }

body {
  font-family: var(--font);
  background: #ffffff;
  min-height: 100vh;
  color: #000000;
}

/* =========================================================  HEADER */
.site-header {
  position: sticky; top:0; z-index:300;
  background: var(--grad);
  border-bottom: 1px solid rgba(118,75,162,.3);
  padding: 0 40px;
  height: 68px;
  display: flex; align-items:center; justify-content:space-between;
}

.logo { display:flex; align-items:center; gap:12px; }

.logo-box {
  width:40px; height:40px;
  background: rgba(255,255,255,.18);
  border: 1px solid rgba(255,255,255,.35);
  border-radius: 12px;
  display:grid; place-items:center;
  font-size:20px;
  box-shadow: 0 4px 16px rgba(0,0,0,.15);
}

.logo-name {
  font-size:1.5rem; font-weight:900;
  color: #ffffff;
  letter-spacing:-0.5px;
}
.logo-name span { font-weight:300; opacity:.75; }

.hdr-right { display:flex; align-items:center; gap:12px; }

.hdr-pill {
  font-family: var(--mono); font-size:.65rem;
  color: rgba(255,255,255,.85);
  background: rgba(255,255,255,.12);
  border: 1px solid rgba(255,255,255,.25);
  padding:5px 14px; border-radius:20px;
  letter-spacing:1.5px; text-transform:uppercase;
}

.hdr-dot {
  width:9px; height:9px; border-radius:50%;
  background:#7fffd4;
  box-shadow:0 0 10px #7fffd4, 0 0 4px #7fffd4;
  animation: blink 2s ease infinite;
}
@keyframes blink { 0%,100%{opacity:1} 50%{opacity:.3} }

/* =========================================================  PANEL CONSULTA */
.panel {
  position:relative; z-index:1;
  background: #f8f7fd;
  border-bottom: 1px solid var(--border-w2);
  padding: 32px 40px;
}

.panel-label {
  font-family: var(--mono); font-size:.65rem;
  color: var(--txt-d3);
  text-transform:uppercase; letter-spacing:2.5px;
  margin-bottom:18px;
  display:flex; align-items:center; gap:10px;
}
.panel-label::before {
  content:'';
  display:inline-block; width:20px; height:1px;
  background: var(--c1); opacity:.5;
}

.fields {
  display:grid;
  grid-template-columns: 175px 175px 1fr auto;
  gap:14px; align-items:end;
}

.f { display:flex; flex-direction:column; gap:6px; }

.f label {
  font-family:var(--mono); font-size:.62rem;
  color: var(--txt-d2);
  text-transform:uppercase; letter-spacing:2px;
  font-weight:700;
}

.f input, .f select {
  background: #ffffff;
  border: 1.5px solid var(--border-w);
  border-radius: var(--r);
  color: #000000;
  padding:11px 14px;
  font-size:.88rem; font-family:var(--font);
  font-weight:700;
  outline:none;
  transition: border-color .2s, box-shadow .2s;
  -webkit-appearance:none;
}
.f input::placeholder { color:var(--txt-d3); font-weight:400; }
.f input:focus, .f select:focus {
  border-color: var(--c1);
  box-shadow: 0 0 0 3px rgba(102,126,234,.15);
}
.f select option { background:#fff; color:#000; }

.btn-query {
  position:relative; overflow:hidden;
  background: var(--grad);
  color: #ffffff;
  border:none; border-radius:var(--r);
  padding:11px 36px;
  font-size:.9rem; font-weight:800; font-family:var(--font);
  cursor:pointer; letter-spacing:.3px;
  box-shadow:0 6px 24px rgba(102,126,234,.35);
  transition:all .2s; white-space:nowrap;
}
.btn-query:hover { transform:translateY(-2px); box-shadow:0 10px 32px rgba(102,126,234,.45); }
.btn-query:active { transform:translateY(0); }
.btn-query:disabled {
  background: #ddd; color:#999;
  box-shadow:none; cursor:not-allowed; transform:none;
}

/* =========================================================  MAIN */
.main {
  position:relative; z-index:1;
  padding:44px 40px;
  max-width:1720px; margin:0 auto;
}

/* =========================================================  IDLE */
.idle {
  display:flex; flex-direction:column; align-items:center;
  justify-content:center; min-height:56vh;
  gap:20px; text-align:center;
}
.idle-orb {
  width:88px; height:88px;
  background: var(--grad);
  border-radius:50%;
  display:grid; place-items:center;
  font-size:2.4rem;
  box-shadow:0 8px 32px rgba(102,126,234,.3);
  animation:float 3.5s ease-in-out infinite;
}
@keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-10px)} }
.idle h3 { font-size:1.7rem; font-weight:800; color:#000000; }
.idle p  { font-size:.84rem; color: var(--txt-d2); max-width:360px; line-height:1.65; font-weight:600; }

/* =========================================================  KPI STRIP */
.kpi-row {
  display:grid; grid-template-columns:repeat(4,1fr);
  gap:16px; margin-bottom:44px;
  animation:up .4s ease both;
}

/* KPI — fondo blanco, borde gradiente favorito */
.kpi {
  padding: 22px 24px;
  border-radius: 16px;
  border: var(--card-border);
  background: var(--card-bg);
  position: relative;
  overflow: hidden;
  transition: transform .2s, box-shadow .2s;
}
.kpi:hover { transform:translateY(-3px); box-shadow:0 12px 36px rgba(102,126,234,.20); }

.kpi-lbl {
  font-family:var(--mono); font-size:.62rem;
  color: var(--txt-d3);
  text-transform:uppercase; letter-spacing:2px;
  margin-bottom:12px; font-weight:700;
}
.kpi-val {
  font-size:1.9rem; font-weight:900; line-height:1;
  color:#000000;
}
.kpi-sub {
  margin-top:8px; font-size:.7rem;
  color: var(--txt-d2);
  font-family:var(--mono);
  white-space:nowrap; overflow:hidden; text-overflow:ellipsis;
  font-weight:600;
}

/* =========================================================  SECCIÓN */
.section-hdr {
  display:flex; align-items:center; gap:16px;
  margin:48px 0 26px;
}
.section-hdr:first-child { margin-top:0; }

.sec-num {
  font-size:3rem; font-weight:900; line-height:1;
  color:#764ba2; min-width:58px; text-align:right;
}
.sec-info h3 {
  font-size:1.35rem; font-weight:800; color:#000000;
}
.sec-info p {
  font-size:.75rem; color: var(--txt-d2);
  font-family:var(--mono); margin-top:3px; letter-spacing:.5px;
  font-weight:600;
}
.sec-line {
  flex:1; height:1px; background: var(--border-w2);
}

/* =========================================================  REPORT BLOCK */
.rblock { margin-bottom:60px; animation:up .5s ease both; }

.r2col {
  display:grid; grid-template-columns:1fr 1fr;
  gap:18px; margin-bottom:18px;
}

/* =========================================================  CARD — fondo blanco, borde gradiente */
.card {
  background: var(--card-bg);
  border: var(--card-border);
  border-radius: 16px;
  overflow: hidden;
  transition: box-shadow .2s;
}
.card:hover { box-shadow: 0 12px 36px rgba(102,126,234,.15); }

.card-hd {
  padding:14px 20px;
  border-bottom: 1px solid rgba(102,126,234,.15);
  display:flex; align-items:center; gap:10px;
  font-family:var(--mono); font-size:.65rem;
  color: var(--txt-d2);
  text-transform:uppercase; letter-spacing:1.5px;
  font-weight:700;
  background: linear-gradient(135deg, rgba(102,126,234,.06) 0%, rgba(118,75,162,.06) 100%);
}
.dot-w {
  width:7px; height:7px; border-radius:50%;
  background: var(--grad);
  background: linear-gradient(135deg, #667eea, #764ba2);
  flex-shrink:0;
}
.card-bd { padding:20px; background:#ffffff; }
.chart-box { position:relative; height:290px; }

/* =========================================================  DATATABLE CARD */
.dt-card {
  background: var(--card-bg);
  border: var(--card-border);
  border-radius: 16px;
  overflow: hidden;
}
.dt-card-hd {
  padding:14px 22px;
  border-bottom: 1px solid rgba(102,126,234,.15);
  display:flex; align-items:center; justify-content:space-between;
  font-family:var(--mono); font-size:.65rem;
  color: var(--txt-d2);
  text-transform:uppercase; letter-spacing:1.5px;
  font-weight:700;
  background: linear-gradient(135deg, rgba(102,126,234,.06) 0%, rgba(118,75,162,.06) 100%);
}
.dt-card-bd { padding:20px 22px 24px; overflow-x:auto; background:#ffffff; }

/* DataTables Override — fondo blanco, texto negro */
.dataTables_wrapper { color: #000000; font-size:.82rem; font-weight:600; }

.dataTables_wrapper .dataTables_filter input,
.dataTables_wrapper .dataTables_length select {
  background: #f8f7fd;
  border: 1.5px solid var(--border-w);
  color: #000000;
  border-radius: 8px;
  padding:6px 10px; outline:none;
  font-family:var(--font); margin-left:6px;
  font-weight:600;
}
.dataTables_wrapper .dataTables_filter input::placeholder { color:var(--txt-d3); }
.dataTables_wrapper .dataTables_filter input:focus,
.dataTables_wrapper .dataTables_length select:focus {
  border-color: var(--c1);
  box-shadow: 0 0 0 3px rgba(102,126,234,.10);
}
.dataTables_wrapper .dataTables_filter label,
.dataTables_wrapper .dataTables_length label {
  color: var(--txt-d2); font-size:.78rem; font-weight:600;
}
.dataTables_wrapper .dataTables_info,
.dataTables_wrapper .dataTables_paginate {
  margin-top:14px; color: var(--txt-d2);
  font-size:.74rem; font-family:var(--mono); font-weight:600;
}
.dataTables_wrapper .dataTables_paginate .paginate_button {
  background: #f8f7fd !important;
  border: 1.5px solid var(--border-w) !important;
  color: #000000 !important;
  border-radius: 7px !important;
  padding: 4px 12px !important;
  margin: 0 2px !important;
  cursor: pointer;
  font-size:.74rem; transition:all .15s;
}
.dataTables_wrapper .dataTables_paginate .paginate_button.current {
  background: var(--grad) !important;
  color: #ffffff !important;
  border-color: transparent !important;
  font-weight:900;
}
.dataTables_wrapper .dataTables_paginate .paginate_button:hover:not(.current) {
  background: rgba(102,126,234,.10) !important;
  border-color: var(--c1) !important;
  color: #000 !important;
}

table.dataTable { border-collapse:collapse !important; width:100% !important; }
table.dataTable thead th {
  background: linear-gradient(135deg, rgba(102,126,234,.08) 0%, rgba(118,75,162,.08) 100%) !important;
  color: #000000 !important;
  border-bottom: 2px solid rgba(102,126,234,.20) !important;
  padding: 11px 13px !important;
  font-size:.68rem; font-family:var(--mono);
  text-transform:uppercase; letter-spacing:1.2px; font-weight:700;
  white-space:nowrap;
}
table.dataTable tbody td {
  border-bottom: 1px solid rgba(102,126,234,.08) !important;
  padding: 10px 13px !important;
  font-size:.82rem; color: #000000;
  background: transparent !important;
  font-weight:600;
}
table.dataTable tbody tr:hover td {
  background: rgba(102,126,234,.04) !important;
}
table.dataTable.no-footer {
  border-bottom: 1px solid rgba(102,126,234,.12) !important;
}

/* Export buttons */
.dt-buttons { display:flex; gap:8px; margin-bottom:16px; flex-wrap:wrap; }
.dt-button {
  background: #f8f7fd !important;
  color: #000000 !important;
  border: 1.5px solid var(--border-w) !important;
  border-radius: 7px !important;
  padding: 7px 16px !important;
  font-size:.72rem !important; font-family:var(--mono) !important;
  cursor:pointer !important; transition:all .15s !important;
  letter-spacing:.5px; font-weight:700 !important;
}
.dt-button:hover {
  background: rgba(102,126,234,.10) !important;
  border-color: var(--c1) !important;
  color: #000000 !important;
}

/* =========================================================  QUICK STATS */
.qs-grid {
  display:grid; grid-template-columns:1fr 1fr;
  gap:12px; height:100%;
}
.qs {
  background: #f8f7fd;
  border: 1.5px solid rgba(102,126,234,.18);
  border-radius: 12px; padding:16px;
  display:flex; flex-direction:column; justify-content:center;
  transition: background .2s, border-color .2s;
}
.qs:hover {
  background: rgba(102,126,234,.06);
  border-color: rgba(102,126,234,.35);
}
.qs.full { grid-column:span 2; }
.qs-lbl {
  font-family:var(--mono); font-size:.6rem;
  color: var(--txt-d3); text-transform:uppercase;
  letter-spacing:1.8px; margin-bottom:7px; font-weight:700;
}
.qs-val { font-size:1.3rem; font-weight:900; color:#000000; line-height:1.1; }
.qs-val.hi  { color: #3a2a8a; }
.qs-val.lo  { color: #764ba2; }
.qs-val.avg { color: #667eea; }
.qs-sub {
  margin-top:5px; font-size:.68rem; font-family:var(--mono);
  color: var(--txt-d2); white-space:nowrap;
  overflow:hidden; text-overflow:ellipsis; font-weight:600;
}

/* =========================================================  LOADING */
.loading {
  display:flex; flex-direction:column; align-items:center;
  justify-content:center; min-height:60vh; gap:22px;
}
.spin {
  width:50px; height:50px; border-radius:50%;
  border:2px solid rgba(102,126,234,.15);
  border-top-color: var(--c1);
  border-right-color: var(--c2);
  animation:spin .75s linear infinite;
}
.load-lbl {
  font-family:var(--mono); font-size:.74rem;
  color: var(--txt-d2); letter-spacing:2.5px;
  text-transform:uppercase; animation:pulse 1s ease infinite alternate;
  font-weight:700;
}
@keyframes spin { to{transform:rotate(360deg)} }
@keyframes pulse { from{opacity:.3} to{opacity:1} }

/* =========================================================  ERROR */
.err-box {
  background: rgba(255,100,80,.06);
  border: 1px solid rgba(255,100,80,.20);
  border-radius: var(--r2); padding:28px;
  color: #000000; font-family:var(--mono);
  font-size:.8rem; text-align:center; letter-spacing:.5px;
  font-weight:700;
}

/* =========================================================  AMOUNT CHIP */
.chip {
  font-family: var(--mono);
  font-size: .78rem;
  background: linear-gradient(135deg, rgba(102,126,234,.12) 0%, rgba(118,75,162,.12) 100%);
  color: #000000;
  border: 1px solid rgba(102,126,234,.25);
  padding: 2px 8px;
  border-radius: 5px;
  font-weight: 700;
}

/* =========================================================  ANIMATIONS */
@keyframes up {
  from{opacity:0;transform:translateY(18px)}
  to{opacity:1;transform:translateY(0)}
}

/* =========================================================  RESPONSIVE */
@media(max-width:1100px){
  .r2col{grid-template-columns:1fr}
  .kpi-row{grid-template-columns:repeat(2,1fr)}
}
@media(max-width:768px){
  .fields{grid-template-columns:1fr 1fr}
  .panel,.main{padding:22px}
  .site-header{padding:0 22px}
  .kpi-row{grid-template-columns:1fr 1fr}
  .qs-grid{grid-template-columns:1fr}
  .qs.full{grid-column:span 1}
}
@media(max-width:480px){
  .fields{grid-template-columns:1fr}
  .kpi-row{grid-template-columns:1fr}
}

/* Scrollbar */
::-webkit-scrollbar{width:5px;height:5px}
::-webkit-scrollbar-track{background:#f0f0f8}
::-webkit-scrollbar-thumb{background:rgba(102,126,234,.35);border-radius:3px}
::-webkit-scrollbar-thumb:hover{background:rgba(102,126,234,.6)}
</style>
</head>
<body>

<!-- ══════════  HEADER ══════════ -->
<header class="site-header">
  <div class="logo">
    <div class="logo-box">📊</div>
    <div class="logo-name">Ventas Pro.<span> V1</span></div>
  </div>
  <div class="hdr-right">
    <div class="hdr-pill">Sistema de Reportes</div>
    <div class="hdr-dot" title="Sistema activo"></div>
  </div>
</header>

<!-- ══════════  PANEL CONSULTA ══════════ -->
<div class="panel">
  <div class="panel-label">Configurar consulta</div>
  <div class="fields">
    <div class="f">
      <label>Fecha Inicio</label>
      <input type="date" id="startDate">
    </div>
    <div class="f">
      <label>Fecha Fin</label>
      <input type="date" id="endDate">
    </div>
    <div class="f">
      <label>Servidor / Sede</label>
      <input list="servers" id="serverSelect" placeholder="Escribir o seleccionar sede...">
      <datalist id="servers">
        <option value="MARIATEGUI">MARIATEGUI - 172.16.26.50</option>
        <option value="ELIO_1">ELIO_1 - 172.16.10.122</option>
        <option value="COLONIAL">COLONIAL - 172.16.40.51</option>
        <option value="VENTANILLA">VENTANILLA - 172.16.42.51</option>
        <option value="SURCO_2">SURCO_2 - 172.16.33.52</option>
        <option value="HATUN">HATUN - 172.16.21.54</option>
        <option value="CIENEGUILLA_1">CIENEGUILLA_1 - 172.16.65.50</option>
        <option value="CIENEGUILLA_2">CIENEGUILLA_2 - 172.16.66.50</option>
        <option value="LINCE">LINCE - 172.16.68.50</option>
        <option value="MAGDALENA">MAGDALENA - 172.16.29.51</option>
        <option value="TABLADA_2">TABLADA_2 - 172.16.38.52</option>
        <option value="ELIO_2">ELIO_2 - 172.16.22.50</option>
        <option value="MANCO_CAPAC">MANCO_CAPAC - 172.16.24.51</option>
        <option value="SOSA PELAEZ">SOSA PELAEZ - 172.16.20.54</option>
        <option value="CHORRILLOS_2">CHORRILLOS_2 - 172.16.31.40</option>
        <option value="VILLA_1">VILLA_1 - 172.16.34.53</option>
        <option value="RIMAC_1">RIMAC_1 - 172.16.23.52</option>
        <option value="SAN JOSE">SAN JOSE - 172.16.45.49</option>
        <option value="SAN FELIPE">SAN FELIPE - 172.16.25.51</option>
        <option value="ICA_1">ICA_1 - 172.16.50.71</option>
        <option value="CAÑETE">CAÑETE - 172.16.52.71</option>
        <option value="ICA_2">ICA_2 - 172.16.51.71</option>
        <option value="VILLA_2">VILLA_2 - 172.16.43.60</option>
        <option value="SUCRE">SUCRE - 172.16.28.51</option>
        <option value="SALAMANCA">SALAMANCA - 172.16.46.52</option>
        <option value="SAN ISIDRO">SAN ISIDRO - 172.16.30.60</option>
        <option value="SURCO_001">SURCO_001 - 172.16.63.50</option>
        <option value="RIMAC_2">RIMAC_2 - 172.16.53.50</option>
        <option value="ATE">ATE - 172.16.36.50</option>
        <option value="BOLIVAR">BOLIVAR - 172.16.27.52</option>
        <option value="TOMAS_VALLE">TOMAS_VALLE - 172.16.41.55</option>
        <option value="PALMERAS">PALMERAS - 172.16.44.50</option>
        <option value="LURIN">LURIN - 172.16.54.70</option>
        <option value="SANTA ANITA">SANTA ANITA - 172.16.55.50</option>
        <option value="PACHACAMAC">PACHACAMAC - 172.16.64.50</option>
        <option value="CHORRILLOS 1">CHORRILLOS 1 - 172.16.69.50</option>
        <option value="SURQUILLO">SURQUILLO - 172.16.60.50</option>
        <option value="CHINCHA">CHINCHA - 172.16.61.50</option>
        <option value="CHINCHA ALTA">CHINCHA ALTA - 172.16.67.50</option>
      </datalist>
    </div>
    <button class="btn-query" id="queryBtn" onclick="loadAll()">
      <span>Consultar Todo</span>
    </button>
  </div>
</div>

<!-- ══════════  MAIN ══════════ -->
<main class="main" id="mainContent">
  <div class="idle" id="idleState">
    <div class="idle-orb">📊</div>
    <h3>Seleccione sede y fechas</h3>
    <p>Configure los parámetros arriba y presione "Consultar Todo" para cargar los 6 reportes simultáneamente.</p>
  </div>
</main>

<script>
// ══════════════════════════════════════════
//  MAPA SEDE → IP
// ══════════════════════════════════════════
const IP = {
  "MARIATEGUI":"172.16.26.50","ELIO_1":"172.16.10.122","COLONIAL":"172.16.40.51",
  "VENTANILLA":"172.16.42.51","SURCO_2":"172.16.33.52","HATUN":"172.16.21.54",
  "CIENEGUILLA_1":"172.16.65.50","CIENEGUILLA_2":"172.16.66.50","LINCE":"172.16.68.50",
  "MAGDALENA":"172.16.29.51","TABLADA_2":"172.16.38.52","ELIO_2":"172.16.22.50",
  "MANCO_CAPAC":"172.16.24.51","SOSA PELAEZ":"172.16.20.54","CHORRILLOS_2":"172.16.31.40",
  "VILLA_1":"172.16.34.53","RIMAC_1":"172.16.23.52","SAN JOSE":"172.16.45.49",
  "SAN FELIPE":"172.16.25.51","ICA_1":"172.16.50.71","CAÑETE":"172.16.52.71",
  "ICA_2":"172.16.51.71","VILLA_2":"172.16.43.60","SUCRE":"172.16.28.51",
  "SALAMANCA":"172.16.46.52","SAN ISIDRO":"172.16.30.60","SURCO_001":"172.16.63.50",
  "RIMAC_2":"172.16.53.50","ATE":"172.16.36.50","BOLIVAR":"172.16.27.52",
  "TOMAS_VALLE":"172.16.41.55","PALMERAS":"172.16.44.50","LURIN":"172.16.54.70",
  "SANTA ANITA":"172.16.55.50","PACHACAMAC":"172.16.64.50","CHORRILLOS 1":"172.16.69.50","SURQUILLO":"172.16.60.50",
  "CHINCHA":"172.16.61.50","CHINCHA ALTA":"172.16.67.50"
};

// ══════════════════════════════════════════
//  META 6 REPORTES
// ══════════════════════════════════════════
const META = [
  { id:1, title:"Ventas por Método de Pago",      desc:"Distribución diaria por tipo de pago",          icon:"💳",
    chart:"bar",          lk:"Fecha",          vk:"Total"        },
  { id:2, title:"Rendimiento por Vendedor/Cajero", desc:"Comparativa de rendimiento individual",         icon:"👤",
    chart:"horizontalBar",lk:"NOMBRES",        vk:"TOTAL-VENDIDO" },
  { id:3, title:"Consolidado por Canales",         desc:"Mesa · Delivery · Llevar · PedidosYa · Rappi", icon:"🛵",
    chart:"doughnut",     lk:"Canal",          vk:"Venta-TOTAL"   },
  { id:4, title:"TOP 15 Más Vendidos",             desc:"Productos con mayor volumen (cantidad)",        icon:"🏆",
    chart:"bar",          lk:"DESCRIPCION",    vk:"CANTIDAD-VENDIDA" },
  { id:5, title:"TOP 10 Menos Vendidos",           desc:"Productos con menor rotación (≥1 venta)",      icon:"📉",
    chart:"bar",          lk:"DESCRIPCION",    vk:"CANTIDAD-VENDIDA", orderAsc:true },
  { id:6, title:"Ventas por Canal y Comprobante",  desc:"Detalle diario canal × tipo servicio",         icon:"📝",
    chart:"bar",          lk:"Canal-Venta",    vk:"MONTO-TOTAL"  },
];

// Paleta para gráficos — colores con buen contraste sobre fondo blanco
const PAL = [
  'rgba(102,126,234,.80)',
  'rgba(118,75,162,.80)',
  'rgba(144,107,210,.80)',
  'rgba(79,195,247,.80)',
  'rgba(255,167,38,.80)',
  'rgba(38,198,218,.80)',
  'rgba(236,64,122,.80)',
  'rgba(102,187,106,.80)',
  'rgba(255,112,67,.80)',
  'rgba(171,71,188,.80)',
];

const cReg = {}, dReg = {};

const $M = v => new Intl.NumberFormat('es-PE',{style:'currency',currency:'PEN'}).format(+v||0);
const $N = v => new Intl.NumberFormat('es-PE').format(+v||0);
const isMon = k => /total|monto|venta|precio|promedio/i.test(k);

// ══════════════════════════════════════════  FECHAS INIT
function initDates(){
  const t=new Date();
  const f=new Date(t.getFullYear(),t.getMonth(),1);
  const l=new Date(t.getFullYear(),t.getMonth()+1,0);
  document.getElementById('startDate').value=f.toISOString().split('T')[0];
  document.getElementById('endDate').value  =l.toISOString().split('T')[0];
}

// ══════════════════════════════════════════  FETCH
async function fetchR(ip,start,end,sede,type){
  const url=`EstadisticosGustavo.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&Poolsip=${encodeURIComponent(ip)}&reportType=${type}&sede=${encodeURIComponent(sede)}`;
  const r=await fetch(url);
  if(!r.ok) throw new Error(`HTTP ${r.status}`);
  const j=await r.json();
  if(j.error) throw new Error(j.error);
  return j.data||j;
}

// ══════════════════════════════════════════  LOAD ALL
async function loadAll(){
  const name=document.getElementById('serverSelect').value.trim();
  const start=document.getElementById('startDate').value;
  const end  =document.getElementById('endDate').value;

  if(!name||!IP[name]) return alert('Seleccione un servidor válido de la lista.');
  if(!start||!end)     return alert('Seleccione las fechas.');

  const ip=IP[name];
  const btn=document.getElementById('queryBtn');
  btn.disabled=true; btn.querySelector('span').textContent='Consultando...';

  Object.values(dReg).forEach(d=>{try{d.destroy()}catch(e){}});
  Object.values(cReg).forEach(c=>{try{c.destroy()}catch(e){}});
  Object.keys(dReg).forEach(k=>delete dReg[k]);
  Object.keys(cReg).forEach(k=>delete cReg[k]);

  document.getElementById('mainContent').innerHTML=`
    <div class="loading">
      <div class="spin"></div>
      <div class="load-lbl">Cargando 6 reportes...</div>
    </div>`;

  const results=await Promise.allSettled(META.map(m=>fetchR(ip,start,end,name,m.id)));

  // KPIs desde reporte 1
  let gTotal=0, gTx=0;
  const r1=results[0];
  if(r1.status==='fulfilled'&&r1.value){
    r1.value.forEach(row=>{
      gTotal+=parseFloat(row.Total||0);
      gTx   +=parseInt(row.Conteo||0);
    });
  }

  let html=`
  <div class="kpi-row">
    <div class="kpi">
      <div class="kpi-lbl">Venta Total</div>
      <div class="kpi-val">${$M(gTotal)}</div>
      <div class="kpi-sub">${name} · ${start} → ${end}</div>
    </div>
    <div class="kpi">
      <div class="kpi-lbl">Transacciones</div>
      <div class="kpi-val">${$N(gTx)}</div>
      <div class="kpi-sub">Ventas no canceladas</div>
    </div>
    <div class="kpi">
      <div class="kpi-lbl">Ticket Promedio</div>
      <div class="kpi-val">${gTx>0?$M(gTotal/gTx):'—'}</div>
      <div class="kpi-sub">Por transacción</div>
    </div>
    <div class="kpi">
      <div class="kpi-lbl">Reportes OK</div>
      <div class="kpi-val">${results.filter(r=>r.status==='fulfilled').length}<small style="font-size:1.1rem;opacity:.4">/6</small></div>
      <div class="kpi-sub">Cargados exitosamente</div>
    </div>
  </div>`;

  results.forEach((res,i)=>{ html+=buildBlock(META[i],res); });
  document.getElementById('mainContent').innerHTML=html;

  results.forEach((res,i)=>{
    if(res.status==='fulfilled'&&res.value?.length>0){
      doChart(META[i],res.value);
      doDT(META[i],res.value);
    }
  });

  btn.disabled=false; btn.querySelector('span').textContent='Consultar Todo';
}

// ══════════════════════════════════════════  BUILD BLOCK HTML
function buildBlock(m,res){
  const ok  =res.status==='fulfilled'&&res.value?.length>0;
  const data=ok?res.value:[];
  const cols=ok?Object.keys(data[0]):[];
  const err =res.status==='rejected'?res.reason?.message:'Sin datos para el rango seleccionado';

  return `
  <div class="rblock" id="blk-${m.id}">
    <div class="section-hdr">
      <div class="sec-num">${String(m.id).padStart(2,'0')}</div>
      <div class="sec-info">
        <h3>${m.icon} ${m.title}</h3>
        <p>${m.desc}</p>
      </div>
      <div class="sec-line"></div>
    </div>

    ${ok?`
    <div class="r2col">
      <div class="card">
        <div class="card-hd"><div class="dot-w"></div>Visualización</div>
        <div class="card-bd"><div class="chart-box"><canvas id="ch-${m.id}"></canvas></div></div>
      </div>
      <div class="card">
        <div class="card-hd"><div class="dot-w"></div>Resumen Rápido</div>
        <div class="card-bd">${buildQS(m,data)}</div>
      </div>
    </div>

    <div class="dt-card">
      <div class="dt-card-hd">
        <span>Datos Detallados</span>
        <span>${data.length} registros</span>
      </div>
      <div class="dt-card-bd">
        <table id="dt-${m.id}" class="display" style="width:100%">
          <thead><tr>${cols.map(c=>`<th>${c}</th>`).join('')}</tr></thead>
          <tbody>
            ${data.map(r=>`<tr>${cols.map(c=>`<td>${r[c]??'—'}</td>`).join('')}</tr>`).join('')}
          </tbody>
        </table>
      </div>
    </div>

    `:`<div class="err-box">⚠ ${err}</div>`}
  </div>`;
}

// ══════════════════════════════════════════  QUICK STATS
function buildQS(m,data){
  const vk=m.vk, lk=m.lk;
  const vals=data.map(r=>parseFloat(r[vk])||0).filter(v=>v>0);
  if(!vals.length) return '<p style="color:var(--txt-d3);font-size:.82rem">Sin datos numéricos</p>';
  const total=vals.reduce((a,b)=>a+b,0);
  const avg  =total/vals.length;
  const max  =Math.max(...vals);
  const min  =Math.min(...vals);
  const mxR  =data.find(r=>parseFloat(r[vk])===max);
  const mnR  =data.find(r=>parseFloat(r[vk])===min);
  const fmt  =v=>isMon(vk)?$M(v):$N(v);
  return `
  <div class="qs-grid">
    <div class="qs">
      <div class="qs-lbl">Total</div>
      <div class="qs-val">${fmt(total)}</div>
    </div>
    <div class="qs">
      <div class="qs-lbl">Promedio</div>
      <div class="qs-val avg">${fmt(avg)}</div>
    </div>
    <div class="qs full">
      <div class="qs-lbl">Mayor valor</div>
      <div class="qs-val hi">${fmt(max)}</div>
      <div class="qs-sub">${mxR?String(mxR[lk]).substring(0,42):''}</div>
    </div>
    <div class="qs full">
      <div class="qs-lbl">Menor valor</div>
      <div class="qs-val lo">${fmt(min)}</div>
      <div class="qs-sub">${mnR?String(mnR[lk]).substring(0,42):''}</div>
    </div>
    <div class="qs full" style="padding:10px 14px">
      <div style="font-family:var(--mono);font-size:.78rem;color:var(--txt-d3)">${data.length} registros · ${vk}</div>
    </div>
  </div>`;
}

// ══════════════════════════════════════════  CHART
function doChart(m,data){
  const cv=document.getElementById('ch-'+m.id);
  if(!cv) return;
  const {lk,vk,chart}=m;
  const isH=chart==='horizontalBar', isD=chart==='doughnut';
  const max=isD?8:(isH?15:20);
  const slc=data.slice(0,max);
  const labels=slc.map(r=>String(r[lk]).substring(0,24));
  const values=slc.map(r=>parseFloat(r[vk])||0);
  const mon=isMon(vk);
  const fmt=v=>mon?$M(v):$N(v);
  const type=isH?'bar':chart;

  if(cReg[m.id]){try{cReg[m.id].destroy()}catch(e){}}

  // Colores según tipo de gráfico
  const bgColors = isD
    ? values.map((_,i)=>PAL[i%PAL.length])
    : (isH
        ? values.map((_,i)=>PAL[i%PAL.length])
        : 'rgba(102,126,234,.75)'
      );
  const borderColors = isD
    ? values.map((_,i)=>PAL[i%PAL.length].replace('.80','.95'))
    : 'rgba(102,126,234,.95)';

  cReg[m.id]=new Chart(cv.getContext('2d'),{
    type,
    data:{
      labels,
      datasets:[{
        label:m.title,
        data:values,
        backgroundColor: bgColors,
        borderColor: borderColors,
        borderWidth: isD ? 2 : 1.5,
        borderRadius: (!isD && !isH) ? 7 : 0,
        hoverBackgroundColor: isD
          ? values.map((_,i)=>PAL[i%PAL.length])
          : 'rgba(118,75,162,.85)',
      }]
    },
    options:{
      responsive:true, maintainAspectRatio:false,
      indexAxis:isH?'y':'x',
      plugins:{
        legend:{
          display:isD,
          labels:{
            color:'#333333',
            font:{size:11,family:"'Nunito'"},
            padding:14, boxWidth:12, borderRadius:4
          }
        },
        tooltip:{
          backgroundColor:'rgba(255,255,255,.97)',
          borderColor:'rgba(102,126,234,.25)',
          borderWidth:1,
          titleColor:'#000000',
          bodyColor:'#333333',
          padding:12, cornerRadius:9,
          callbacks:{ 
  label:ctx=>{ 
    const v = isH ? ctx.parsed.x : (isD ? ctx.parsed : ctx.parsed.y);
    const label = ctx.label || '';
    // Para reporte 6, mostrar canal + monto
    if(m.id === 6) {
      return ` ${label}: ${fmt(v)}`;
    }
    return ' '+fmt(v); 
  } 
}
         
        }
      },
      scales:isD?{}:{
        x:{
          grid:{color:'rgba(0,0,0,.06)'},
          ticks:{
            color:'#555555',
            font:{size:9,family:"'Fira Code'"},
            callback:isH?(v=>fmt(v)):undefined,
            maxRotation:isH?0:42, minRotation:isH?0:42,
          }
        },
        y:{
          grid:{color:'rgba(0,0,0,.06)'},
          ticks:{
            color:'#555555',
            font:{size:9,family:"'Fira Code'"},
            callback:!isH?(v=>fmt(v)):undefined,
          }
        }
      }
    }
  });
}

// ══════════════════════════════════════════  DATATABLE
// ══════════════════════════════════════════  DATATABLE (CORREGIDO)
function doDT(m,data){
  const sel='#dt-'+m.id;
  if(!$(sel).length) return;
  const cols=Object.keys(data[0]);
  if(dReg[m.id]){try{dReg[m.id].destroy()}catch(e){}}
  
  // 🔹 Ordenamiento específico por reporte
    const getOrder = () => {
    switch(m.id){
      case 1: return [[cols.indexOf('Fecha') ?? 0, 'desc']];
      case 2: return [[cols.indexOf('TOTAL-VENDIDO') ?? 1, 'desc']];
      case 3: return [[cols.indexOf('CONTEO-C.P') ?? 1, 'desc']];
      case 4: return [[cols.indexOf('CANTIDAD-VENDIDA') ?? 2, 'desc']];
      case 5: return [[cols.indexOf('CANTIDAD-VENDIDA') ?? 2, 'asc']];
      case 6: return [[cols.indexOf('Fecha-Venta') ?? 0, 'desc'], [cols.indexOf('Canal-Venta') ?? 6, 'asc']];
      default: return [[1,'desc']];
    }
  };

  dReg[m.id]=$(sel).DataTable({
    dom:'Bfrtip',
    buttons:[
      {extend:'excel',text:'↓ Excel',className:'dt-button',title:`${m.title}_${new Date().toISOString().split('T')[0]}`},
      {extend:'pdf',  text:'↓ PDF',  className:'dt-button',title:m.title,orientation:'landscape',pageSize:'A4'},
      {extend:'print',text:'⎙ Imprimir',className:'dt-button'},
    ],
    pageLength:10, 
    lengthMenu:[5,10,25,50],
    order: getOrder(),
    language:{
      search:'Buscar:',
      lengthMenu:'Mostrar _MENU_ filas',
      info:'Mostrando _START_–_END_ de _TOTAL_',
      paginate:{previous:'‹',next:'›'},
      emptyTable:'Sin datos'
    },
    columnDefs: cols.map((k,i)=>{
      const isDateCol = /fecha|date/i.test(k);
      const isMonCol = isMon(k);
      return {
        targets:i,
        type: isDateCol ? 'date' : (isMonCol ? 'num' : 'string'),
        render:(d,type,row)=>{
          if(type!=='display') return d;
          if(m.id === 6 && isDateCol && d){
            const date = new Date(d);
            return !isNaN(date) ? date.toLocaleDateString('es-PE') : (d ?? '—');
          }
          const n=parseFloat(d);
          if(!isNaN(n) && isMonCol && n>0)
            return `<span class="chip">${$M(n)}</span>`;
          return d ?? '—';
        }
      };
    })
  });
}


document.addEventListener('DOMContentLoaded', initDates);
</script>
</body>
</html>