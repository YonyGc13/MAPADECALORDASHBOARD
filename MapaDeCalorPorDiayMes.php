<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mapa de Calor Mensual de Ventas</title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.98);
            border-radius: 24px;
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.35);
            padding: 40px;
            backdrop-filter: blur(20px);
        }
        
        .header {
            text-align: center;
            margin-bottom: 40px;
            padding-bottom: 30px;
            border-bottom: 3px solid transparent;
            background: linear-gradient(90deg, #667eea, #764ba2);
            background-clip: text;
            -webkit-background-clip: text;
            position: relative;
        }
        
        .header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            height: 3px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            border-radius: 10px;
        }
        
        h1 {
            color: #2d3748;
            font-size: 2.8em;
            margin-bottom: 12px;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        
        .subtitle {
            color: #718096;
            font-size: 1.15em;
            font-weight: 500;
        }
        
        .controls {
            display: flex;
            gap: 20px;
            margin-bottom: 40px;
            flex-wrap: wrap;
            justify-content: center;
            align-items: flex-end;
            padding: 30px;
            background: linear-gradient(135deg, #f8f9ff 0%, #faf5ff 100%);
            border-radius: 16px;
            box-shadow: inset 0 2px 10px rgba(102, 126, 234, 0.08);
        }
        
        .control-group {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        label {
            color: #4a5568;
            font-weight: 700;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        input[type="date"],
        input[list] {
            padding: 14px 18px;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1em;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            background: white;
            font-family: inherit;
            min-width: 200px;
        }
        
        input[type="date"]:focus,
        input[list]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.15);
            transform: translateY(-2px);
        }
        
        input::placeholder {
            color: #a0aec0;
        }
        
        button {
            padding: 14px 32px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1em;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        button:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.6);
        }
        
        button:active {
            transform: translateY(-1px);
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease;
        }
        
        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, rgba(255,255,255,0) 100%);
            pointer-events: none;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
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
            font-size: 0.95em;
            opacity: 0.95;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            font-weight: 600;
        }
        
        .stat-value {
            font-size: 2.2em;
            font-weight: 900;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }
        
        .chart-container {
            position: relative;
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            margin-bottom: 40px;
            height: 500px;
        }
        
        .calendar-container {
            margin-bottom: 40px;
        }
        
        .month-calendar {
            background: white;
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .month-calendar:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.12);
        }
        
        .month-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .month-title {
            font-size: 1.8em;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 8px;
        }
        
        .month-stats {
            font-size: 0.95em;
            color: #718096;
            font-weight: 600;
        }
        
        .calendar-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
        }
        
        .calendar-day-header {
            text-align: center;
            font-weight: 700;
            font-size: 0.85em;
            color: #4a5568;
            padding: 12px 8px;
            background: linear-gradient(135deg, #f7fafc 0%, #edf2f7 100%);
            border-radius: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .calendar-day {
            aspect-ratio: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            cursor: pointer;
            position: relative;
            overflow: hidden;
            padding: 8px;
            min-height: 100px;
        }
        
        .calendar-day::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255,255,255,0.3) 0%, rgba(255,255,255,0) 100%);
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .calendar-day:hover::before {
            opacity: 1;
        }
        
        .calendar-day:hover {
            transform: scale(1.08);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            z-index: 10;
        }
        
        .calendar-day.empty {
            background: transparent;
            cursor: default;
        }
        
        .calendar-day.empty:hover {
            transform: none;
            box-shadow: none;
        }
        
        .day-number {
            font-size: 1.3em;
            font-weight: 800;
            margin-bottom: 6px;
            position: relative;
            z-index: 1;
        }
        
        .day-value {
            font-size: 1.2rem;
            font-weight: 700;
            position: relative;
            z-index: 1;
            text-align: center;
        }
        
        .day-pct {
            font-size: 1rem;
            font-weight: 600;
            margin-top: 4px;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }
        
        .legend {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 30px;
            margin-top: 30px;
            flex-wrap: wrap;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9ff 0%, #faf5ff 100%);
            border-radius: 16px;
        }
        
        .legend-item {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 0.9em;
            color: #4a5568;
        }
        
        .legend-color {
            width: 40px;
            height: 28px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        }
        
        .loading {
            text-align: center;
            padding: 80px;
            color: #667eea;
            font-size: 1.4em;
            font-weight: 700;
        }
        
        .loading::after {
            content: '...';
            animation: dots 1.5s steps(4, end) infinite;
        }
        
        @keyframes dots {
            0%, 20% { content: '.'; }
            40% { content: '..'; }
            60%, 100% { content: '...'; }
        }
        
        .error {
            background: linear-gradient(135deg, #fed7d7 0%, #feb2b2 100%);
            color: #c53030;
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            margin: 20px 0;
            font-weight: 600;
        }
        
        @media (max-width: 768px) {
            h1 {
                font-size: 2em;
            }
            
            .controls {
                flex-direction: column;
                padding: 20px;
            }
            
            .stat-value {
                font-size: 1.8em;
            }
            
            .calendar-grid {
                gap: 4px;
            }
            
            .calendar-day {
                min-height: 80px;
                padding: 4px;
            }
            
            .day-number {
                font-size: 1.1em;
            }
            
            .day-value {
                font-size: 0.7em;
            }
            
            .day-pct {
                font-size: 0.65em;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📅 Mapa de Calor Mensual de Ventas</h1>
            <p class="subtitle">Análisis por Día del Mes y Valor Absoluto de Ventas</p>
        </div>
        
        <div class="controls">
            <div class="control-group">
                <label for="startDate">Fecha Inicio:</label>
                <input type="date" id="startDate">
            </div>
            <div class="control-group">
                <label for="endDate">Fecha Fin:</label>
                <input type="date" id="endDate">
            </div>
            <div class="control-group">
                <label for="serverSelect">Seleccionar Servidor:</label>
                <input list="servers" id="serverSelect" placeholder="Escriba o seleccione un servidor...">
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
            <button onclick="exportTo('excel')">📥 Excel</button>
            <button onclick="exportTo('pdf')">📄 PDF</button>
        </div>
        
        <div id="stats" class="stats-grid" style="display: none;"></div>
        
        <div class="chart-container" style="display: none;" id="chartContainer">
            <canvas id="salesChart"></canvas>
        </div>
        
        <div id="calendarContainer" class="calendar-container"></div>
    </div>

<script>
    let chartInstance = null;

    // === FUNCIONES AUXILIARES ===

    function hexToRgb(hex) {
        const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
        return result ? {
            r: parseInt(result[1], 16),
            g: parseInt(result[2], 16),
            b: parseInt(result[3], 16)
        } : null;
    }

    function rgbToHex(r, g, b) {
        return '#' + ((1 << 24) + (r << 16) + (g << 8) + b).toString(16).slice(1);
    }

    function getTextColor(hexColor) {
        if (!hexColor || hexColor === '#f7fafc') return '#000';
        const rgb = hexToRgb(hexColor);
        if (!rgb) return '#000';
        const luminance = (0.299 * rgb.r + 0.587 * rgb.g + 0.114 * rgb.b) / 255;
        return luminance > 0.5 ? '#000' : '#fff';
    }

    function getColor(value, min, max) {
        if (value === 0) return '#f7fafc';
        if (min === max) return '#FFEB3B';
        const range = max - min;
        const ratio = (value - min) / range;
        const colors = ['#4CAF50', '#FFEB3B', '#FF9800', '#F44336'];
        const segment = Math.min(3, Math.floor(ratio * 4));
        const segmentStart = segment / 4;
        const segmentEnd = (segment + 1) / 4;
        const localRatio = (ratio - segmentStart) / (segmentEnd - segmentStart || 1);
        if (segment >= 3) return colors[3];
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

    // === FUNCIÓN CLAVE: Interpretar fecha como local (no UTC) ===
    function parseLocalDate(dateStr) {
        const [year, month, day] = dateStr.split('-').map(Number);
        return new Date(year, month - 1, day); // Meses en JS son 0-indexados
    }

    // === RENDERIZADO ===

    function createStats(data) {
        let totalSales = 0;
        let totalDays = 0;
        let maxWeek = 0;
        let maxWeekValue = 0;
        let maxDayValue = 0;
        let maxDayDate = '';

        data.forEach(week => {
            totalSales += week.total;
            totalDays += Object.keys(week.days).length;
            if (week.total > maxWeekValue) {
                maxWeekValue = week.total;
                maxWeek = week.weekNumber;
            }
            Object.entries(week.days).forEach(([date, value]) => {
                if (value > maxDayValue) {
                    maxDayValue = value;
                    maxDayDate = date;
                }
            });
        });

        const avgPerDay = totalSales / totalDays;
        const statsHTML = `
            <div class="stat-card primary">
                <div class="stat-label">Total Ventas</div>
                <div class="stat-value">${formatCurrency(totalSales)}</div>
            </div>
            <div class="stat-card success">
                <div class="stat-label">Promedio Diario</div>
                <div class="stat-value">${formatCurrency(avgPerDay)}</div>
            </div>
            <div class="stat-card warning">
                <div class="stat-label">Mejor Semana</div>
                <div class="stat-value">Semana ${maxWeek}</div>
                <div>${formatCurrency(maxWeekValue)}</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Mejor Día</div>
                <div class="stat-value">${parseLocalDate(maxDayDate).toLocaleDateString('es-ES')}</div>
                <div>${formatCurrency(maxDayValue)}</div>
            </div>
        `;
        document.getElementById('stats').innerHTML = statsHTML;
        document.getElementById('stats').style.display = 'grid';
    }

    function createMonthlyCalendar(data, startDate, endDate) {
        if (!data || data.length === 0) {
            document.getElementById('calendarContainer').innerHTML =
                '<div class="error">No se encontraron datos para el rango seleccionado</div>';
            return;
        }

        const monthsData = {};
        data.forEach(week => {
            Object.entries(week.days).forEach(([dateStr, value]) => {
                // ✅ Usar parseLocalDate en lugar de new Date(dateStr)
                const date = parseLocalDate(dateStr);
                const monthKey = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
                if (!monthsData[monthKey]) {
                    monthsData[monthKey] = {
                        year: date.getFullYear(),
                        month: date.getMonth(),
                        days: {},
                        total: 0
                    };
                }
                monthsData[monthKey].days[dateStr] = value;
                monthsData[monthKey].total += value;
            });
        });

        // 🔥 FILTRO: solo mostrar meses dentro del rango seleccionado
        const startParts = startDate.split('-');
        const endParts = endDate.split('-');
        const startYear = parseInt(startParts[0]), startMonth = parseInt(startParts[1]);
        const endYear = parseInt(endParts[0]), endMonth = parseInt(endParts[1]);

        const startMonthKey = `${startYear}-${String(startMonth).padStart(2, '0')}`;
        const endMonthKey = `${endYear}-${String(endMonth).padStart(2, '0')}`;

        let html = '';
        const dayHeaders = ['LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB', 'DOM'];

        // Filtrar y ordenar solo los meses en el rango
        Object.entries(monthsData)
            .filter(([monthKey]) => {
                const [y, m] = monthKey.split('-').map(Number);
                if (y < startYear) return false;
                if (y > endYear) return false;
                if (y === startYear && m < startMonth) return false;
                if (y === endYear && m > endMonth) return false;
                return true;
            })
            .sort()
            .forEach(([monthKey, monthData]) => {
                const firstDay = new Date(monthData.year, monthData.month, 1);
                const lastDay = new Date(monthData.year, monthData.month + 1, 0);
                const monthName = firstDay.toLocaleString('es-ES', { month: 'long', year: 'numeric' });
                
                const dayValues = Object.values(monthData.days).filter(v => v > 0);
                const minVal = dayValues.length ? Math.min(...dayValues) : 0;
                const maxVal = dayValues.length ? Math.max(...dayValues) : 1;
                
                html += `
                    <div class="month-calendar">
                        <div class="month-header">
                            <div class="month-title">${monthName.toUpperCase()}</div>
                            <div class="month-stats">Total del Mes: ${formatCurrency(monthData.total)}</div>
                        </div>
                        <div class="calendar-grid">
                `;
                
                dayHeaders.forEach(day => {
                    html += `<div class="calendar-day-header">${day}</div>`;
                });
                
                let firstDayOfWeek = firstDay.getDay();
                firstDayOfWeek = firstDayOfWeek === 0 ? 6 : firstDayOfWeek - 1;
                
                for (let i = 0; i < firstDayOfWeek; i++) {
                    html += `<div class="calendar-day empty"></div>`;
                }
                
                for (let day = 1; day <= lastDay.getDate(); day++) {
                    const currentDate = new Date(monthData.year, monthData.month, day);
                    const dateStr = `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
                    const value = monthData.days[dateStr] || 0;
                    const pct = monthData.total > 0 ? (value / monthData.total) * 100 : 0;
                    
                    const color = value > 0 ? getColor(value, minVal, maxVal) : '#f7fafc';
                    const textColor = getTextColor(color);
                    
                    html += `
                        <div class="calendar-day" style="background-color: ${color}; color: ${textColor};">
                            <div class="day-number">${day}</div>
                            <div class="day-value">${value > 0 ? formatCurrency(value) : '-'}</div>
                            ${value > 0 ? `<div class="day-pct">${pct.toFixed(1)}%</div>` : ''}
                        </div>
                    `;
                }
                
                html += `</div></div>`;
            });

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
                <div class="legend-item">
                    <div class="legend-color" style="background: #f7fafc; border: 1px solid #e2e8f0;"></div>
                    <span>Sin Datos</span>
                </div>
            </div>
        `;

        document.getElementById('calendarContainer').innerHTML = html;
    }

    function createHeatmapChart(data) {
        const daysOfWeek = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
        const weeks = data.map(week => `Semana ${week.weekNumber}`);
        const allValues = data.flatMap(w => Object.values(w.days));
        const minSales = allValues.length ? Math.min(...allValues) : 0;
        const maxSales = allValues.length ? Math.max(...allValues) : 1;

        const datasets = daysOfWeek.map((day, dayIndex) => {
            return {
                label: day,
                data: data.map(week => {
                    const targetDayIndex = dayIndex === 6 ? 0 : dayIndex + 1;
                    const dayData = Object.entries(week.days).find(([date]) => {
                        // ✅ Usar parseLocalDate para comparar correctamente
                        return parseLocalDate(date).getDay() === targetDayIndex;
                    });
                    return dayData ? dayData[1] : 0;
                }),
                backgroundColor: data.map(week => {
                    const targetDayIndex = dayIndex === 6 ? 0 : dayIndex + 1;
                    const dayData = Object.entries(week.days).find(([date]) => {
                        return parseLocalDate(date).getDay() === targetDayIndex;
                    });
                    const value = dayData ? dayData[1] : 0;
                    return getColor(value, minSales, maxSales);
                }),
                borderColor: 'rgba(255,255,255,0.7)',
                borderWidth: 2,
                borderRadius: 6,
                barPercentage: 0.9,
                categoryPercentage: 0.9
            };
        });

        const ctx = document.getElementById('salesChart').getContext('2d');
        if (chartInstance) chartInstance.destroy();

        chartInstance = new Chart(ctx, {
            type: 'bar',
            data: { labels: weeks, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                indexAxis: 'x',
                scales: {
                    x: {
                        stacked: false,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        title: { display: true, text: 'Semana del Año', font: { size: 14, weight: 'bold' } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        title: { display: true, text: 'Ventas (PEN)', font: { size: 14, weight: 'bold' } },
                        ticks: { callback: v => formatCurrency(v) }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { font: { size: 12, weight: '600' }, padding: 20 }
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`
                        }
                    }
                }
            }
        });

        document.getElementById('chartContainer').style.display = 'block';
    }

    // === CARGA DE DATOS ===

    async function loadData() {
        const startDateInput = document.getElementById('startDate');
        const endDateInput = document.getElementById('endDate');
        const serverSelect = document.getElementById('serverSelect').value.trim();

        const startDate = startDateInput.value;
        const endDate = endDateInput.value;

        if (!startDate || !endDate) {
            alert('Por favor seleccione ambas fechas.');
            return;
        }
        if (new Date(startDate) > new Date(endDate)) {
            alert('La fecha de inicio no puede ser mayor que la fecha de fin.');
            return;
        }
        if (!serverSelect) {
            alert('Por favor seleccione un servidor.');
            return;
        }

        const serverIp = serverIpMap[serverSelect];
        if (!serverIp) {
            alert('Servidor no reconocido. Por favor elija una opción válida.');
            return;
        }

        document.getElementById('stats').style.display = 'none';
        document.getElementById('chartContainer').style.display = 'none';
        document.getElementById('calendarContainer').innerHTML = '<div class="loading">Cargando datos</div>';

        try {
            const response = await fetch(`exportarpordiass.php?start=${encodeURIComponent(startDate)}&end=${encodeURIComponent(endDate)}&Poolsip=${encodeURIComponent(serverIp)}`);
            if (!response.ok) throw new Error('Error en la solicitud: ' + response.status);

            const data = await response.json();
            if (data.error) throw new Error(data.error);

            createStats(data);
            createHeatmapChart(data);
            createMonthlyCalendar(data, startDate, endDate);

        } catch (error) {
            document.getElementById('calendarContainer').innerHTML =
                `<div class="error">Error: ${error.message}</div>`;
        }
    }

    function generateMockData(startDate, endDate) {
        const start = new Date(startDate);
        const end = new Date(endDate);
        const data = [];
        let currentDate = new Date(start);
        let weekNumber = getWeekNumber(currentDate);
        let weekData = { weekNumber, total: 0, days: {} };

        while (currentDate <= end) {
            const currentWeek = getWeekNumber(currentDate);
            if (currentWeek !== weekNumber) {
                if (Object.keys(weekData.days).length > 0) {
                    data.push(weekData);
                }
                weekNumber = currentWeek;
                weekData = { weekNumber, total: 0, days: {} };
            }

            const dateStr = currentDate.toISOString().split('T')[0];
            const sales = Math.floor(Math.random() * 15000) + 2000;
            weekData.days[dateStr] = sales;
            weekData.total += sales;
            currentDate.setDate(currentDate.getDate() + 1);
        }

        if (Object.keys(weekData.days).length > 0) {
            data.push(weekData);
        }
        return data;
    }

    function getWeekNumber(d) {
        d = new Date(Date.UTC(d.getFullYear(), d.getMonth(), d.getDate()));
        d.setUTCDate(d.getUTCDate() + 4 - (d.getUTCDay() || 7));
        const yearStart = new Date(Date.UTC(d.getUTCFullYear(), 0, 1));
        return Math.ceil((((d - yearStart) / 86400000) + 1) / 7);
    }

    function exportTo(format) {
        const serverName = document.getElementById('serverSelect').value.trim();
        const start = document.getElementById('startDate').value;
        const end = document.getElementById('endDate').value;

        if (!serverName || !serverIpMap[serverName] || !start || !end) {
            alert('Complete todos los campos.');
            return;
        }

        const serverIp = serverIpMap[serverName];
        const url = `exportarpordiass.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&Poolsip=${encodeURIComponent(serverIp)}&sede=${encodeURIComponent(serverName)}&format=${encodeURIComponent(format)}`;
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

    window.onload = function() {
        const today = new Date();
        const startDate = new Date();
        startDate.setDate(today.getDate() - 30);
        document.getElementById('startDate').valueAsDate = startDate;
        document.getElementById('endDate').valueAsDate = today;
    };
</script>
    
    
</body>
</html>