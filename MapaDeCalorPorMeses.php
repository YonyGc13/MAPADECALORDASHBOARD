

<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Mapa de Calor de Ventas</title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }

            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                padding: 20px;
            }

            .container {
                max-width: 98%;
                margin: 0 auto;
                background: rgba(255, 255, 255, 0.95);
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                padding: 30px;
                backdrop-filter: blur(10px);
            }

            .header {
                text-align: center;
                margin-bottom: 30px;
                padding-bottom: 20px;
                border-bottom: 3px solid #667eea;
            }

            h1 {
                color: #2d3748;
                font-size: 2.5em;
                margin-bottom: 10px;
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
            }

            .subtitle {
                color: #718096;
                font-size: 1.1em;
            }

            .controls {
                display: flex;
                gap: 20px;
                margin-bottom: 30px;
                flex-wrap: wrap;
                justify-content: center;
                align-items: center;
            }

            .control-group {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }

            label {
                color: #4a5568;
                font-weight: 600;
                font-size: 0.9em;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            input[type="date"] {
                padding: 12px 16px;
                border: 2px solid #e2e8f0;
                border-radius: 10px;
                font-size: 1em;
                transition: all 0.3s ease;
                background: white;
            }

            input[type="date"]:focus {
                outline: none;
                border-color: #667eea;
                box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            }

            button {
                padding: 12px 30px;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                border: none;
                border-radius: 10px;
                font-size: 1em;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.3s ease;
                box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
                margin-top: 24px;
            }

            button:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
            }

            button:active {
                transform: translateY(0);
            }

            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 20px;
                margin-bottom: 30px;
            }

            .stat-card {
                background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
                padding: 20px;
                border-radius: 15px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
                color: white;
                text-align: center;
            }

            .stat-card.primary {
                background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            }

            .stat-card.success {
                background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            }

            .stat-card.warning {
                background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            }

            .stat-label {
                font-size: 0.9em;
                opacity: 0.9;
                margin-bottom: 8px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }

            .stat-value {
                font-size: 2em;
                font-weight: bold;
            }

            .chart-container {
                position: relative;
                background: white;
                padding: 20px;
                border-radius: 15px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
                margin-bottom: 30px;
            }

            .heatmap-container {
                overflow-x: auto;
                background: white;
                padding: 20px;
                border-radius: 15px;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            }

            .heatmap-table {
                width: 100%;
                border-collapse: collapse;
                font-size: 0.85em;
                min-width: 1200px;
            }

            .heatmap-table th,
            .heatmap-table td {
                padding: 12px 8px;
                text-align: center;
                border: 1px solid #e2e8f0;
            }

            .heatmap-table th {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                font-weight: 600;
                position: sticky;
                top: 0;
                z-index: 10;
            }

            .heatmap-table th.date-column {
                min-width: 100px;
            }

            .heatmap-cell {
                transition: all 0.3s ease;
                cursor: pointer;
                font-weight: 600;
            }

            .heatmap-cell:hover {
                transform: scale(1.1);
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
                z-index: 5;
            }

            .loading {
                text-align: center;
                padding: 60px;
                color: #667eea;
                font-size: 1.2em;
            }

            .loading::after {
                content: '...';
                animation: dots 1.5s steps(4, end) infinite;
            }

            @keyframes dots {
                0%, 20% {
                    content: '.';
                }
                40% {
                    content: '..';
                }
                60%, 100% {
                    content: '...';
                }
            }

            .error {
                background: #fed7d7;
                color: #c53030;
                padding: 20px;
                border-radius: 10px;
                text-align: center;
                margin: 20px 0;
            }

            .legend {
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 20px;
                margin-top: 20px;
                flex-wrap: wrap;
            }

            .legend-item {
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .legend-color {
                width: 30px;
                height: 20px;
                border-radius: 4px;
            }

            @media (max-width: 768px) {
                h1 {
                    font-size: 1.8em;
                }

                .controls {
                    flex-direction: column;
                }

                .stat-value {
                    font-size: 1.5em;
                }
            }

            /* Contenedor del grupo de control */
            .control-group {
                margin: 2rem 0;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }

            /* Etiqueta */
            .control-group label {
                display: block;
                font-size: 0.95rem;
                font-weight: 600;
                color: #2c3e50;
                margin-bottom: 0.75rem;
                letter-spacing: 0.3px;
                transition: color 0.3s ease;
            }

            /* Input de selección */
            .control-group input[type="text"],
            .control-group input[list] {
                width: 100%;
                max-width: 400px;
                padding: 0.875rem 1.125rem;
                font-size: 1rem;
                color: #2c3e50;
                background: linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%);
                border: 2px solid #e1e8ed;
                border-radius: 10px;
                outline: none;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.04);
            }

            /* Hover en el input */
            .control-group input[type="text"]:hover,
            .control-group input[list]:hover {
                border-color: #3498db;
                box-shadow: 0 4px 8px rgba(52, 152, 219, 0.1);
            }

            /* Focus en el input */
            .control-group input[type="text"]:focus,
            .control-group input[list]:focus {
                border-color: #2980b9;
                background: #ffffff;
                box-shadow: 0 0 0 4px rgba(52, 152, 219, 0.1),
                    0 4px 12px rgba(52, 152, 219, 0.15);
                transform: translateY(-1px);
            }

            /* Label cuando el input está en focus */
            .control-group input:focus + label,
            .control-group:focus-within label {
                color: #2980b9;
            }

            /* Placeholder */
            .control-group input::placeholder {
                color: #95a5a6;
                font-style: italic;
                opacity: 0.7;
            }

            /* Estilo para navegadores webkit (Chrome, Safari) */
            .control-group input::-webkit-calendar-picker-indicator {
                cursor: pointer;
                filter: opacity(0.6);
                transition: filter 0.3s ease;
            }

            .control-group input::-webkit-calendar-picker-indicator:hover {
                filter: opacity(1);
            }

            /* Responsive */
            @media (max-width: 768px) {
                .control-group {
                    margin: 1.5rem 0;
                }

                .control-group input[type="text"],
                .control-group input[list] {
                    max-width: 100%;
                    font-size: 16px; /* Previene zoom en iOS */
                }
            }

            /* Animación sutil al cargar */
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            .control-group {
                animation: fadeInUp 0.5s ease-out;
            }

            /* Estados adicionales */
            .control-group input:disabled {
                background: #ecf0f1;
                cursor: not-allowed;
                opacity: 0.6;
            }

            .control-group input:invalid {
                border-color: #e74c3c;
            }

            .control-group input:valid {
                border-color: #27ae60;
            }


