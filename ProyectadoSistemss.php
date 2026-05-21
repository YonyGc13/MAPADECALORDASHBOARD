<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Ventas y Proyecciones</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1600px;
            margin: 0 auto;
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 30px;
        }
        
        h1 {
            text-align: center;
            color: #667eea;
            margin-bottom: 30px;
            font-size: 2.5em;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.1);
        }
        
        .form-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 2px solid #667eea;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        label {
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
            font-size: 0.95em;
        }
        
        input, select {
            padding: 12px;
            border: 2px solid #ddd;
            border-radius: 8px;
            font-size: 1em;
            transition: all 0.3s;
        }
        
        input:focus, select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 10px;
            font-size: 1.1em;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        
        .btn-secondary {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        }
        
        .year-inputs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .year-input-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #667eea;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .year-input-card h4 {
            color: #667eea;
            margin-bottom: 15px;
            font-size: 1.2em;
        }
        
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .kpi-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 25px;
            border-radius: 15px;
            color: white;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            transition: transform 0.3s;
        }
        
        .kpi-card:hover {
            transform: translateY(-5px);
        }
        
        .kpi-label {
            font-size: 0.9em;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        
        .kpi-value {
            font-size: 2em;
            font-weight: bold;
        }
        
        .chart-container {
            background: white;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .info-section {
            background: #fff3cd;
            padding: 20px;
            border-radius: 10px;
            border-left: 5px solid #ffc107;
            margin-bottom: 30px;
        }
        
        .info-section h3 {
            color: #856404;
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            background: white;
            padding: 15px;
            border-radius: 8px;
            border: 1px solid #ffc107;
        }
        
        .info-item strong {
            display: block;
            color: #856404;
            margin-bottom: 5px;
        }
        
        .projection-box {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            padding: 30px;
            border-radius: 15px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .projection-box h2 {
            margin-bottom: 20px;
            font-size: 1.8em;
        }
        
        .projection-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .projection-item {
            background: rgba(255,255,255,0.2);
            padding: 15px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }
        
        .projection-item strong {
            display: block;
            margin-bottom: 8px;
            font-size: 0.9em;
        }
        
        .projection-item .value {
            font-size: 1.5em;
            font-weight: bold;
        }

        .data-table {
            width: 100%;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-top: 20px;
        }

        .data-table table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }

        .data-table td {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
        }

        .data-table tr:hover {
            background: #f8f9fa;
        }

        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9em;
        }

        .btn-delete:hover {
            background: #c82333;
        }

        /* --- NUEVO ESTILO PARA REPORTES ESTADÍSTICOS --- */
        .advanced-stats {
            background: #e8f4fc;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 2px solid #2196f3;
        }

        .advanced-stats h2 {
            color: #0d47a1;
            margin-bottom: 20px;
            font-size: 1.8em;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            text-align: center;
        }

        .stat-card .label {
            font-size: 0.95em;
            color: #555;
            margin-bottom: 10px;
        }

        .stat-card .value {
            font-size: 1.5em;
            font-weight: bold;
            color: #0d47a1;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>📊 Dashboard de Ventas y Proyecciones</h1>
        
        <div class="form-section">
            <h2 style="margin-bottom: 20px; color: #667eea;">📅 Rango de Años y Proyección</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label>Año Inicio:</label>
                    <input type="number" id="yearStartInput" min="2020" max="" value="2023">
                </div>
                <div class="form-group">
                    <label>Año Fin:</label>
                    <input type="number" id="yearEndInput" min="2020" max="" value="2025">
                </div>
            </div>
            
            <!-- Contenedor dinámico de inputs de ventas por año -->
            <div id="yearInputsContainer"></div>
        </div>
        
        <div class="form-section">
            <h2 style="margin-bottom: 20px; color: #667eea;">⚙️ Configuración General</h2>
            <div class="form-grid">
                <div class="form-group">
                    <label>Sede:</label>
                    <input type="text" id="sede" placeholder="Ej: Elio_1">
                </div>
                <div class="form-group">
                    <label>Bono (%):</label>
                    <input type="number" id="bono" step="0.01" placeholder="Ej: 1">
                </div>
                <div class="form-group">
                    <label>Rentabilidad (%):</label>
                    <input type="number" id="rentabilidad" step="0.01" placeholder="Ej: 29.3">
                </div>
                <div class="form-group">
                    <label>Cantidad Trabajadores:</label>
                    <input type="number" id="trabajadores" placeholder="Ej: 15">
                </div>
            </div>
        </div>

        <div class="data-table" id="dataTableContainer" style="display: none;">
            <h3 style="padding: 20px; color: #667eea;">📋 Datos Registrados</h3>
            <table id="dataTable">
                <thead>
                    <tr>
                        <th>Año</th>
                        <th>Ventas</th>
                        <th>Bono %</th>
                        <th>Rentabilidad %</th>
                        <th>Trabajadores</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="dataTableBody"></tbody>
            </table>
        </div>
        
        <div style="text-align: center; margin: 30px 0;">
            <button class="btn" onclick="procesarDatos()">🚀 Procesar Datos y Generar Reportes</button>
        </div>
        
        <div id="resultsSection" style="display: none;">
            <div class="projection-box" id="projectionBox"></div>
            
            <h2 style="margin-bottom: 20px; color: #667eea;">📈 KPIs Consolidados del Rango</h2>
            <div class="kpi-grid" id="kpiGrid"></div>
            
            <div class="info-section">
                <h3>🔥 Información de Días y Horas Pico</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <strong>Días Pico:</strong>
                        <div>Jueves - Domingo</div>
                    </div>
                    <div class="info-item">
                        <strong>Horas Pico (1):</strong>
                        <div>1:00 PM - 3:59 PM (40%)</div>
                    </div>
                    <div class="info-item">
                        <strong>Horas Pico (2):</strong>
                        <div>8:00 PM - 10:00 PM (29%)</div>
                    </div>
                    <div class="info-item">
                        <strong>Venta Diaria Promedio:</strong>
                        <div id="ventaDiaria">S/ 0.00</div>
                    </div>
                </div>
            </div>
            
            <!-- === NUEVA SECCIÓN DE REPORTES ESTADÍSTICOS AVANZADOS === -->
            <div class="advanced-stats" id="advancedStatsSection" style="display: none;">
                <h2>📈 Reportes Estadísticos Avanzados</h2>
                
                <div class="stats-grid" id="advancedStatsGrid"></div>
                
                <div class="chart-container">
                    <h3 style="margin-bottom: 15px; color: #0d47a1;">📊 Crecimiento Anual (%)</h3>
                    <canvas id="growthChart"></canvas>
                </div>

                <div class="chart-container">
                    <h3 style="margin-bottom: 15px; color: #0d47a1;">💰 Rentabilidad Mensual Estimada (Promedio)</h3>
                    <canvas id="monthlyProfitChart"></canvas>
                </div>
            </div>
            
            <div class="chart-container">
                <h3 style="margin-bottom: 15px; color: #667eea;">📊 Histórico de Ventas y Proyección</h3>
                <canvas id="salesChart"></canvas>
            </div>
        </div>
    </div>

    <script>
        let chartInstance = null;
        let growthChartInstance = null;
        let monthlyProfitChartInstance = null;
        let storedData = [];
        const currentYear = new Date().getFullYear();

        // Establecer límites máximos en inputs de año al cargar
        document.addEventListener('DOMContentLoaded', () => {
            document.getElementById('yearStartInput').max = currentYear;
            document.getElementById('yearEndInput').max = currentYear;
        });

        function formatMoney(amount) {
            return 'S/ ' + amount.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        }

        function procesarDatos() {
            const yearStart = parseInt(document.getElementById('yearStartInput').value);
            const yearEnd = parseInt(document.getElementById('yearEndInput').value);
            const sede = document.getElementById('sede').value;
            const bonoPct = parseFloat(document.getElementById('bono').value) || 0;
            const rentabilidadPct = parseFloat(document.getElementById('rentabilidad').value) || 0;
            const trabajadores = parseInt(document.getElementById('trabajadores').value) || 0;

            if (!sede || !trabajadores) {
                alert('Por favor complete la configuración general (sede y trabajadores).');
                return;
            }

            if (yearStart > yearEnd || yearStart < 2020 || yearEnd > currentYear) {
                alert('Rango de años inválido. El año fin debe estar entre el inicio y el año actual.');
                return;
            }

            // Validar y recoger ventas por año
            storedData = [];
            for (let y = yearStart; y <= yearEnd; y++) {
                const ventasInput = document.getElementById(`ventas_${y}`);
                const ventas = parseFloat(ventasInput?.value || 0);
                if (!ventas || ventas <= 0) {
                    alert(`Las ventas para el año ${y} son obligatorias y deben ser mayores a 0.`);
                    return;
                }
                storedData.push({
                    year: y,
                    ventas: ventas,
                    sede: sede,
                    bonoPct: bonoPct,
                    rentabilidadPct: rentabilidadPct,
                    trabajadores: trabajadores
                });
            }

            // Añadir proyección del año siguiente
            const nextYear = yearEnd + 1;
            const proyeccionInput = document.getElementById(`ventas_${nextYear}`);
            const proyeccion = parseFloat(proyeccionInput?.value || 0);
            if (!proyeccion || proyeccion <= 0) {
                alert(`La proyección para el año ${nextYear} es obligatoria.`);
                return;
            }

            storedData.push({
                year: nextYear,
                ventas: proyeccion,
                sede: sede,
                bonoPct: bonoPct,
                rentabilidadPct: rentabilidadPct,
                trabajadores: trabajadores,
                isProyeccion: true
            });

            // Actualizar tabla y mostrar resultados
            actualizarTabla();
            generarReportes();
            document.getElementById('resultsSection').style.display = 'block';
        }

        function actualizarTabla() {
            if (storedData.length === 0) {
                document.getElementById('dataTableContainer').style.display = 'none';
                return;
            }

            document.getElementById('dataTableContainer').style.display = 'block';
            const tbody = document.getElementById('dataTableBody');
            tbody.innerHTML = '';

            storedData.forEach((d, index) => {
                if (d.isProyeccion) return; // No mostrar proyección en tabla histórica
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td><strong>${d.year}</strong></td>
                    <td><strong>${formatMoney(d.ventas)}</strong></td>
                    <td>${d.bonoPct}%</td>
                    <td>${d.rentabilidadPct}%</td>
                    <td>${d.trabajadores}</td>
                    <td><button class="btn-delete" onclick="eliminarDato(${d.year})">Eliminar</button></td>
                `;
                tbody.appendChild(row);
            });
        }

        function eliminarDato(year) {
            if (confirm(`¿Eliminar datos del año ${year}?`)) {
                storedData = storedData.filter(d => d.year !== year);
                actualizarTabla();
                // Regenerar inputs para mantener consistencia (opcional)
                generarInputsAnuales();
            }
        }

        function generarInputsAnuales() {
            const yearStart = parseInt(document.getElementById('yearStartInput').value) || 2023;
            const yearEnd = parseInt(document.getElementById('yearEndInput').value) || currentYear;
            const container = document.getElementById('yearInputsContainer');

            if (yearStart > yearEnd || yearStart < 2020 || yearEnd > currentYear) {
                container.innerHTML = '<p style="color:red;">Rango de años inválido</p>';
                return;
            }

            let html = '<div class="year-inputs-grid">';
            for (let y = yearStart; y <= yearEnd; y++) {
                html += `
                    <div class="year-input-card">
                        <h4>📅 Año ${y}</h4>
                        <div class="form-group">
                            <label>Ventas Totales (S/):</label>
                            <input type="number" id="ventas_${y}" step="0.01" placeholder="Ej: 5000000">
                        </div>
                    </div>
                `;
            }
            const nextYear = yearEnd + 1;
            html += `
                <div class="year-input-card" style="border-color: #11998e; background: #f0fff4;">
                    <h4>🔮 Proyección ${nextYear}</h4>
                    <div class="form-group">
                        <label>Ventas Proyectadas (S/):</label>
                        <input type="number" id="ventas_${nextYear}" step="0.01" placeholder="Ej: 5500000" style="border-color: #11998e;">
                    </div>
                </div>
            `;
            html += '</div>';
            container.innerHTML = html;
        }

        // Generar inputs iniciales
        document.getElementById('yearStartInput').addEventListener('change', generarInputsAnuales);
        document.getElementById('yearEndInput').addEventListener('change', generarInputsAnuales);
        generarInputsAnuales();

        // === Reportes ===
        function generarReportes() {
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            const proyeccion = storedData.find(d => d.isProyeccion);

            if (datosHistoricos.length === 0) return;

            let totalVentas = 0;
            let totalRentabilidadMonto = 0;
            let totalBonoTotal = 0;
            let totalDias = 0;
            let trabajadoresPromedio = 0;

            datosHistoricos.forEach(d => {
                totalVentas += d.ventas;
                totalRentabilidadMonto += d.ventas * (d.rentabilidadPct / 100);
                totalBonoTotal += d.ventas * (d.bonoPct / 100);
                trabajadoresPromedio += d.trabajadores;
                totalDias += 365;
            });

            trabajadoresPromedio = Math.round(trabajadoresPromedio / datosHistoricos.length);
            const bonoUnitario = trabajadoresPromedio > 0 ? totalBonoTotal / trabajadoresPromedio : 0;
            const ventaDiaria = totalVentas / totalDias;
            const ticketPromedio = totalVentas / (totalDias * 100);
            const rentabilidadPromedio = (totalRentabilidadMonto / totalVentas) * 100;

            document.getElementById('kpiGrid').innerHTML = `
                <div class="kpi-card">
                    <div class="kpi-label">💰 Ventas Totales</div>
                    <div class="kpi-value">${formatMoney(totalVentas)}</div>
                    <div style="font-size: 0.9em; margin-top: 5px;">${datosHistoricos.length} año(s)</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">📊 Rentabilidad Total</div>
                    <div class="kpi-value">${formatMoney(totalRentabilidadMonto)}</div>
                    <div style="font-size: 0.9em; margin-top: 5px;">(${rentabilidadPromedio.toFixed(2)}% promedio)</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">🎁 Bono Total Acumulado</div>
                    <div class="kpi-value">${formatMoney(totalBonoTotal)}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">👤 Bono Promedio/Persona</div>
                    <div class="kpi-value">${formatMoney(bonoUnitario)}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">🎫 Ticket Promedio</div>
                    <div class="kpi-value">${formatMoney(ticketPromedio)}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">👥 Trabajadores Promedio</div>
                    <div class="kpi-value">${trabajadoresPromedio}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">📅 Venta Promedio Anual</div>
                    <div class="kpi-value">${formatMoney(totalVentas / datosHistoricos.length)}</div>
                </div>
                <div class="kpi-card">
                    <div class="kpi-label">📈 Crecimiento Anual</div>
                    <div class="kpi-value">${calcularCrecimiento().toFixed(2)}%</div>
                </div>
            `;

            document.getElementById('ventaDiaria').textContent = formatMoney(ventaDiaria);
            generarProyeccion(proyeccion);
            generarGrafico();
            generarReportesAvanzados();
        }

        function calcularCrecimiento() {
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            if (datosHistoricos.length < 2) return 0;
            
            let totalCrecimiento = 0;
            for (let i = 1; i < datosHistoricos.length; i++) {
                const anterior = datosHistoricos[i-1].ventas;
                const actual = datosHistoricos[i].ventas;
                if (anterior > 0) {
                    totalCrecimiento += ((actual - anterior) / anterior) * 100;
                }
            }
            return datosHistoricos.length > 1 ? totalCrecimiento / (datosHistoricos.length - 1) : 0;
        }
        
        function generarProyeccion(proyeccion) {
            if (!proyeccion) return;
            
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            const ultimoDato = datosHistoricos[datosHistoricos.length - 1];
            const bonoTotal2026 = proyeccion.ventas * (proyeccion.bonoPct / 100);
            const bonoPorPersona2026 = proyeccion.trabajadores > 0 ? bonoTotal2026 / proyeccion.trabajadores : 0;
            const ventaDiaria2026 = proyeccion.ventas / 365;
            
            document.getElementById('projectionBox').innerHTML = `
                <h2>🎯 Proyección ${proyeccion.year}</h2>
                <div class="projection-grid">
                    <div class="projection-item">
                        <strong>Meta Proyectada:</strong>
                        <div class="value">${formatMoney(proyeccion.ventas)}</div>
                    </div>
                    <div class="projection-item">
                        <strong>Bono Total:</strong>
                        <div class="value">${formatMoney(bonoTotal2026)}</div>
                    </div>
                    <div class="projection-item">
                        <strong>Trabajadores:</strong>
                        <div class="value">${proyeccion.trabajadores}</div>
                    </div>
                    <div class="projection-item">
                        <strong>Bono por Persona:</strong>
                        <div class="value">${formatMoney(bonoPorPersona2026)}</div>
                    </div>
                    <div class="projection-item">
                        <strong>Venta Diaria Proyectada:</strong>
                        <div class="value">${formatMoney(ventaDiaria2026)}</div>
                    </div>
                </div>
            `;
        }
        
        function generarGrafico() {
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            const proyeccion = storedData.find(d => d.isProyeccion);
            if (datosHistoricos.length === 0) return;

            const labels = datosHistoricos.map(d => `${d.year}`);
            const valores = datosHistoricos.map(d => d.ventas);

            if (proyeccion) {
                labels.push(`${proyeccion.year} (Proy)`);
                valores.push(proyeccion.ventas);
            }

            if (chartInstance) chartInstance.destroy();
            
            const ctx = document.getElementById('salesChart').getContext('2d');
            chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Ventas Anuales (S/)',
                        data: valores,
                        borderColor: '#667eea',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 6,
                        pointHoverRadius: 8,
                        pointBackgroundColor: '#667eea',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        segment: {
                            borderDash: (ctx) => ctx.p0DataIndex >= datosHistoricos.length - 1 ? [5, 5] : []
                        }
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: { display: true, position: 'top' },
                        tooltip: {
                            callbacks: {
                                label: ctx => 'Ventas: ' + formatMoney(ctx.parsed.y)
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: false,
                            ticks: { callback: v => formatMoney(v) }
                        }
                    }
                }
            });
        }

        // === NUEVAS FUNCIONES ESTADÍSTICAS ===
        function generarReportesAvanzados() {
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            if (datosHistoricos.length < 2) {
                document.getElementById('advancedStatsSection').style.display = 'none';
                return;
            }

            // 1. Desviación estándar
            const ventasArray = datosHistoricos.map(d => d.ventas);
            const n = ventasArray.length;
            const media = ventasArray.reduce((a, b) => a + b, 0) / n;
            const varianza = ventasArray.reduce((sum, val) => sum + Math.pow(val - media, 2), 0) / (n - 1);
            const desviacionEstandar = Math.sqrt(varianza);
            const coeficienteVariacion = (desviacionEstandar / media) * 100;

            // 2. CAGR (Compound Annual Growth Rate)
            const primeraVenta = datosHistoricos[0].ventas;
            const ultimaVenta = datosHistoricos[datosHistoricos.length - 1].ventas;
            const anos = datosHistoricos.length - 1;
            const cagr = (Math.pow(ultimaVenta / primeraVenta, 1 / anos) - 1) * 100;

            // 3. Rentabilidad mensual promedio
            const rentabilidadMensual = datosHistoricos.map(d => (d.ventas * (d.rentabilidadPct / 100)) / 12);
            const rentaMensualPromedio = rentabilidadMensual.reduce((a, b) => a + b, 0) / rentabilidadMensual.length;

            // 4. Eficiencia por trabajador (ventas / trabajador)
            const eficienciaTrabajador = datosHistoricos.map(d => d.ventas / d.trabajadores);
            const eficienciaPromedio = eficienciaTrabajador.reduce((a, b) => a + b, 0) / eficienciaTrabajador.length;

            document.getElementById('advancedStatsGrid').innerHTML = `
                <div class="stat-card">
                    <div class="label">Desviación Estándar</div>
                    <div class="value">${formatMoney(desviacionEstandar)}</div>
                </div>
                <div class="stat-card">
                    <div class="label">Coef. de Variación</div>
                    <div class="value">${coeficienteVariacion.toFixed(2)}%</div>
                </div>
                <div class="stat-card">
                    <div class="label">CAGR</div>
                    <div class="value">${cagr.toFixed(2)}%</div>
                </div>
                <div class="stat-card">
                    <div class="label">Rentabilidad Mensual</div>
                    <div class="value">${formatMoney(rentaMensualPromedio)}</div>
                </div>
                <div class="stat-card">
                    <div class="label">Eficiencia/Trabajador</div>
                    <div class="value">${formatMoney(eficienciaPromedio)}</div>
                </div>
            `;

            // Generar gráfico de crecimiento anual (%)
            generarGraficoCrecimiento();
            // Generar gráfico de rentabilidad mensual
            generarGraficoRentabilidadMensual();

            document.getElementById('advancedStatsSection').style.display = 'block';
        }

        function generarGraficoCrecimiento() {
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            if (datosHistoricos.length < 2) return;

            const labels = [];
            const growthData = [];

            for (let i = 1; i < datosHistoricos.length; i++) {
                const prev = datosHistoricos[i - 1].ventas;
                const curr = datosHistoricos[i].ventas;
                const growth = prev > 0 ? ((curr - prev) / prev) * 100 : 0;
                labels.push(`${datosHistoricos[i-1].year} → ${datosHistoricos[i].year}`);
                growthData.push(growth);
            }

            if (growthChartInstance) growthChartInstance.destroy();
            const ctx = document.getElementById('growthChart').getContext('2d');
            growthChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Crecimiento Anual (%)',
                        data: growthData,
                        backgroundColor: '#2196f3',
                        borderColor: '#0d47a1',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: v => v + '%' }
                        }
                    }
                }
            });
        }

        function generarGraficoRentabilidadMensual() {
            const datosHistoricos = storedData.filter(d => !d.isProyeccion);
            if (datosHistoricos.length === 0) return;

            const labels = datosHistoricos.map(d => `${d.year}`);
            const monthlyProfit = datosHistoricos.map(d => (d.ventas * (d.rentabilidadPct / 100)) / 12);

            if (monthlyProfitChartInstance) monthlyProfitChartInstance.destroy();
            const ctx = document.getElementById('monthlyProfitChart').getContext('2d');
            monthlyProfitChartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Rentabilidad Mensual Estimada (S/)',
                        data: monthlyProfit,
                        borderColor: '#4caf50',
                        backgroundColor: 'rgba(76, 175, 80, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: { display: true }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: { callback: v => formatMoney(v) }
                        }
                    }
                }
            });
        }
    </script>
</body>
</html>