/* Indicador visual cuando el rango está en el límite */
input[type="date"]:invalid {
    border-color: #e74c3c !important;
    box-shadow: 0 0 0 3px rgba(231, 76, 60, 0.2) !important;
}

/* Tooltip informativo */
.control-group input[type="date"]::after {
    content: "Máx. 1 año";
    font-size: 0.75em;
    color: #718096;
    display: block;
    margin-top: 4px;
}

        </style>
    </head>
    <body>
        <div class="container">
            <div class="header">
                <h1>📊 Mapa de Calor de Ventas</h1>
                <p class="subtitle">Análisis por Hora y Fecha</p>
            </div>



            <div class="controls">
                <div class="control-group">
                    <label for="startDate">Fecha Inicio:</label>
                    <input type="date" id="startDate" >
                </div>
                <div class="control-group">
                    <label for="endDate">Fecha Fin:</label>
                    <input type="date" id="endDate" >
                </div>

                <div class="control-group">
                    <label for="serverSelect">Seleccionar Servidor:</label>
                    <input list="servers" id="serverSelect" placeholder="Escriba o seleccione un servidor..." style="width: 300px;">
                    <datalist id="servers">
                        <option value="MARIATEGUI" data-ip="172.16.26.50">MARIATEGUI - 172.16.26.50</option>
                        <option value="ELIO_1" data-ip="172.16.10.122">ELIO_1 - 172.16.10.122</option>
                        <option value="COLONIAL" data-ip="172.16.40.51">COLONIAL - 172.16.40.51</option>
                        <option value="VENTANILLA" data-ip="172.16.42.51">VENTANILLA - 172.16.42.51</option>
                        <option value="SURCO_2" data-ip="172.16.33.52">SURCO_2 - 172.16.33.52</option>
                        <option value="HATUN" data-ip="172.16.21.54">HATUN - 172.16.21.54</option>
                        <option value="CIENEGUILLA_1" data-ip="172.16.65.50">CIENEGUILLA_1 - 172.16.65.50</option>
                        <option value="CIENEGUILLA_2" data-ip="172.16.66.50">CIENEGUILLA_2 - 172.16.66.50</option>
                        <option value="LINCE" data-ip="172.16.68.50">LINCE - 172.16.68.50</option>
                        <option value="MAGDALENA" data-ip="172.16.29.51">MAGDALENA - 172.16.29.51</option>
                        <option value="TABLADA_2" data-ip="172.16.38.52">TABLADA_2 - 172.16.38.52</option>
                        <option value="ELIO_2" data-ip="172.16.22.50">ELIO_2 - 172.16.22.50</option>
                        <option value="MANCO_CAPAC" data-ip="172.16.24.51">MANCO_CAPAC - 172.16.24.51</option>
                        <option value="SOSA PELAEZ" data-ip="172.16.20.54">SOSA PELAEZ - 172.16.20.54</option>
                        <option value="CHORRILLOS_2" data-ip="172.16.31.40">CHORRILLOS_2 - 172.16.31.40</option>
                        <option value="VILLA_1" data-ip="172.16.34.53">VILLA_1 - 172.16.34.53</option>
                        <option value="RIMAC_1" data-ip="172.16.23.52">RIMAC_1 - 172.16.23.52</option>
                        <option value="SAN JOSE" data-ip="172.16.45.49">SAN JOSE - 172.16.45.49</option>
                        <option value="SAN FELIPE" data-ip="172.16.25.51">SAN FELIPE - 172.16.25.51</option>
                        <option value="ICA_1" data-ip="172.16.50.71">ICA_1 - 172.16.50.71</option>
                        <option value="CAÑETE" data-ip="172.16.52.71">CAÑETE - 172.16.52.71</option>
                        <option value="ICA_2" data-ip="172.16.51.71">ICA_2 - 172.16.51.71</option>
                        <option value="VILLA_2" data-ip="172.16.43.60">VILLA_2 - 172.16.43.60</option>
                        <option value="SUCRE" data-ip="172.16.28.51">SUCRE - 172.16.28.51</option>
                        <option value="SALAMANCA" data-ip="172.16.46.52">SALAMANCA - 172.16.46.52</option>
                        <option value="SAN ISIDRO" data-ip="172.16.30.60">SAN ISIDRO - 172.16.30.60</option>
                        <option value="SURCO_001" data-ip="172.16.63.50">SURCO_001 - 172.16.63.50</option>
                        <option value="RIMAC_2" data-ip="172.16.53.50">RIMAC_2 - 172.16.53.50</option>
                        <option value="ATE" data-ip="172.16.36.50">ATE - 172.16.36.50</option>
                        <option value="BOLIVAR" data-ip="172.16.27.52">BOLIVAR - 172.16.27.52</option>
                        <option value="TOMAS_VALLE" data-ip="172.16.41.55">TOMAS_VALLE - 172.16.41.55</option>
                        <option value="PALMERAS" data-ip="172.16.44.50">PALMERAS - 172.16.44.50</option>
                        <option value="LURIN" data-ip="172.16.54.70">LURIN - 172.16.54.70</option>
                        <option value="SANTA ANITA" data-ip="172.16.55.50">SANTA ANITA - 172.16.55.50</option>
                        <option value="PACHACAMAC" data-ip="172.16.64.50">PACHACAMAC - 172.16.64.50</option>
                         <option value="CHORRILLOS 1" data-ip="172.16.69.50">CHORRILLOS 1 - 172.16.69.50</option>
                        <option value="SURQUILLO" data-ip="172.16.60.50">SURQUILLO - 172.16.60.50</option>
                        <option value="CHINCHA" data-ip="172.16.61.50">CHINCHA - 172.16.61.50</option>
                        <option value="CHINCHA ALTA" data-ip="172.16.67.50">CHINCHA ALTA - 172.16.67.50</option>
                    </datalist>
                </div>       


                <button onclick="loadData()">🔍 Consultar</button>
                <button onclick="exportTo('excel')">📥 Exportar a Excel</button>
                <button onclick="exportTo('pdf')">📄 Exportar a PDF</button>
            </div>

            <div id="stats" class="stats-grid" style="display: none;"></div>

            <div class="chart-container" style="display: none;" id="chartContainer">
                <canvas id="salesChart"></canvas>
            </div>

            <div id="heatmapContainer" class="heatmap-container"></div>
        </div>

        <script>
            let chartInstance = null;

            const months = [
                'ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO',
                'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'
            ];

            // Función de color — misma lógica, funciona con cualquier valor numérico
            function getColor(value, min, max) {
                if (value === 0)
                    return '#f7fafc';
                const range = max - min;
                if (range === 0)
                    return '#FFEB3B';
                const ratio = (value - min) / range;
                const colors = ['#4CAF50', '#FFEB3B', '#FF9800', '#F44336'];
                const segment = Math.floor(ratio * 4);
                if (segment >= 3)
                    return colors[3];
                const segmentStart = segment * 0.25;
                const segmentEnd = (segment + 1) * 0.25;
                const localRatio = (ratio - segmentStart) / (segmentEnd - segmentStart);
                function hexToRgb(hex) {
                    const r = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
                    return r ? {r: parseInt(r[1], 16), g: parseInt(r[2], 16), b: parseInt(r[3], 16)} : null;
                }
                function rgbToHex(r, g, b) {
                    return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
                }
                const startRgb = hexToRgb(colors[segment]);
                const endRgb = hexToRgb(colors[segment + 1]);
                const r = Math.round(startRgb.r + (endRgb.r - startRgb.r) * localRatio);
                const g = Math.round(startRgb.g + (endRgb.g - startRgb.g) * localRatio);
                const b = Math.round(startRgb.b + (endRgb.b - startRgb.b) * localRatio);
                return rgbToHex(r, g, b);
            }

            function formatCurrency(value) {
                return new Intl.NumberFormat('es-PE', {
                    style: 'currency',
                    currency: 'PEN'
                }).format(value);
            }

            function createStats(data) {
                // Solo hay una fila: "TOTAL GENERAL"
                const row = data[0];
                const total = parseFloat(row.TOTAL || 0);
                const monthlyValues = months.map(m => parseFloat(row[m] || 0));
                const maxMonthIdx = monthlyValues.reduce((iMax, x, i, arr) => x > arr[iMax] ? i : iMax, 0);
                const maxMonthValue = monthlyValues[maxMonthIdx];
                const avg = total / 12; // promedio mensual

                const statsHTML = `
                <div class="stat-card primary">
                    <div class="stat-label">Total Ventas</div>
                    <div class="stat-value">${formatCurrency(total)}</div>
                </div>
                <div class="stat-card success">
                    <div class="stat-label">Promedio Mensual</div>
                    <div class="stat-value">${formatCurrency(avg)}</div>
                </div>
                <div class="stat-card warning">
                    <div class="stat-label">Mes con Mayor Venta</div>
                    <div class="stat-value">${months[maxMonthIdx]}</div>
                    <div>${formatCurrency(maxMonthValue)}</div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">Total Meses con Venta</div>
                    <div class="stat-value">${monthlyValues.filter(v => v > 0).length}</div>
                </div>
            `;
                document.getElementById('stats').innerHTML = statsHTML;
                document.getElementById('stats').style.display = 'grid';
            }

            function createHeatmap(data) {
                if (!data || data.length === 0) {
                    document.getElementById('heatmapContainer').innerHTML =
                            '<div class="error">No se encontraron datos para el rango seleccionado</div>';
                    return;
                }

                const row = data[0];
                let allValues = months.map(m => parseFloat(row[m] || 0)).filter(v => v > 0);
                const min = allValues.length ? Math.min(...allValues) : 0;
                const max = allValues.length ? Math.max(...allValues) : 1;

                let html = '<table class="heatmap-table"><thead><tr><th class="date-column">-</th>';
                months.forEach(m => {
                    html += `<th>${m}</th>`;
                });
                html += '<th>TOTAL</th></tr></thead><tbody>';
                html += `<tr><td style="font-weight: bold; background: #f7fafc;">${row.Fecha}</td>`;
                months.forEach(m => {
                    const value = parseFloat(row[m] || 0);
                    const color = getColor(value, min, max);
                    html += `<td class="heatmap-cell" style="background: ${color}; color: #000;" 
                         title="${m}: ${formatCurrency(value)}">
                         ${value > 0 ? formatCurrency(value) : '-'}
                         </td>`;
                });
                const totalValue = parseFloat(row.TOTAL);
                const totalColor = getColor(totalValue, min, max);
                html += `<td style="font-weight: bold; background: ${totalColor}; color: #000;">
                     ${formatCurrency(totalValue)}
                     </td></tr>`;
                html += '</tbody></table>';
                html += `
                <div class="legend">
                    <div class="legend-item">
                        <div class="legend-color" style="background: #4CAF50;"></div>
                        <span>Bajo</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #FFEB3B;"></div>
                        <span>Medio</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #FF9800;"></div>
                        <span>Alto</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background: #F44336;"></div>
                        <span>Muy Alto</span>
                    </div>
                </div>
            `;
                document.getElementById('heatmapContainer').innerHTML = html;
            }

            function createChart(data) {
                const ctx = document.getElementById('salesChart').getContext('2d');
                if (chartInstance)
                    chartInstance.destroy();

                const row = data[0];
                const values = months.map(m => parseFloat(row[m] || 0));

                chartInstance = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: months,
                        datasets: [{
                                label: 'Ventas por Mes',
                                data: values,
                                backgroundColor: values.map(v => {
                                    const allVals = values.filter(x => x > 0);
                                    const min = Math.min(...allVals);
                                    const max = Math.max(...allVals);
                                    return getColor(v, min, max);
                                }),
                                borderColor: '#fff',
                                borderWidth: 1
                            }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {display: true, position: 'top'},
                            tooltip: {
                                callbacks: {
                                    label: ctx => 'Venta: ' + formatCurrency(ctx.parsed.y)
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: {
                                    callback: v => formatCurrency(v)
                                }
                            }
                        }
                    }
                });
                document.getElementById('chartContainer').style.display = 'block';
            }

            async function loadData() {
                const serverName = document.getElementById('serverSelect').value.trim();
                const start = document.getElementById('startDate').value;
                const end = document.getElementById('endDate').value;
                if (!serverName || !serverIpMap[serverName]) {
                    alert('Por favor seleccione un servidor válido.');
                    return;
                }
                const serverIp = serverIpMap[serverName];
                document.getElementById('heatmapContainer').innerHTML = '<div class="loading">Cargando datos</div>';
                document.getElementById('stats').style.display = 'none';
                document.getElementById('chartContainer').style.display = 'none';
                try {
                    const url = `exportarpdf_.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&Poolsip=${encodeURIComponent(serverIp)}`;
                    const response = await fetch(url);
                    if (!response.ok)
                        throw new Error('Error en la solicitud');
                    const data = await response.json();
                    if (data.error)
                        throw new Error(data.error);
                    createStats(data);
                    createChart(data);
                    createHeatmap(data);
                } catch (error) {
                    document.getElementById('heatmapContainer').innerHTML =
                            `<div class="error">Error: ${error.message}</div>`;
                }
            }

            // No cargar automáticamente al inicio (evita errores si no hay servidor)
            // loadData();

            function exportTo(format) {
                const serverName = document.getElementById('serverSelect').value.trim();
                const start = document.getElementById('startDate').value;
                const end = document.getElementById('endDate').value;
                if (!serverName || !serverIpMap[serverName] || !start || !end) {
                    alert('Complete todos los campos.');
                    return;
                }
                const serverIp = serverIpMap[serverName];
                const url = `exportarpdf_.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&Poolsip=${encodeURIComponent(serverIp)}&sede=${encodeURIComponent(serverName)}&format=${encodeURIComponent(format)}`;
                window.open(url, '_blank');
            }

            const serverIpMap = {
                "MARIATEGUI": "172.16.26.50",
                "ELIO_1": "172.16.10.122",
                "COLONIAL": "172.16.40.51",
                "VENTANILLA": "172.16.42.51",
                "SURCO_2": "172.16.33.52",
                "HATUN": "172.16.21.54",
                "CIENEGUILLA_1": "172.16.65.50",
                "CIENEGUILLA_2": "172.16.66.50",
                "LINCE": "172.16.68.50",
                "MAGDALENA": "172.16.29.51",
                "TABLADA_2": "172.16.38.52",
                "ELIO_2": "172.16.22.50",
                "MANCO_CAPAC": "172.16.24.51",
                "SOSA PELAEZ": "172.16.20.54",
                "CHORRILLOS_2": "172.16.31.40",
                "VILLA_1": "172.16.34.53",
                "RIMAC_1": "172.16.23.52",
                "SAN JOSE": "172.16.45.49",
                "SAN FELIPE": "172.16.25.51",
                "ICA_1": "172.16.50.71",
                "CAÑETE": "172.16.52.71",
                "ICA_2": "172.16.51.71",
                "VILLA_2": "172.16.43.60",
                "SUCRE": "172.16.28.51",
                "SALAMANCA": "172.16.46.52",
                "SAN ISIDRO": "172.16.30.60",
                "SURCO_001": "172.16.63.50",
                "RIMAC_2": "172.16.53.50",
                "ATE": "172.16.36.50",
                "BOLIVAR": "172.16.27.52",
                "TOMAS_VALLE": "172.16.41.55",
                "PALMERAS": "172.16.44.50",
                "LURIN": "172.16.54.70",
                "SANTA ANITA": "172.16.55.50",
                "PACHACAMAC": "172.16.64.50",
                 "CHORRILLOS 1": "172.16.69.50",
                "SURQUILLO": "172.16.60.50",
                "CHINCHA": "172.16.61.50",
                "CHINCHA ALTA": "172.16.67.50"
            };
            
            // =====================================================
// 📅 VALIDACIÓN AUTOMÁTICA DE RANGO (MÁX. 1 AÑO)
// =====================================================

const startDateInput = document.getElementById('startDate');
const endDateInput = document.getElementById('endDate');

// Función para sumar/restar años a una fecha
function addYearsToDate(dateStr, years) {
    if (!dateStr) return '';
    const date = new Date(dateStr);
    date.setFullYear(date.getFullYear() + years);
    return date.toISOString().split('T')[0];
}

// Función para calcular diferencia en días
function getDaysDiff(date1, date2) {
    if (!date1 || !date2) return 0;
    const d1 = new Date(date1);
    const d2 = new Date(date2);
    return Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
}

// Cuando cambia la FECHA INICIO
startDateInput.addEventListener('change', function() {
    const start = this.value;
    if (!start) return;
    
    // === OPCIÓN A: Auto-completar fecha fin con +1 año ===
    if (!endDateInput.value) {
        endDateInput.value = addYearsToDate(start, 1);
    }
    
    // === Validar que no exceda 1 año (366 días para bisiestos) ===
    if (endDateInput.value) {
        const diff = getDaysDiff(start, endDateInput.value);
        if (diff > 366) {
            endDateInput.value = addYearsToDate(start, 1);
            alert('⚠️ El rango máximo permitido es de 1 año.\nFecha fin ajustada automáticamente.');
        }
        // Deshabilitar fechas anteriores al start en end
        endDateInput.min = start;
    }
});

// Cuando cambia la FECHA FIN
endDateInput.addEventListener('change', function() {
    const end = this.value;
    if (!end) return;
    
    // === OPCIÓN A: Auto-completar fecha inicio con -1 año ===
    if (!startDateInput.value) {
        startDateInput.value = addYearsToDate(end, -1);
    }
    
    // === Validar que no exceda 1 año ===
    if (startDateInput.value) {
        const diff = getDaysDiff(startDateInput.value, end);
        if (diff > 366) {
            startDateInput.value = addYearsToDate(end, -1);
            alert('⚠️ El rango máximo permitido es de 1 año.\nFecha inicio ajustada automáticamente.');
        }
        // Deshabilitar fechas posteriores al end en start
        startDateInput.max = end;
    }
});

// =====================================================
// 🎯 SETEAR VALORES POR DEFECTO AL CARGAR (OPCIONAL)
// =====================================================
document.addEventListener('DOMContentLoaded', function() {
    // Establecer hoy como fecha fin y hace 1 año como inicio
    const today = new Date().toISOString().split('T')[0];
    const oneYearAgo = addYearsToDate(today, -1);
    
    // Solo si no hay valores ya establecidos
    if (!startDateInput.value) startDateInput.value = oneYearAgo;
    if (!endDateInput.value) endDateInput.value = today;
    
    // Aplicar restricciones iniciales
    endDateInput.min = startDateInput.value;
    startDateInput.max = endDateInput.value;
});
            
        </script>


    </body>
</html>