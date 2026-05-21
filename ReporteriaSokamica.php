<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Dashboard de Ventas - Análisis Avanzado 24/7</title>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
        <!-- Agregar en el <head> del HTML, después de Chart.js -->
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>        

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600;700&display=swap" rel="stylesheet">
        <style>
            /* ============================================
            VARIABLES Y RESET
            ============================================ */
            :root {
                --primary: #6366F1;
                --primary-dark: #4F46E5;
                --primary-light: #818CF8;
                --secondary: #EC4899;
                --accent: #10B981;
                --warning: #F59E0B;
                --danger: #EF4444;
                
                --bg-main: #F8FAFC;
                --bg-card: #FFFFFF;
                --bg-elevated: #F1F5F9;
                --bg-input: #F8FAFC;
                
                --text-primary: #0F172A;
                --text-secondary: #334155;
                --text-muted: #64748B;
                
                --border: #E2E8F0;
                --border-light: #CBD5E1;
                
                --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
                --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
                --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
                --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.15);
                --shadow-glow: 0 0 20px rgba(99, 102, 241, 0.2);
                
                --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                --radius-sm: 8px;
                --radius-md: 12px;
                --radius-lg: 16px;
                --radius-xl: 24px;
            }
            
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
            }
            
            body {
                font-family: 'Inter', sans-serif;
                background: var(--bg-main);
                color: var(--text-primary);
                line-height: 1.6;
                min-height: 100vh;
                padding: 20px;
                overflow-x: hidden;
            }
            
            .container {
                max-width: 1920px;
                margin: 0 auto;
            }
            
            /* ============================================
            HEADER
            ============================================ */
            .header {
                text-align: center;
                padding: 40px 20px;
                margin-bottom: 40px;
                position: relative;
            }
            
            .header::before {
                content: '';
                position: absolute;
                top: 0;
                left: 50%;
                transform: translateX(-50%);
                width: 100px;
                height: 4px;
                background: linear-gradient(90deg, var(--primary), var(--secondary));
                border-radius: 2px;
            }
            
            .header h1 {
                font-size: 3rem;
                font-weight: 800;
                margin-bottom: 12px;
                background: linear-gradient(135deg, var(--primary-light), var(--secondary));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                letter-spacing: -1px;
            }
            
            .header p {
                font-family: 'JetBrains Mono', monospace;
                font-size: 0.9rem;
                font-weight: 600;
                color: var(--text-muted);
                letter-spacing: 1px;
                text-transform: uppercase;
            }
        /* ============================================
OCULTAR SECCIONES NO DESEADAS EN VISTA PROYECTADA
============================================ */
body.view-projected #fullBarChart,
body.view-projected #fullBarChart + .chart-header,
body.view-projected #fullPieChart,
body.view-projected #fullPieChart + .chart-header {
    display: none !important;
}

/* Ocultar contenedores padres si están vacíos */
body.view-projected .chart-card:nth-child(2),
body.view-projected .chart-card:nth-child(3) {
    display: none !important;
}    

            /* ============================================
HEATMAP INTERNO EN CALENDARIO DÍA
============================================ */
/* ============================================
HEATMAP INTERNO EN CALENDARIO DÍA/HORA
============================================ */

.cell-header {
    display: flex;
    justify-content: space-evenly;
    width: 100%;
    margin-bottom: 6px;
    /* text-align: center; */
    align-items: center;
}


.cell-peak-badge {
    font-size: 0.7rem;
    animation: pulse 2s infinite;
}

.cell-heatmap-mini {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 2px;
    height: 36px;
    margin: 4px 0;
    padding: 0 2px;
}

.heatmap-bars-container {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    width: 100%;
    gap: 2px;
}

.heatmap-bar-wrapper {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 2px;
    flex: 1;
}

.heatmap-bar {
    width: 100%;
    min-width: 4px;
    border-radius: 2px 2px 0 0;
    transition: height 0.3s ease;
}

.heatmap-bar.bar-empty {
    background: rgba(255, 255, 255, 0.2);
}

.heatmap-bar.bar-low {
    background: rgba(16, 185, 129, 0.7);
}

.heatmap-bar.bar-medium {
    background: rgba(245, 158, 11, 0.8);
}

.heatmap-bar.bar-high {
    background: rgba(249, 115, 22, 0.9);
}

.heatmap-bar.bar-peak {
    background: rgba(239, 68, 68, 1);
    box-shadow: 0 0 8px rgba(239, 68, 68, 0.6);
}

.heatmap-label-mini {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.5rem;
    font-weight: 600;
    color: inherit;
    opacity: 0.9;
}

.cell-total {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 800;
    text-align: center;
    margin-top: 4px;
    padding-top: 4px;
    border-top: 1px solid rgba(255, 255, 255, 0.3);
}

.intensity-low .cell-total,
.intensity-medium .cell-total,
.intensity-high .cell-total,
.intensity-peak .cell-total {
    color: #FFFFFF !important;
    border-color: rgba(255, 255, 255, 0.4) !important;
}

.intensity-low .heatmap-label-mini,
.intensity-medium .heatmap-label-mini,
.intensity-high .heatmap-label-mini,
.intensity-peak .heatmap-label-mini {
    color: #FFFFFF !important;
    opacity: 0.95;
}

.calendar-cell:hover .cell-heatmap-mini {
    transform: scale(1.05);
}

@media (max-width: 768px) {
    .heatmap-bars-container {
        gap: 1px;
    }
    .heatmap-label-mini {
        font-size: 0.45rem;
    }
    .cell-total {
        font-size: 0.65rem;
    }
}

            /* ============================================
            VIEW SELECTOR
            ============================================ */
            .view-selector {
                display: flex;
                justify-content: center;
                gap: 12px;
                margin-bottom: 40px;
                flex-wrap: wrap;
            }
            
            .view-btn {
                padding: 14px 32px;
                background: var(--bg-card);
                border: 2px solid var(--border);
                color: var(--text-secondary);
                font-family: 'JetBrains Mono', monospace;
                font-weight: 700;
                font-size: 0.85rem;
                cursor: pointer;
                transition: var(--transition);
                border-radius: var(--radius-md);
                letter-spacing: 0.5px;
                text-transform: uppercase;
                position: relative;
                overflow: hidden;
            }
            
            .view-btn::before {
                content: '';
                position: absolute;
                top: 0;
                left: -100%;
                width: 100%;
                height: 100%;
                background: linear-gradient(90deg, transparent, rgba(99, 102, 241, 0.1), transparent);
                transition: left 0.5s;
            }
            
            .view-btn:hover::before {
                left: 100%;
            }
            
            .view-btn .icon {
                display: inline-block;
                margin-right: 8px;
                font-size: 1.1rem;
            }
            
            .view-btn:hover {
                border-color: var(--primary);
                color: var(--primary-light);
                transform: translateY(-2px);
                box-shadow: var(--shadow-md);
            }
            
            .view-btn.active {
                background: linear-gradient(135deg, var(--primary), var(--primary-dark));
                border-color: var(--primary);
                color: #FFFFFF;
                box-shadow: var(--shadow-glow);
            }
            
            /* ============================================
            CONTROLES
            ============================================ */
            .controls {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
                gap: 20px;
                padding: 30px;
                background: var(--bg-card);
                border-radius: var(--radius-xl);
                margin-bottom: 40px;
                box-shadow: var(--shadow-lg);
                border: 1px solid var(--border);
                align-items: end;
            }
            
            .control-group {
                display: flex;
                flex-direction: column;
                gap: 8px;
            }
            
            .control-group label {
                font-family: 'JetBrains Mono', monospace;
                font-weight: 700;
                font-size: 0.75rem;
                color: var(--text-secondary);
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .control-group input,
            .control-group select {
                padding: 14px 16px;
                background: var(--bg-input);
                border: 2px solid var(--border);
                border-radius: var(--radius-md);
                color: var(--text-primary);
                font-family: 'Inter', sans-serif;
                font-size: 0.95rem;
                font-weight: 500;
                transition: var(--transition);
            }
            
            .control-group input:focus,
            .control-group select:focus {
                outline: none;
                border-color: var(--primary);
                box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.1);
                background: var(--bg-elevated);
            }
            
            .btn-primary {
                padding: 14px 40px;
                background: linear-gradient(135deg, var(--primary), var(--primary-dark));
                color: #FFFFFF;
                border: none;
                border-radius: var(--radius-md);
                font-family: 'JetBrains Mono', monospace;
                font-weight: 700;
                font-size: 0.9rem;
                cursor: pointer;
                transition: var(--transition);
                text-transform: uppercase;
                letter-spacing: 1px;
                box-shadow: var(--shadow-md);
                grid-column: -1;
            }
            
            .btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: var(--shadow-glow);
            }
            
            .btn-primary:active {
                transform: translateY(0);
            }
            
            /* ============================================
            KPI CARDS
            ============================================ */
            .stats-grid {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
                gap: 20px;
                margin-bottom: 40px;
            }
            
            .stat-card {
                padding: 28px;
                border-radius: var(--radius-lg);
                position: relative;
                overflow: hidden;
                transition: var(--transition);
                box-shadow: var(--shadow-md);
                border: 1px solid var(--border);
                background: var(--bg-card);
            }
            
            .stat-card::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 4px;
                background: linear-gradient(90deg, var(--primary), var(--secondary));
            }
            
            .stat-card:hover {
                transform: translateY(-4px);
                box-shadow: var(--shadow-xl);
                border-color: var(--primary);
            }
            
            .stat-icon {
                position: absolute;
                top: 20px;
                right: 20px;
                font-size: 2.5rem;
                opacity: 0.1;
            }
            
            .stat-label {
                font-family: 'JetBrains Mono', monospace;
                font-size: 0.75rem;
                font-weight: 700;
                color: var(--text-muted);
                margin-bottom: 10px;
                text-transform: uppercase;
                letter-spacing: 1px;
            }
            
            .stat-value {
                font-size: 2.5rem;
                font-weight: 800;
                background: linear-gradient(135deg, var(--primary-light), var(--secondary));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                margin-bottom: 8px;
                letter-spacing: -1px;
            }
            
            .stat-detail {
                font-size: 0.85rem;
                font-weight: 500;
                color: var(--text-secondary);
            }
            
            /* ============================================
            GRÁFICOS
            ============================================ */
            .charts-section {
                margin-bottom: 40px;
            }
            
            .chart-card {
                background: var(--bg-card);
                border-radius: var(--radius-xl);
                padding: 30px;
                box-shadow: var(--shadow-lg);
                border: 1px solid var(--border);
                margin-bottom: 30px;
            }
            
            .chart-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 25px;
                padding-bottom: 15px;
                border-bottom: 2px solid var(--border);
            }
            
            .chart-title {
                font-size: 1.4rem;
                font-weight: 700;
                background: linear-gradient(135deg, var(--primary-light), var(--secondary));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                letter-spacing: -0.5px;
            }
            
            .chart-badge {
                font-family: 'JetBrains Mono', monospace;
                font-size: 0.7rem;
                font-weight: 700;
                padding: 6px 14px;
                background: var(--bg-elevated);
                border-radius: var(--radius-sm);
                color: var(--text-secondary);
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .chart-scroll-wrapper {
                overflow-x: auto;
                overflow-y: hidden;
                max-width: 100%;
                padding-bottom: 15px;
                scrollbar-width: thin;
                scrollbar-color: var(--primary) var(--bg-elevated);
                border-radius: var(--radius-md);
            }
            
            .chart-scroll-wrapper::-webkit-scrollbar {
                height: 10px;
            }
            
            .chart-scroll-wrapper::-webkit-scrollbar-track {
                background: var(--bg-elevated);
                border-radius: var(--radius-sm);
            }
            
            .chart-scroll-wrapper::-webkit-scrollbar-thumb {
                background: linear-gradient(90deg, var(--primary), var(--secondary));
                border-radius: var(--radius-sm);
            }
            
            .chart-scroll-wrapper::-webkit-scrollbar-thumb:hover {
                background: linear-gradient(90deg, var(--primary-dark), var(--secondary));
            }
            
            .chart-container {
                position: relative;
                height: 400px;
                width: 100%;
            }
            
            .chart-container.large {
                height: 500px;
            }
            
            .chart-container.full-width {
                min-width: 100%;
            }
            
            #fullBarChart {
                min-width: 1200px;
                height: 600px !important;
            }
            
            /* ============================================
            GRID DE ITEMS (Para vista de torta completa)
            ============================================ */
            .items-grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
                gap: 16px;
                max-height: 600px;
                overflow-y: auto;
                padding: 10px;
                scrollbar-width: thin;
                scrollbar-color: var(--primary) var(--bg-elevated);
            }
            
            .items-grid::-webkit-scrollbar {
                width: 10px;
            }
            
            .items-grid::-webkit-scrollbar-track {
                background: var(--bg-elevated);
                border-radius: var(--radius-sm);
            }
            
            .items-grid::-webkit-scrollbar-thumb {
                background: linear-gradient(135deg, var(--primary), var(--secondary));
                border-radius: var(--radius-sm);
            }
            
            .item-card {
                background: var(--bg-elevated);
                border-radius: var(--radius-md);
                padding: 20px;
                border: 1px solid var(--border);
                transition: var(--transition);
            }
            
            .item-card:hover {
                transform: translateY(-2px);
                box-shadow: var(--shadow-md);
                border-color: var(--primary);
            }
            
            .item-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 12px;
            }
            
            .item-label {
                font-family: 'JetBrains Mono', monospace;
                font-weight: 600;
                font-size: 0.85rem;
                color: var(--text-primary);
            }
            
            .item-value {
                font-weight: 800;
                font-size: 1rem;
                color: var(--primary-light);
            }
            
            .item-bar {
                height: 8px;
                background: var(--bg-input);
                border-radius: var(--radius-sm);
                overflow: hidden;
                margin-bottom: 8px;
            }
            
            .item-fill {
                height: 100%;
                border-radius: var(--radius-sm);
                transition: width 0.6s ease;
            }
            
            .item-percent {
                font-family: 'JetBrains Mono', monospace;
                font-weight: 600;
                font-size: 0.7rem;
                color: var(--text-muted);
                text-align: right;
            }
            
            /* ============================================
            TABLA DE RANKING
            ============================================ */
            .ranking-section {
                background: var(--bg-card);
                border-radius: var(--radius-xl);
                padding: 30px;
                margin-bottom: 40px;
                box-shadow: var(--shadow-lg);
                border: 1px solid var(--border);
            }
            
            .ranking-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 25px;
                padding-bottom: 15px;
                border-bottom: 2px solid var(--border);
            }
            
            .ranking-title {
                font-size: 1.6rem;
                font-weight: 700;
                background: linear-gradient(135deg, var(--primary-light), var(--secondary));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                letter-spacing: -0.5px;
            }
            
            .ranking-table-wrapper {
                overflow-x: auto;
                border-radius: var(--radius-md);
            }
            
            .ranking-table {
                width: 100%;
                border-collapse: collapse;
            }
            
            .ranking-table thead {
                background: linear-gradient(135deg, var(--primary), var(--primary-dark));
                position: sticky;
                top: 0;
                z-index: 10;
            }
            
            .ranking-table th {
                padding: 16px 20px;
                text-align: left;
                font-family: 'JetBrains Mono', monospace;
                font-weight: 700;
                font-size: 0.75rem;
                text-transform: uppercase;
                letter-spacing: 1px;
                color: #FFFFFF;
            }
            
            .ranking-table tbody tr {
                border-bottom: 1px solid var(--border);
                transition: var(--transition);
            }
            
            .ranking-table tbody tr:hover {
                background: var(--bg-elevated);
            }
            
            .ranking-table td {
                padding: 16px 20px;
                font-weight: 500;
                font-size: 0.95rem;
                color: var(--text-primary);
            }
            
            .ranking-table .rank {
                font-weight: 900;
                font-size: 1.3rem;
                background: linear-gradient(135deg, var(--primary-light), var(--secondary));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                text-align: center;
                width: 80px;
            }
            
            .ranking-table .amount {
                font-family: 'JetBrains Mono', monospace;
                font-weight: 700;
                color: var(--accent);
                font-size: 1rem;
            }
            
            .ranking-table .top-1 {
                background: linear-gradient(135deg, rgba(255, 215, 0, 0.1), transparent);
            }
            
            .ranking-table .top-2 {
                background: linear-gradient(135deg, rgba(192, 192, 192, 0.1), transparent);
            }
            
            .ranking-table .top-3 {
                background: linear-gradient(135deg, rgba(205, 127, 50, 0.1), transparent);
            }
            
            /* ============================================
            CALENDARIOS (Solo vista Día - 2 columnas)
            ============================================ */
            .months-container {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
                margin-bottom: 40px;
                max-height: 1000px;
                overflow-y: auto;
                padding: 20px;
                background: var(--bg-main);
                border-radius: var(--radius-xl);
                scrollbar-width: thin;
                scrollbar-color: var(--primary) var(--bg-card);
            }
            
            .months-container::-webkit-scrollbar {
                width: 10px;
            }
            
            .months-container::-webkit-scrollbar-track {
                background: var(--bg-card);
                border-radius: var(--radius-sm);
            }
            
            .months-container::-webkit-scrollbar-thumb {
                background: linear-gradient(135deg, var(--primary), var(--secondary));
                border-radius: var(--radius-sm);
            }
            
            .month-calendar {
                background: var(--bg-card);
                border-radius: var(--radius-lg);
                padding: 25px;
                box-shadow: var(--shadow-md);
                   border: 1px solid #2f49d1;
            }
            
            .month-calendar.no-data {
                opacity: 0.6;
                   border: 1px solid #2f49d1;
            }
            
            .month-header {
                font-weight: 800;
                font-size: 1.3rem;
                background: linear-gradient(135deg, var(--primary-light), var(--secondary));
                -webkit-background-clip: text;
                -webkit-text-fill-color: transparent;
                background-clip: text;
                margin-bottom: 20px;
                text-align: center;
                letter-spacing: -0.5px;
                display: flex;
                justify-content: center;
                align-items: center;
                gap: 10px;
            }
            
            .badge-empty {
                font-size: 0.65rem;
                padding: 4px 10px;
                background: var(--bg-elevated);
                border-radius: var(--radius-sm);
                color: var(--text-muted);
                font-weight: 600;
                font-family: 'JetBrains Mono', monospace;
            }
            
            .calendar-grid {
                display: grid;
                grid-template-columns: repeat(7, 1fr);
                gap: 6px;
            }
            
            .calendar-day-header {
                text-align: center;
                font-family: 'JetBrains Mono', monospace;
                font-weight: 700;
                font-size: 0.65rem;
                color: var(--text-muted);
                padding: 8px;
                background: var(--bg-elevated);
                border-radius: var(--radius-sm);
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }
            
            .calendar-cell {
                aspect-ratio: 1;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                border-radius: var(--radius-md);
                padding: 6px;
                transition: var(--transition);
                cursor: pointer;
                position: relative;
                min-height: 70px;
                border: 1px solid var(--border);
                background: var(--bg-elevated);
            }
            
            .calendar-cell:hover {
                transform: scale(1.08);
                z-index: 10;
                box-shadow: var(--shadow-xl);
            }
            
            .calendar-cell.empty {
                background: transparent;
                border-color: transparent;
                cursor: default;
                opacity: 0.3;
            }
            
            .calendar-cell.empty:hover {
                transform: none;
                box-shadow: none;
            }
            
            .cell-day {
                font-size: 1.1rem;
                font-weight: 800;
                margin-bottom: 4px;
                color: var(--text-primary);
            }
            
            .cell-value {
                font-family: 'JetBrains Mono', monospace;
                font-size: 0.65rem;
                font-weight: 600;
                text-align: center;
                color: var(--text-secondary);
            }
            
            .cell-peak-indicator {
                position: absolute;
                top: 4px;
                right: 4px;
                width: 8px;
                height: 8px;
                background: var(--danger);
                border-radius: 50%;
                box-shadow: 0 0 10px var(--danger);
                animation: pulse 2s infinite;
            }
            
            @keyframes pulse {
                0%, 100% {
                    transform: scale(1);
                    opacity: 1;
                }
                50% {
                    transform: scale(1.2);
                    opacity: 0.7;
                }
            }
            
            .intensity-low {
                background: linear-gradient(135deg, #10B981, #059669);
                border-color: #10B981;
                 border-radius: 6px;
            }
            
            .intensity-medium {
                background: linear-gradient(135deg, #F59E0B, #D97706);
                border-color: #F59E0B;
                border-radius: 6px;
            }
            
            .intensity-high {
                background: linear-gradient(135deg, #F97316, #EA580C);
                border-color: #F97316;
                 border-radius: 6px;
            }
            
            .intensity-peak {
                background: linear-gradient(135deg, #EF4444, #DC2626);
                border-color: #EF4444;
                box-shadow: var(--shadow-glow);
                 border-radius: 6px;
            }
            
            .intensity-peak .cell-day,
            .intensity-peak .cell-value {
                color: #FFFFFF !important;
            }
            
            /* ============================================
            MAPAS DE CALOR (Mes y Año)
            ============================================ */
            .heatmaps-container {
                margin-bottom: 40px;
            }
            
            .heatmap-section {
                background: var(--bg-card);
                border-radius: var(--radius-xl);
                padding: 30px;
                box-shadow: var(--shadow-lg);
                border: 1px solid var(--border);
                margin-bottom: 30px;
            }
            
            .heatmap-grid {
                display: grid;
                gap: 12px;
                margin-top: 20px;
            }
            
            /* Grid para meses (4 columnas x 3 filas = 12 meses) */
            #monthHeatmapGrid {
                grid-template-columns: repeat(4, 1fr);
            }
            
            /* Grid para años (flexible) */
            #yearHeatmapGrid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }
            
            .heatmap-cell {
                aspect-ratio: 1.5;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                border-radius: var(--radius-md);
                padding: 16px;
                transition: var(--transition);
                cursor: pointer;
                position: relative;
                border: 2px solid var(--border);
                background: var(--bg-elevated);
            }
            
            .heatmap-cell:hover {
                transform: scale(1.05);
                z-index: 10;
                box-shadow: var(--shadow-xl);
            }
            
            .heatmap-cell.empty {
                opacity: 0.4;
                border-style: dashed;
                cursor: default;
            }
            
            .heatmap-cell.empty:hover {
                transform: none;
                box-shadow: none;
            }
            
            .heatmap-label {
                font-family: 'JetBrains Mono', monospace;
                font-size: 0.8rem;
                font-weight: 700;
                margin-bottom: 8px;
                color: var(--text-primary);
                text-transform: uppercase;
            }
            
            .heatmap-value {
                font-size: 1.3rem;
                font-weight: 800;
                color: var(--text-primary);
            }
            
            .heatmap-detail {
                font-family: 'JetBrains Mono', monospace;
                font-size: 0.65rem;
                font-weight: 600;
                color: var(--text-muted);
                margin-top: 4px;
            }
            
            .heatmap-peak-indicator {
                position: absolute;
                top: 8px;
                right: 8px;
                width: 10px;
                height: 10px;
                background: var(--danger);
                border-radius: 50%;
                box-shadow: 0 0 12px var(--danger);
                animation: pulse 2s infinite;
            }
            
            /* Intensidades para mapas de calor */
            .heatmap-intensity-very-low {
                background: linear-gradient(135deg, #DBEAFE, #BFDBFE);
                border-color: #93C5FD;
            }
            
            .heatmap-intensity-low {
                background: linear-gradient(135deg, #D1FAE5, #A7F3D0);
                border-color: #6EE7B7;
            }
            
            .heatmap-intensity-medium {
                background: linear-gradient(135deg, #FEF3C7, #FDE68A);
                border-color: #FCD34D;
            }
            
            .heatmap-intensity-high {
                background: linear-gradient(135deg, #FED7AA, #FDBA74);
                border-color: #FB923C;
            }
            
            .heatmap-intensity-very-high {
                background: linear-gradient(135deg, #FECACA, #FCA5A5);
                border-color: #F87171;
            }
            
            .heatmap-intensity-peak {
                background: linear-gradient(135deg, #EF4444, #DC2626);
                border-color: #B91C1C;
                box-shadow: var(--shadow-glow);
            }
            
            .heatmap-intensity-peak .heatmap-label,
            .heatmap-intensity-peak .heatmap-value,
            .heatmap-intensity-peak .heatmap-detail {
                color: #FFFFFF !important;
            }
            
            /* ============================================
            ESTADOS
            ============================================ */
            .loading, .error, .empty-state {
                text-align: center;
                padding: 60px 20px;
                font-family: 'JetBrains Mono', monospace;
                font-size: 1.1rem;
                font-weight: 600;
            }
            
            .loading {
                color: var(--primary-light);
            }
            
            .error {
                color: var(--danger);
            }
            
            .empty-state {
                color: var(--text-muted);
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
            
            .hidden {
                display: none !important;
            }
            
            .animate-in {
                animation: fadeInUp 0.5s ease forwards;
            }
            
            @keyframes fadeInUp {
                from {
                    opacity: 0;
                    transform: translateY(20px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }
            
            /* ============================================
            RESPONSIVE
            ============================================ */
            @media (max-width: 1200px) {
                .months-container {
                    grid-template-columns: 1fr;
                }
                
                #monthHeatmapGrid {
                    grid-template-columns: repeat(3, 1fr);
                }
                
                #fullBarChart {
                    min-width: 900px;
                    height: 500px !important;
                }
            }
            
            @media (max-width: 768px) {
                .header h1 {
                    font-size: 2rem;
                }
                
                .view-selector {
                    flex-direction: column;
                }
                
                .controls {
                    grid-template-columns: 1fr;
                }
                
                .stats-grid {
                    grid-template-columns: 1fr;
                }
                
                .months-container {
                    grid-template-columns: 1fr;
                }
                
                #monthHeatmapGrid {
                    grid-template-columns: repeat(2, 1fr);
                }
                
                #yearHeatmapGrid {
                    grid-template-columns: repeat(2, 1fr);
                }
                
                .items-grid {
                    grid-template-columns: 1fr;
                }
                
                #fullBarChart {
                    min-width: 600px;
                    height: 400px !important;
                }
            }
            
            /* ============================================
MODAL DE PROYECCIÓN
============================================ */
.modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(15, 23, 42, 0.85);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(8px);
    animation: fadeIn 0.3s ease;
}

.modal.hidden {
    display: none;
}

.modal-content {
    background: var(--bg-card);
    border-radius: var(--radius-xl);
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: var(--shadow-xl);
    border: 1px solid var(--border);
    animation: slideUp 0.4s ease;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.modal-header {
    padding: 24px 30px;
    border-bottom: 2px solid var(--border);
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: sticky;
    top: 0;
    background: var(--bg-card);
    z-index: 10;
}

.modal-header h3 {
    font-size: 1.3rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-light), var(--secondary));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.modal-close {
    background: none;
    border: none;
    font-size: 2rem;
    color: var(--text-muted);
    cursor: pointer;
    transition: var(--transition);
    line-height: 1;
}

.modal-close:hover {
    color: var(--danger);
    transform: rotate(90deg);
}

.modal-body {
    padding: 30px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.modal-footer {
    padding: 20px 30px;
    border-top: 1px solid var(--border);
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    position: sticky;
    bottom: 0;
    background: var(--bg-card);
}

.btn-secondary {
    padding: 12px 28px;
    background: var(--bg-elevated);
    border: 2px solid var(--border);
    color: var(--text-secondary);
    font-family: 'JetBrains Mono', monospace;
    font-weight: 600;
    font-size: 0.85rem;
    cursor: pointer;
    transition: var(--transition);
    border-radius: var(--radius-md);
}

.btn-secondary:hover {
    border-color: var(--primary);
    color: var(--primary);
    background: var(--bg-input);
}

/* ============================================
KPIs DE PROYECCIÓN
============================================ */
.stat-card.projected {
    border-left: 4px solid var(--accent);
}

.stat-card.projected::before {
    background: linear-gradient(90deg, var(--accent), var(--warning));
}

.stat-value.projected {
    background: linear-gradient(135deg, var(--accent), var(--warning));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

.projection-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.75rem;
    font-weight: 600;
    padding: 4px 10px;
    border-radius: var(--radius-sm);
    margin-top: 8px;
}

.projection-indicator.optimistic {
    background: rgba(16, 185, 129, 0.15);
    color: var(--accent);
}

.projection-indicator.conservative {
    background: rgba(245, 158, 11, 0.15);
    color: var(--warning);
}

.projection-indicator.pessimistic {
    background: rgba(239, 68, 68, 0.15);
    color: var(--danger);
}

/* ============================================
GRÁFICOS DE PROYECCIÓN
============================================ */
.chart-card.projected {
    border: 2px solid var(--accent);
    position: relative;
}

.chart-card.projected::after {
    content: '🔮 PROYECTADO';
    position: absolute;
    top: -12px;
    right: 20px;
    background: var(--accent);
    color: white;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: var(--radius-sm);
    letter-spacing: 0.5px;
}

/* Barras de escalabilidad */
.scalability-bar {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid var(--border-light);
}

.scalability-bar:last-child {
    border-bottom: none;
}

.scalability-label {
    min-width: 100px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-secondary);
}

.scalability-track {
    flex: 1;
    height: 24px;
    background: var(--bg-elevated);
    border-radius: var(--radius-sm);
    overflow: hidden;
    position: relative;
}

.scalability-fill {
    height: 100%;
    border-radius: var(--radius-sm);
    transition: width 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
}

.scalability-fill.historical {
    background: linear-gradient(90deg, var(--primary), var(--primary-light));
}

.scalability-fill.projected {
    background: linear-gradient(90deg, var(--accent), var(--warning));
    border-left: 2px dashed var(--border);
}

.scalability-value {
    min-width: 90px;
    text-align: right;
    font-family: 'JetBrains Mono', monospace;
    font-weight: 700;
    font-size: 0.9rem;
}

/* Mapa de calor proyectado */
.heatmap-projected {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 10px;
    margin-top: 15px;
}

.heatmap-cell-projected {
    aspect-ratio: 1.2;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    border-radius: var(--radius-md);
    padding: 12px;
    transition: var(--transition);
    cursor: pointer;
    border: 2px solid var(--border);
    background: var(--bg-elevated);
    position: relative;
}

.heatmap-cell-projected:hover {
    transform: scale(1.05);
    box-shadow: var(--shadow-md);
    z-index: 5;
}

.heatmap-cell-projected.historical {
    border-color: var(--primary);
}

.heatmap-cell-projected.projected {
    border-color: var(--accent);
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(245, 158, 11, 0.1));
}

.heatmap-cell-projected .period-label {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 600;
    margin-bottom: 6px;
    color: var(--text-primary);
}

.heatmap-cell-projected .projected-value {
    font-size: 1.1rem;
    font-weight: 800;
    color: var(--accent);
}

.heatmap-cell-projected .variance {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.65rem;
    margin-top: 4px;
}

.variance.positive {
    color: var(--accent);
}

.variance.negative {
    color: var(--danger);
}

/* ============================================
RESPONSIVE MODAL
============================================ */
@media (max-width: 768px) {
    .modal-content {
        width: 95%;
        margin: 10px;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .control-group input,
    .control-group select {
        font-size: 0.9rem;
    }
}
            
  
/* Excepciones solo para iconos decorativos */
.stat-icon, .chart-badge, .badge-empty {
    color: var(--text-primary) !important;
    opacity: 0.9;
}

/* ============================================
KPIs DE ESCALABILIDAD AVANZADA
============================================ */
.scalability-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin: 20px 0;
}

.scalability-kpi-card {
    background: var(--bg-card);
    border: 2px solid var(--border);
    border-radius: var(--radius-md);
    padding: 20px;
    transition: var(--transition);
    position: relative;
    overflow: hidden;
}

.scalability-kpi-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: var(--primary);
}

.scalability-kpi-card:hover {
    border-color: var(--primary);
    transform: translateY(-2px);
    box-shadow: var(--shadow-md);
}

.scalability-kpi-label {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.7rem;
    font-weight: 700;
    color: var(--text-primary) !important;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 8px;
}

.scalability-kpi-value {
    font-size: 1.8rem;
    font-weight: 800;
    color: var(--text-primary) !important;
    margin-bottom: 4px;
    letter-spacing: -0.5px;
}

.scalability-kpi-detail {
    font-size: 0.8rem;
    font-weight: 500;
    color: var(--text-primary) !important;
    opacity: 0.85;
}

.scalability-trend {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.75rem;
    font-weight: 700;
    margin-top: 8px;
    color: var(--text-primary) !important;
}

.trend-up { color: #16A34A !important; }
.trend-down { color: #DC2626 !important; }
.trend-stable { color: #64748B !important; }

/* ============================================
BARRAS DE PROGRESO DE ESCALABILIDAD
============================================ */
.scalability-progress {
    margin: 15px 0;
}

.progress-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 8px;
}

.progress-label {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--text-primary) !important;
}

.progress-percent {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--text-primary) !important;
}

.progress-track {
    height: 12px;
    background: var(--bg-elevated);
    border-radius: var(--radius-sm);
    overflow: hidden;
    border: 1px solid var(--border);
}

.progress-fill {
    height: 100%;
    border-radius: var(--radius-sm);
    transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    background: linear-gradient(90deg, var(--primary), var(--primary-light));
    position: relative;
}

.progress-fill::after {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    animation: shimmer 2s infinite;
}

@keyframes shimmer {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(100%); }
}

/* ============================================
TABLA DE MÉTRICAS DE ESCALABILIDAD
============================================ */
.scalability-table {
    width: 100%;
    border-collapse: collapse;
    margin: 20px 0;
    font-size: 0.9rem;
}

.scalability-table th {
    background: var(--bg-elevated);
    padding: 14px 16px;
    text-align: left;
    font-family: 'JetBrains Mono', monospace;
    font-weight: 700;
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-primary) !important;
    border-bottom: 2px solid var(--border);
}

.scalability-table td {
    padding: 14px 16px;
    border-bottom: 1px solid var(--border-light);
    color: var(--text-primary) !important;
    font-weight: 500;
}

.scalability-table tr:hover {
    background: var(--bg-elevated);
}

.scalability-table .metric-name {
    font-weight: 600;
    color: var(--text-primary) !important;
}

.scalability-table .metric-value {
    font-family: 'JetBrains Mono', monospace;
    font-weight: 700;
    color: var(--text-primary) !important;
}

.scalability-table .metric-change {
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.8rem;
    font-weight: 600;
}

.metric-change.positive { color: #16A34A !important; }
.metric-change.negative { color: #DC2626 !important; }
.metric-change.neutral { color: #64748B !important; }

/* ============================================
GRÁFICO DE ESCALABILIDAD ACUMULADA
============================================ */
.scalability-chart-card {
    background: var(--bg-card);
    border-radius: var(--radius-xl);
    padding: 25px;
    margin: 20px 0;
    border: 2px solid var(--border);
    box-shadow: var(--shadow-md);
}

.scalability-chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid var(--border);
}

.scalability-chart-title {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary) !important;
}

.scalability-legend {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.legend-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-family: 'JetBrains Mono', monospace;
    font-size: 0.75rem;
    font-weight: 600;
    color: var(--text-primary) !important;
}

.legend-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid;
}

.legend-dot.actual { border-color: #6366F1; background: rgba(99, 102, 241, 0.2); }
.legend-dot.projected { border-color: #10B981; background: rgba(16, 185, 129, 0.2); }
.legend-dot.target { border-color: #F59E0B; background: rgba(245, 158, 11, 0.2); }

/* ============================================
AJUSTES PARA GRÁFICOS CHART.JS - TEXTO NEGRO
============================================ */
canvas {
    color: var(--text-primary) !important;
}

/* Forzar texto negro en tooltips y ejes de Chart.js */
.chartjs-tooltip, 
.chartjs-render-monitor,
canvas + div {
    color: var(--text-primary) !important;
}

/* ============================================
CORRECCIÓN DE GRADIENTES EN TEXTO
============================================ */
/* Eliminar gradientes de texto que causan colores no negros */
.stat-value,
.chart-title,
.ranking-title,
.month-header,
.header h1 {
    background: none !important;
    -webkit-background-clip: initial !important;
    -webkit-text-fill-color: var(--text-primary) !important;
    color: var(--text-primary) !important;
}

/* Mantener solo el borde decorativo */
.stat-card::before,
.header::before {
    background: linear-gradient(90deg, var(--primary), var(--secondary));
    opacity: 0.6;
}

/* ============================================
BOTONES CON TEXTO NEGRO
============================================ */
.view-btn,
.btn-primary,
.btn-secondary {
    color: var(--text-primary) !important;
}

.view-btn.active {
    background: var(--bg-elevated) !important;
    border-color: var(--primary) !important;
    color: var(--text-primary) !important;
    box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
}

.btn-primary {
    background: var(--bg-elevated) !important;
    border: 2px solid var(--primary) !important;
    color: var(--text-primary) !important;
    font-weight: 700;
}

.btn-primary:hover {
    background: var(--primary) !important;
    color: #FFFFFF !important;
}

/* ============================================
INPUTS Y SELECTS - TEXTO NEGRO
============================================ */
.control-group input,
.control-group select,
.control-group datalist {
    color: var(--text-primary) !important;
    background: var(--bg-input) !important;
}

.control-group input::placeholder,
.control-group select option {
    color: var(--text-primary) !important;
    opacity: 0.7;
}

/* ============================================
RESPONSIVE - MANTENER TEXTO NEGRO
============================================ */

@media (max-width: 768px) {
    * {
        color: var(--text-primary) !important;
    }
    
    .scalability-kpi-value {
        font-size: 1.5rem;
        color: var(--text-primary) !important;
    }
    
    .scalability-table {
        font-size: 0.85rem;
    }
    
    .scalability-table th,
    .scalability-table td {
        padding: 10px 12px;
        color: var(--text-primary) !important;
    }
}   
/* ============================================
AISLAMIENTO VISTA PROYECTADO
============================================ */
.view-btn[data-view="projected"].active ~ #monthsContainer,
.view-btn[data-view="projected"].active ~ #heatmapsContainer,
.view-btn[data-view="projected"].active ~ #scalabilitySection {
    display: none !important;
}

/* Evitar que estilos de intensidad afecten proyección */
#projectionModal .calendar-cell,
#projectionModal .heatmap-cell {
    all: unset;
    display: none;
}

/* Asegurar que gráficos de proyección no hereden estilos */
.chart-card.projected canvas {
    max-height: 600px !important;
}

/* Prevenir conflictos de scroll en vista proyectada */
body.view-projected .months-container,
body.view-projected .heatmaps-container {
    overflow: hidden !important;
    height: 0 !important;
    padding: 0 !important;
    margin: 0 !important;
}

/* Clase auxiliar para JS */
body.view-projected #monthsContainer,
body.view-projected #heatmapsContainer,
body.view-projected #scalabilitySection {
    display: none !important;
}



        </style>
    </head>
    <body>
        
        
        
        <div class="container">
            <!-- HEADER -->
            <header class="header">
                <h1>📊 Dashboard de Ventas 24/7</h1>
                <p>Análisis en Tiempo Real • Datos Completos • Monitoreo 24 Horas</p>
            </header>

            <!-- VIEW SELECTOR -->
            <!-- VIEW SELECTOR -->
<!-- VIEW SELECTOR -->
<div class="view-selector">
    <button class="view-btn active" data-view="day" onclick="setView('day')">
        <span class="icon">📅</span>Por Día
    </button>
    <!-- ✅ NUEVO: Vista por Hora -->
    <button class="view-btn" data-view="hour" onclick="setView('hour')">
        <span class="icon">⏰</span>Por Hora
    </button>
    <button class="view-btn" data-view="month" onclick="setView('month')">
        <span class="icon">🗓️</span>Por Mes
    </button>
    <button class="view-btn" data-view="year" onclick="setView('year')">
        <span class="icon">📊</span>Por Año
    </button>
 
</div>

            <!-- CONTROLES -->
            <div class="controls">
                <div class="control-group">
                    <label>Fecha Inicio</label>
                    <input type="date" id="startDate">
                </div>
                <div class="control-group">
                    <label>Fecha Fin</label>
                    <input type="date" id="endDate">
                </div>
                <div class="control-group">
                    <label>Servidor</label>
                    <input list="servers" id="serverSelect" placeholder="Seleccione servidor...">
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
                <button class="btn-primary" onclick="loadData()">🔍 Consultar</button>
            </div>

            <!-- KPI STATISTICS -->
            <div id="statsContainer" class="stats-grid hidden"></div>

            <!-- TABLA DE RANKING -->
            <section class="ranking-section hidden" id="rankingSection">
                <div class="ranking-header">
                    <h3 class="ranking-title" id="rankingTitle">🏆 Top 10 - Ranking de Ventas</h3>
                    <span class="chart-badge" id="rankingCount">10 registros</span>
                </div>
                <div class="ranking-table-wrapper">
                    <table class="ranking-table">
                        <thead>
                            <tr>
                                <th>Ranking</th>
                                <th id="rankingDateHeader">Fecha</th>
                                <th>Monto</th>
                            </tr>
                        </thead>
                        <tbody id="rankingBody"></tbody>
                    </table>
                </div>
            </section>

            <!-- SECCIÓN DE GRÁFICOS -->
            <div class="charts-section hidden" id="chartsSection">
                <!-- Gráfico de Línea (Tendencia Completa) -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">📈 Tendencia Temporal Completa</h3>
                        <span class="chart-badge" id="lineChartCount">0 períodos</span>
                    </div>
                    <div class="chart-container large">
                        <canvas id="lineChart"></canvas>
                    </div>
                </div>

                <!-- Gráfico de Barras Horizontal (Todos los períodos con scroll) -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">📊 Vista Completa - Todas las Barras</h3>
                        <span class="chart-badge" id="barChartCount">0 períodos</span>
                    </div>
                    <div class="chart-scroll-wrapper">
                        <canvas id="fullBarChart"></canvas>
                    </div>
                </div>

                <!-- Vista Completa - Todos los Períodos (Tarjetas con scroll) -->
                <div class="chart-card">
                    <div class="chart-header">
                        <h3 class="chart-title">🥧 Vista Completa - Todos los Períodos</h3>
                        <span class="chart-badge" id="pieChartCount">0 períodos</span>
                    </div>
                    <div class="items-grid" id="fullPieChart"></div>
                </div>
            </div>

            <!-- CALENDARIOS POR PERÍODO (Solo vista Día) -->
            <div id="monthsContainer" class="months-container hidden"></div>

            <!-- MAPAS DE CALOR (Mes y Año) -->
            <div id="heatmapsContainer" class="heatmaps-container hidden">
                <!-- Mapa de Calor por Meses -->
                <div class="heatmap-section" id="monthHeatmap">
                    <div class="chart-header">
                        <h3 class="chart-title">🔥 Mapa de Calor - Por Mes</h3>
                        <span class="chart-badge" id="monthHeatmapCount">0 meses</span>
                    </div>
                    <div class="heatmap-grid" id="monthHeatmapGrid"></div>
                </div>

                <!-- Mapa de Calor por Años -->
                <div class="heatmap-section" id="yearHeatmap">
                    <div class="chart-header">
                        <h3 class="chart-title">🔥 Mapa de Calor - Por Año</h3>
                        <span class="chart-badge" id="yearHeatmapCount">0 años</span>
                    </div>
                    <div class="heatmap-grid" id="yearHeatmapGrid"></div>
                </div>
            </div>
            
            
            <!-- Agregar antes de cerrar </body> -->
<div id="projectionModal" class="modal hidden">
    <div class="modal-content">
        <div class="modal-header">
            <h3>⚙️ Parámetros de Proyección</h3>
            <button class="modal-close" onclick="closeProjectionModal()">×</button>
        </div>
        
        <div class="modal-body">
            <!-- Configuración Base -->
            <div class="control-group">
                <label>📅 Rango de Proyección</label>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <input type="date" id="projStartDate" placeholder="Inicio">
                    <input type="date" id="projEndDate" placeholder="Fin">
                </div>
            </div>
            
            <!-- Parámetros de Crecimiento -->
            <div class="control-group">
                <label>📈 Tasa de Crecimiento Mensual (%)</label>
                <input type="number" id="growthRate" value="5" min="-50" max="200" step="0.5">
                <small style="color: var(--text-muted);">Aplicado compuestamente por período</small>
            </div>
            
            <!-- Margen de Rentabilidad -->
            <div class="control-group">
                <label>💰 Margen de Rentabilidad Esperado (%)</label>
                <input type="number" id="profitMargin" value="30" min="0" max="100" step="1">
            </div>
            
            <!-- Factor de Estacionalidad -->
            <div class="control-group">
                <label>🎯 Factor de Estacionalidad</label>
                <select id="seasonalityFactor">
                    <option value="1">Sin ajuste (1.0x)</option>
                    <option value="1.15">Alta temporada (+15%)</option>
                    <option value="0.85">Baja temporada (-15%)</option>
                    <option value="custom">Personalizado...</option>
                </select>
                <input type="number" id="customSeasonality" value="1" min="0.1" max="3" step="0.05" 
                       class="hidden" placeholder="Ej: 1.25 para +25%">
            </div>
            
            <!-- Servidor y Sede -->
            <div class="control-group">
                <label>🖥️ Servidor de Datos Base</label>
                <input list="servers" id="projServerSelect" placeholder="Seleccione servidor histórico...">
            </div>
            
            <div class="control-group">
                <label>🏢 Sede para Proyección</label>
                <input type="text" id="projSede" placeholder="Nombre de la sede" value="Proyección">
            </div>
            
            <!-- Método de Proyección -->
            <div class="control-group">
                <label>🔢 Método de Cálculo</label>
                <select id="projectionMethod">
                    <option value="linear">Crecimiento Lineal</option>
                    <option value="compound" selected>Crecimiento Compuesto</option>
                    <option value="moving_avg">Promedio Móvil Ponderado</option>
                    <option value="regression">Regresión Lineal</option>
                </select>
            </div><br><br>
            <!-- Dentro del modal de proyección, agregar después de "Método de Cálculo" -->
<div class="control-group">
    <label>📚 Años Históricos Base</label>
    <select id="historicalYears">
        <option value="2">2 años anteriores</option>
        <option value="3" selected>3 años anteriores</option>
       
    </select>
    <small style="color: var(--text-muted);">Más años = tendencia más estable</small>
</div><br>
            
        </div>
        
        <div class="modal-footer">
            <button class="btn-secondary" onclick="closeProjectionModal()">Cancelar</button>
            <button class="btn-primary" onclick="calculateProjection()">🔮 Calcular Proyección</button>
        </div>
    </div>
</div>
            
        <!-- Agregar DESPUÉS de <div id="statsContainer"> -->

<!-- SECCIÓN DE ESCALABILIDAD -->
<section id="scalabilitySection" class="hidden">
    <div class="chart-card">
        <div class="chart-header">
            <h3 class="chart-title" style="color: var(--text-primary) !important;">📈 Métricas de Escalabilidad</h3>
            <span class="chart-badge" id="scalabilityPeriod">0 períodos</span>
        </div>
        
        <!-- KPIs de Escalabilidad -->
        <div class="scalability-kpi-grid">
            <div class="scalability-kpi-card">
                <div class="scalability-kpi-label">Crecimiento Mensual</div>
                <div class="scalability-kpi-value" id="kpiGrowth">+0%</div>
                <div class="scalability-kpi-detail">vs. período anterior</div>
                <div class="scalability-trend trend-stable" id="trendGrowth">
                    <span>⏳</span> Calculando...
                </div>
            </div>
            
            <div class="scalability-kpi-card">
                <div class="scalability-kpi-label">Capacidad Utilizada</div>
                <div class="scalability-kpi-value" id="kpiCapacity">0%</div>
                <div class="scalability-kpi-detail">del límite operativo</div>
                <div class="scalability-trend trend-stable" id="trendCapacity">
                    <span>⏳</span> Analizando...
                </div>
            </div>
            
            <div class="scalability-kpi-card">
                <div class="scalability-kpi-label">Eficiencia Operativa</div>
                <div class="scalability-kpi-value" id="kpiEfficiency">0%</div>
                <div class="scalability-kpi-detail">ratio ventas/recursos</div>
                <div class="scalability-trend trend-stable" id="trendEfficiency">
                    <span>⏳</span> Procesando...
                </div>
            </div>
            
            <div class="scalability-kpi-card">
                <div class="scalability-kpi-label">Proyección Q+1</div>
                <div class="scalability-kpi-value" id="kpiProjection">S/ 0</div>
                <div class="scalability-kpi-detail">estimado próximo trimestre</div>
                <div class="scalability-trend trend-stable" id="trendProjection">
                    <span>⏳</span> Proyectando...
                </div>
            </div>
        </div>
        
        <!-- Barras de Progreso -->
        <div class="scalability-progress">
            <div class="progress-header">
                <span class="progress-label">🎯 Cumplimiento de Objetivos</span>
                <span class="progress-percent" id="progressGoalPercent">0%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="progressGoal" style="width: 0%"></div>
            </div>
        </div>
        
        <div class="scalability-progress">
            <div class="progress-header">
                <span class="progress-label">📊 Crecimiento vs. Meta Anual</span>
                <span class="progress-percent" id="progressAnnualPercent">0%</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="progressAnnual" style="width: 0%; background: linear-gradient(90deg, #10B981, #059669);"></div>
            </div>
        </div>
        
        <div class="scalability-progress">
            <div class="progress-header">
                <span class="progress-label">⚡ Velocidad de Escalado</span>
                <span class="progress-percent" id="progressVelocity">0%/mes</span>
            </div>
            <div class="progress-track">
                <div class="progress-fill" id="progressVelocityBar" style="width: 0%; background: linear-gradient(90deg, #F59E0B, #D97706);"></div>
            </div>
        </div>
        
        <!-- Tabla de Métricas Detalladas -->
        <div style="margin-top: 30px; overflow-x: auto;">
            <table class="scalability-table">
                <thead>
                    <tr>
                        <th>Métrica</th>
                        <th>Actual</th>
                        <th>Anterior</th>
                        <th>Varianza</th>
                        <th>Tendencia</th>
                    </tr>
                </thead>
                <tbody id="scalabilityTableBody">
                    <!-- Se llena dinámicamente -->
                </tbody>
            </table>
        </div>
        
        <!-- Gráfico de Escalabilidad -->
        <div class="scalability-chart-card" style="margin-top: 30px;">
            <div class="scalability-chart-header">
                <h4 class="scalability-chart-title" style="color: var(--text-primary) !important;">🔭 Evolución de Escalabilidad</h4>
                <div class="scalability-legend">
                    <div class="legend-item">
                        <div class="legend-dot actual"></div>
                        <span style="color: var(--text-primary) !important;">Ventas Reales</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-dot projected"></div>
                        <span style="color: var(--text-primary) !important;">Proyección</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-dot target"></div>
                        <span style="color: var(--text-primary) !important;">Meta</span>
                    </div>
                </div>
            </div>
            <div class="chart-container">
                <canvas id="scalabilityChart"></canvas>
            </div>
        </div>
    </div>
</section>


        </div>
 
<script>
// ============================================
// CONFIGURACIÓN GLOBAL
// ============================================
let currentView = 'day';
let salesData = [];
let serverIP = '';
// ✅ Global scope - mantener solo aquí:
let scalabilityEvolutionChart = null;
let projectionData = [];
let projectionParams = {};

let chartInstances = {
    line: null,
    fullBar: null
};

// ============================================
// 🔥 UTILIDADES - TIMEZONE LIMA (UTC-5)
// ============================================

/**
 * Parsea fecha en timezone Lima (evita desfase UTC)
 * @param {string} dateStr - Fecha en formato YYYY-MM-DD
 * @returns {Date} - Objeto Date en hora local
 */
function parseDateLima(dateStr) {
    if (!dateStr) return null;
    const [y, m, d] = dateStr.split('-').map(Number);
    return new Date(y, m - 1, d, 0, 0, 0, 0); // Hora local, no UTC
}

/**
 * Obtiene número de mes desde nombre en español
 */
function getMonthNumber(monthName) {
    if (!monthName) return 1;
    const months = {
        'Enero': 1, 'Ene': 1, '01': 1, '1': 1,
        'Febrero': 2, 'Feb': 2, '02': 2, '2': 2,
        'Marzo': 3, 'Mar': 3, '03': 3, '3': 3,
        'Abril': 4, 'Abr': 4, '04': 4, '4': 4,
        'Mayo': 5, 'May': 5, '05': 5, '5': 5,
        'Junio': 6, 'Jun': 6, '06': 6, '6': 6,
        'Julio': 7, 'Jul': 7, '07': 7, '7': 7,
        'Agosto': 8, 'Ago': 8, '08': 8, '8': 8,
        'Septiembre': 9, 'Sep': 9, '09': 9, '9': 9,
        'Octubre': 10, 'Oct': 10, '10': 10,
        'Noviembre': 11, 'Nov': 11, '11': 11,
        'Diciembre': 12, 'Dic': 12, '12': 12
    };
    const key = Object.keys(months).find(k =>
        k.toLowerCase() === String(monthName).toLowerCase() ||
        String(monthName).toLowerCase().startsWith(k.toLowerCase().substring(0, 3))
    );
    return key ? months[key] : 1;
}

/**
 * Ordena datos cronológicamente según vista
 */
function sortByChronological(data, view) {
    return [...data].sort((a, b) => {
        if (view === 'year') {
            const yearA = parseInt(a.anio || a.date || 0);
            const yearB = parseInt(b.anio || b.date || 0);
            return yearA - yearB;
        } else if (view === 'month') {
            const yearA = parseInt(a.anio) || 0;
            const yearB = parseInt(b.anio) || 0;
            if (yearA !== yearB) return yearA - yearB;
            const monthA = parseInt(a.mesNum) || getMonthNumber(a.mes) || 1;
            const monthB = parseInt(b.mesNum) || getMonthNumber(b.mes) || 1;
            return monthA - monthB;
        } else if (view === 'hour') {
            const dateA = a.date ? parseDateLima(a.date.split('T')[0]) : new Date(0);
            const dateB = b.date ? parseDateLima(b.date.split('T')[0]) : new Date(0);
            return dateA - dateB;
        } else {
            const dateA = a.date ? parseDateLima(a.date.split('T')[0]) : new Date(0);
            const dateB = b.date ? parseDateLima(b.date.split('T')[0]) : new Date(0);
            return dateA - dateB;
        }
    });
}

/**
 * Obtiene clave de ordenamiento para período
 */
function getPeriodSortKey(item, view) {
    if (view === 'year') {
        return parseInt(item.anio || item.date || 0);
    } else if (view === 'month') {
        const year = parseInt(item.anio) || 0;
        const month = parseInt(item.mesNum) || getMonthNumber(item.mes) || 1;
        return year * 100 + month;
    } else if (view === 'hour') {
        const date = item.date ? parseDateLima(item.date.split('T')[0]) : new Date(0);
        return date.getTime();
    } else {
        const date = item.date ? parseDateLima(item.date.split('T')[0]) : new Date(0);
        return date.getFullYear() * 10000 + (date.getMonth() + 1) * 100 + date.getDate();
    }
}

/**
 * Obtiene clave de período para agrupación
 */
function getPeriodKey(item, view) {
    if (view === 'year') {
        return String(parseInt(item.anio || item.date) || '');
    } else if (view === 'month') {
        const year = parseInt(item.anio) || 0;
        const month = parseInt(item.mesNum) || getMonthNumber(item.mes) || 1;
        return `${year}-${String(month).padStart(2, '0')}`;
    } else if (view === 'hour') {
        return item.date ? String(item.date).split('T')[0] : 'unknown';
    } else {
        const date = item.date ? parseDateLima(item.date.split('T')[0]) : null;
        if (!date || isNaN(date.getTime())) return 'unknown';
        const year = date.getFullYear();
        const month = date.getMonth() + 1;
        return `${year}-${String(month).padStart(2, '0')}`;
    }
}

/**
 * 🔥 GENERA PERÍODOS SOLO DENTRO DEL RANGO SELECCIONADO
 * (Evita mostrar enero/marzo completo cuando el rango es parcial)
 */
function generateAllPeriodsInRange(startDate, endDate, view) {
    const periods = [];
    
    // 🔥 Parsear en timezone Lima
    const start = parseDateLima(startDate);
    const end = parseDateLima(endDate);
    end.setHours(23, 59, 59, 999);
    
    if (view === 'year') {
        let year = start.getFullYear();
        const endYear = end.getFullYear();
        while (year <= endYear) {
            periods.push({
                key: `${year}`,
                name: `${year}`,
                sortValue: year
            });
            year++;
        }
    } 
    else if (view === 'month') {
        let current = new Date(start.getFullYear(), start.getMonth(), 1);
        const last = new Date(end.getFullYear(), end.getMonth(), 1);
        
        while (current <= last) {
            const year = current.getFullYear();
            const month = current.getMonth() + 1;
            const monthStart = new Date(year, month - 1, 1);
            const monthEnd = new Date(year, month, 0);
            
            // ✅ Solo incluir meses que tengan al menos 1 día dentro del rango
            if (monthEnd >= start && monthStart <= end) {
                const monthNames = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun',
                    'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
                periods.push({
                    key: `${year}-${String(month).padStart(2, '0')}`,
                    name: `${monthNames[month - 1]} ${year}`,
                    sortValue: year * 100 + month
                });
            }
            current.setMonth(current.getMonth() + 1);
        }
    } 
    else if (view === 'hour' || view === 'day') {
        let current = new Date(start.getFullYear(), start.getMonth(), 1);
        const last = new Date(end.getFullYear(), end.getMonth(), 1);
        
        while (current <= last) {
            const year = current.getFullYear();
            const month = current.getMonth() + 1;
            const monthStart = new Date(year, month - 1, 1);
            const monthEnd = new Date(year, month, 0);
            
            // ✅ Solo incluir meses que tengan al menos 1 día dentro del rango
            if (monthEnd >= start && monthStart <= end) {
                const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                periods.push({
                    key: `${year}-${String(month).padStart(2, '0')}`,
                    name: `${monthNames[month - 1]} ${year}`,
                    sortValue: year * 100 + month
                });
            }
            current.setMonth(current.getMonth() + 1);
        }
    }
    
    return periods;
}

/**
 * 🔥 FILTRA DATOS POR RANGO EXACTO DE FECHAS
 */
function filterDataByDateRange(data, startDate, endDate, view) {
    // 🔥 Parsear en timezone Lima
    const start = parseDateLima(startDate);
    const end = parseDateLima(endDate);
    end.setHours(23, 59, 59, 999);
    
    return data.filter(item => {
        let itemDate;
        
        if (view === 'year') {
            const year = parseInt(item.anio || item.date);
            return year >= start.getFullYear() && year <= end.getFullYear();
        } else if (view === 'month') {
            const year = parseInt(item.anio);
            const month = parseInt(item.mesNum) || getMonthNumber(item.mes) || 1;
            itemDate = new Date(year, month - 1, 1);
        } else if (view === 'hour') {
            itemDate = item.date ? parseDateLima(item.date.split('T')[0]) : null;
        } else {
            itemDate = item.date ? parseDateLima(item.date.split('T')[0]) : null;
        }
        
        if (!itemDate || isNaN(itemDate.getTime())) return false;
        return itemDate >= start && itemDate <= end;
    });
}

// ============================================
// UTILIDADES GENERALES
// ============================================

function getServerIP(serverName) {
    const option = document.querySelector(`#servers option[value="${serverName}"]`);
    return option ? option.getAttribute('data-ip') : '';
}

function formatCurrency(value) {
    // 🔥 Manejar valores extremadamente grandes o pequeños
    if (!isFinite(value) || Math.abs(value) > 1e15) {
        return 'N/A'; // o 'Valor fuera de rango'
    }
    
    return new Intl.NumberFormat('es-PE', {
        style: 'currency',
        currency: 'PEN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }).format(value);
}
function formatDate(dateStr, view) {
    if (!dateStr || dateStr === 'N/A') return 'N/A';
    if (view === 'year') {
        return String(dateStr).trim();
    } else if (view === 'month') {
        let year, month;
        if (typeof dateStr === 'string' && dateStr.includes('-')) {
            [year, month] = dateStr.split('-');
        } else {
            year = dateStr.anio || dateStr.year;
            month = dateStr.mesNum || dateStr.month || getMonthNumber(dateStr.mes);
        }
        const monthNames = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        const monthNum = parseInt(month) || getMonthNumber(String(month).trim());
        return `${monthNames[monthNum - 1] || 'Mes'} ${year}`;
    } else if (view === 'hour') {
        const date = parseDateLima(dateStr);
        if (!date || isNaN(date.getTime())) return 'N/A';
        return date.toLocaleDateString('es-PE', { weekday: 'long', day: '2-digit', month: 'long', year: 'numeric' });
    } else {
        const date = parseDateLima(dateStr);
        if (!date || isNaN(date.getTime())) return 'N/A';
        return date.toLocaleDateString('es-PE', {day: '2-digit', month: 'short', year: 'numeric'});
    }
}

function getIntensityClass(value, min, max, threshold) {
    if (!value || value <= 0) return 'intensity-empty';
    if (value >= threshold) return 'intensity-peak';
    if (min === max) return 'intensity-medium';
    const ratio = (value - min) / (max - min);
    if (ratio < 0.33) return 'intensity-low';
    if (ratio < 0.66) return 'intensity-medium';
    return 'intensity-high';
}

// ============================================
// GENERAR BARRAS DE HEATMAP INTERNO
// ============================================

function generateHourHeatmapBars(hours, dayTotal, threshold) {
    const keyHours = [0, 4, 8, 12, 16, 20];
    const labels = ['00h', '04h', '08h', '12h', '16h', '20h'];
    const hourValues = keyHours.map(h => {
        const hourKey = `${h.toString().padStart(2, '0')}:00`;
        return hours[hourKey] || 0;
    });
    const maxHour = Math.max(...hourValues, 1);
    
    return `
    <div class="heatmap-bars-container">
        ${hourValues.map((val, idx) => {
            const height = Math.max(4, (val / maxHour) * 30);
            const isPeak = val >= threshold * 0.3;
            const colorClass = val === 0 ? 'bar-empty' :
                isPeak ? 'bar-peak' :
                val > maxHour * 0.6 ? 'bar-high' :
                val > maxHour * 0.3 ? 'bar-medium' : 'bar-low';
            return `
            <div class="heatmap-bar-wrapper" title="${labels[idx]}: ${formatCurrency(val)}">
                <div class="heatmap-bar ${colorClass}" style="height: ${height}px"></div>
                <span class="heatmap-label-mini">${labels[idx]}</span>
            </div>
            `;
        }).join('')}
    </div>
    `;
}

// ============================================
// 🔥 LIMPIAR TODO - NUEVA FUNCIÓN
// ============================================
function clearAll() {
    console.log('🧹 Limpiando todos los datos y gráficos...');
    
    // Destruir gráficos Chart.js
    if (chartInstances.line) { try { chartInstances.line.destroy(); } catch(e) {} chartInstances.line = null; }
    if (chartInstances.fullBar) { try { chartInstances.fullBar.destroy(); } catch(e) {} chartInstances.fullBar = null; }
    if (window.scalabilityChart) { try { window.scalabilityChart.destroy(); } catch(e) {} window.scalabilityChart = null; }
    
    // Ocultar contenedores principales
    ['statsContainer', 'rankingSection', 'chartsSection', 'monthsContainer', 'heatmapsContainer', 'scalabilitySection'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add('hidden');
    });
    
    // Limpiar contenido de grids/tablas
    ['rankingBody', 'scalabilityTableBody', 'fullPieChart', 'monthHeatmapGrid', 'yearHeatmapGrid'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.innerHTML = '';
    });
    
    // Resetear variables
    salesData = [];
    projectionData = [];
    projectionParams = {};
    
    // Limpiar canvas
    ['lineChart', 'fullBarChart', 'scalabilityChart'].forEach(id => {
        const canvas = document.getElementById(id);
        if (canvas) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
    });
    
    document.body.classList.remove('view-projected');
    console.log('✅ Todo limpio');
}


// ============================================
// CAMBIAR VISTA
// ============================================

function setView(view) {
    currentView = view;
    
    // Actualizar botones activos
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.view === view);
    });
    
    // ✅ Agregar/quitar clase en body para estilos condicionales
    document.body.classList.toggle('view-projected', view === 'projected');
    
    if (view === 'projected') {
        openProjectionModal();
        return;
    }
    
    if (salesData.length > 0) {
        salesData = sortByChronological(salesData, currentView);
        renderAll();
    }
}



// ============================================
// 🔥 RENDERIZAR TODO (CORREGIDO PARA VISTA HORA)
// ============================================

function renderAll() {
    // 🔥 Si es vista proyectada y ya hay datos de proyección
    if (currentView === 'projected' && projectionData.length > 0) {
        renderProjectionView(projectionData, projectionParams);
        // ✅ Activar sección de escalabilidad para proyección
        if (document.getElementById('scalabilitySection')) {
            renderScalability(projectionData, 'day');
            document.getElementById('scalabilitySection').classList.remove('hidden');
        }
        return;
    }
    
    // Comportamiento estándar para vistas normales
    if (salesData.length === 0) return;
    
    renderKPIs(salesData, currentView);
    renderRanking(salesData, currentView);
    renderCharts(salesData, currentView);
    
    // ✅ Activar escalabilidad para datos históricos también
    if (document.getElementById('scalabilitySection')) {
        renderScalability(salesData, currentView);
        document.getElementById('scalabilitySection').classList.remove('hidden');
    }
    
    // Mostrar contenedores según vista
    if (currentView === 'day') {
        renderMonthCalendars(salesData, currentView);
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
        document.getElementById('monthsContainer')?.classList.remove('hidden');
    } else if (currentView === 'hour') {
        document.getElementById('monthsContainer')?.classList.add('hidden');
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
    } else {
        document.getElementById('monthsContainer')?.classList.add('hidden');
        renderHeatmaps(salesData, currentView);
        document.getElementById('heatmapsContainer')?.classList.remove('hidden');
    }
}

// ============================================
// RENDERIZAR KPIS
// ============================================

function renderKPIs(data, view) {
    const values = data.map(d => d.value || d.total || 0).filter(v => v > 0);
    const total = values.reduce((a, b) => a + b, 0);
    const avg = values.length ? total / values.length : 0;
    const max = Math.max(...values, 0);
    const min = values.length ? Math.min(...values.filter(v => v > 0)) : 0;
    const count = values.length;
    
    const labels = {
        hour: {unit: 'hora', plural: 'horas'},
        day: {unit: 'día', plural: 'días'},
        month: {unit: 'mes', plural: 'meses'},
        year: {unit: 'año', plural: 'años'}
    };
    
    const container = document.getElementById('statsContainer');
    if (!container) return;
    
    container.innerHTML = `
    <div class="stat-card animate-in">
        <span class="stat-icon">💰</span>
        <div class="stat-label">Total Acumulado</div>
        <div class="stat-value">${formatCurrency(total)}</div>
        <div class="stat-detail">Total del período seleccionado</div>
    </div>
    <div class="stat-card animate-in" style="animation-delay: 0.1s">
        <span class="stat-icon">📊</span>
        <div class="stat-label">Promedio por ${labels[view]?.unit || 'período'}</div>
        <div class="stat-value">${formatCurrency(avg)}</div>
        <div class="stat-detail">Media de ${count} ${labels[view]?.plural || 'registros'}</div>
    </div>
    <div class="stat-card animate-in" style="animation-delay: 0.2s">
        <span class="stat-icon">🔥</span>
        <div class="stat-label">Pico Máximo</div>
        <div class="stat-value">${formatCurrency(max)}</div>
        <div class="stat-detail">Valor más alto registrado</div>
    </div>
    <div class="stat-card animate-in" style="animation-delay: 0.3s">
        <span class="stat-icon">📈</span>
        <div class="stat-label">Variación Total</div>
        <div class="stat-value">${formatCurrency(max - min)}</div>
        <div class="stat-detail">Rango: ${formatCurrency(min)} - ${formatCurrency(max)}</div>
    </div>
    `;
    container.classList.remove('hidden');
}

// ============================================
// RENDERIZAR RANKING
// ============================================

function renderRanking(data, view) {
    const sorted = [...data]
        .filter(d => (d.value || d.total || 0) > 0)
        .sort((a, b) => {
            const valA = a.value || a.total || 0;
            const valB = b.value || b.total || 0;
            if (valB !== valA) return valB - valA;
            return getPeriodSortKey(a, view) - getPeriodSortKey(b, view);
        })
        .slice(0, 10);
    
    const rankingBody = document.getElementById('rankingBody');
    const rankingTitle = document.getElementById('rankingTitle');
    const dateHeader = document.getElementById('rankingDateHeader');
    const rankingCount = document.getElementById('rankingCount');
    
    if (!rankingBody || !rankingTitle || !dateHeader || !rankingCount) return;
    
    const titles = {
        hour: '🏆 Top 10 Horas - Mayor a Menor',
        day: '🏆 Top 10 Días - Mayor a Menor',
        month: '🏆 Top 10 Meses - Mayor a Menor',
        year: '🏆 Top 10 Años - Mayor a Menor'
    };
    
    rankingTitle.textContent = titles[view] || '🏆 Ranking de Ventas';
    rankingCount.textContent = `${sorted.length} registros`;
    
    const headers = {
        hour: 'Hora del Día',
        day: 'Día - Mes - Año',
        month: 'Mes - Año',
        year: 'Año'
    };
    
    dateHeader.textContent = headers[view] || 'Período';
    
    // ✅ Vista especial para hora - agrupar por hora del día (0-23)
    if (view === 'hour') {
        const hourlyData = new Array(24).fill(0);
        data.forEach(item => {
            if (item.hours) {
                for (let h = 0; h < 24; h++) {
                    const hourKey = `${h.toString().padStart(2, '0')}:00`;
                    hourlyData[h] += item.hours[hourKey] || 0;
                }
            }
        });
        
        const sortedHours = hourlyData
            .map((value, index) => ({ hour: index, value }))
            .filter(d => d.value > 0)
            .sort((a, b) => b.value - a.value)
            .slice(0, 10);
        
        rankingBody.innerHTML = sortedHours.map((item, index) => {
            const timeLabel = `${item.hour.toString().padStart(2, '0')}:00 - ${(item.hour + 1).toString().padStart(2, '0')}:00`;
            const topClass = index === 0 ? 'top-1' : index === 1 ? 'top-2' : index === 2 ? 'top-3' : '';
            return `
            <tr class="${topClass}">
                <td class="rank">#${index + 1}</td>
                <td><strong>${timeLabel}</strong></td>
                <td class="amount">${formatCurrency(item.value)}</td>
            </tr>
            `;
        }).join('');
        
        document.getElementById('rankingSection')?.classList.remove('hidden');
        return;
    }
    
    // Ranking normal para day/month/year
    rankingBody.innerHTML = sorted.map((item, index) => {
        let dateDisplay = '';
        if (view === 'day' || view === 'hour') {
            const d = parseDateLima(item.date);
            if (d && !isNaN(d.getTime())) {
                const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                dateDisplay = `${d.getDate()} - ${monthNames[d.getMonth()]} - ${d.getFullYear()}`;
            } else {
                dateDisplay = item.date || 'N/A';
            }
        } else if (view === 'month') {
            const monthName = item.mes || formatDate(item.date, 'month').split(' ')[0];
            dateDisplay = `${monthName} - ${item.anio || ''}`;
        } else {
            dateDisplay = item.anio || item.date || 'N/A';
        }
        
        const topClass = index === 0 ? 'top-1' : index === 1 ? 'top-2' : index === 2 ? 'top-3' : '';
        return `
        <tr class="${topClass}">
            <td class="rank">#${index + 1}</td>
            <td><strong>${dateDisplay}</strong></td>
            <td class="amount">${formatCurrency(item.value || item.total || 0)}</td>
        </tr>
        `;
    }).join('');
    
    document.getElementById('rankingSection')?.classList.remove('hidden');
}

// ============================================
// RENDERIZAR GRÁFICOS
// ============================================

function renderCharts(data, view) {
    const startDateInput = document.getElementById('startDate')?.value;
    const endDateInput = document.getElementById('endDate')?.value;
    
    if (!startDateInput || !endDateInput) return;
    
    const startDate = parseDateLima(startDateInput);
    const endDate = parseDateLima(endDateInput);
    endDate.setHours(23, 59, 59, 999);
    
    // ✅ Manejo especial para vista 'hour'
    if (view === 'hour') {
        renderHourlyCharts(data);
        document.getElementById('chartsSection')?.classList.remove('hidden');
        return;
    }
    
    const allPeriods = generateAllPeriodsInRange(startDateInput, endDateInput, view);
    const dataMap = new Map();
    const chronologicalData = sortByChronological(data, view);
    
    chronologicalData.forEach(item => {
        const key = getPeriodKey(item, view);
        const currentValue = dataMap.get(key) || 0;
        dataMap.set(key, currentValue + (item.value || 0));
    });
    
    const labels = allPeriods.map(p => p.name);
    const values = allPeriods.map(p => dataMap.get(p.key) || 0);
    
    document.getElementById('lineChartCount').textContent = `${allPeriods.length} períodos`;
    document.getElementById('barChartCount').textContent = `${allPeriods.length} períodos`;
    document.getElementById('pieChartCount').textContent = `${allPeriods.length} períodos`;
    
    renderLineChart(labels, values, view);
    renderFullBarChart(labels, values, view);
    renderFullPieChart(allPeriods, values, view);
    
    document.getElementById('chartsSection')?.classList.remove('hidden');
}

// ============================================
// GRÁFICOS PARA VISTA HORARIA
// ============================================

function renderHourlyCharts(data) {
    if (!data || data.length === 0) return;
    
    const hourlyTotals = new Array(24).fill(0);
    
    data.forEach(item => {
        if (item.hours) {
            for (let h = 0; h < 24; h++) {
                const hourKey = `${h.toString().padStart(2, '0')}:00`;
                const value = item.hours[hourKey] || 0;
                hourlyTotals[h] += value;
            }
        }
    });
    
    const labels = Array.from({length: 24}, (_, i) => `${i.toString().padStart(2, '0')}:00`);
    
    document.getElementById('lineChartCount').textContent = `${data.length} días analizados`;
    document.getElementById('barChartCount').textContent = `24 horas`;
    document.getElementById('pieChartCount').textContent = `24 horas`;
    
    renderHourlyLineChart(labels, hourlyTotals);
    renderHourlyBarChart(labels, hourlyTotals);
    renderHourlyPieChart(labels, hourlyTotals);
}

function renderHourlyLineChart(labels, values) {
    const canvas = document.getElementById('lineChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    if (chartInstances.line) chartInstances.line.destroy();
    
    const maxVal = Math.max(...values, 0);
    const peakHour = values.indexOf(maxVal);
    
    chartInstances.line = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventas por Hora',
                data: values,
                borderColor: '#10B981',
                backgroundColor: 'rgba(16, 185, 129, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.3,
                pointBackgroundColor: values.map((v, i) => i === peakHour && v > 0 ? '#EF4444' : '#10B981'),
                pointBorderColor: '#FFFFFF',
                pointBorderWidth: 2,
                pointRadius: values.map((v, i) => i === peakHour && v > 0 ? 8 : 3),
                pointHoverRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.98)',
                    titleColor: '#10B981',
                    bodyColor: '#0F172A',
                    borderColor: '#10B981',
                    borderWidth: 2,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: ctx => `${formatCurrency(ctx.parsed.y)}`
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: 'rgba(16, 185, 129, 0.1)' },
                    ticks: {
                        color: '#0F172A',
                        font: { size: 10, weight: 'bold' },
                        maxRotation: 45,
                        minRotation: 45
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: 'rgba(16, 185, 129, 0.1)' },
                    ticks: {
                        color: '#94A3B8',
                        font: { size: 11, weight: 'bold' },
                        callback: v => formatCurrency(v)
                    }
                }
            }
        }
    });
}

function renderHourlyBarChart(labels, values) {
    const canvas = document.getElementById('fullBarChart');
    if (!canvas) return;
    
    if (chartInstances.fullBar) chartInstances.fullBar.destroy();
    
    const ctx = canvas.getContext('2d');
    const maxVal = Math.max(...values, 0);
    const threshold = maxVal * 0.85;
    
    chartInstances.fullBar = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventas por Hora',
                data: values,
                backgroundColor: values.map(v => {
                    if (v === 0) return 'rgba(148, 163, 184, 0.3)';
                    if (v >= threshold) return 'rgba(239, 68, 68, 0.8)';
                    return 'rgba(16, 185, 129, 0.7)';
                }),
                borderColor: values.map(v => v >= threshold ? '#EF4444' : '#10B981'),
                borderWidth: 2,
                borderRadius: 6,
                borderSkipped: false
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: '#0F172A',
                        font: {size: 12, weight: 'bold'},
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.98)',
                    titleColor: '#10B981',
                    bodyColor: '#0F172A',
                    borderColor: '#10B981',
                    borderWidth: 2,
                    padding: 12,
                    callbacks: {
                        label: function(ctx) {
                            const value = ctx.parsed.x;
                            const total = values.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${formatCurrency(value)} (${percentage}% del total)`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: 'rgba(16, 185, 129, 0.1)', drawBorder: false },
                    ticks: {
                        color: '#0F172A',
                        font: {size: 11, weight: 'bold'},
                        callback: v => formatCurrency(v)
                    }
                },
                y: {
                    grid: { display: false, drawBorder: false },
                    ticks: {
                        color: '#0F172A',
                        font: {size: 11, weight: '600'}
                    }
                }
            }
        }
    });
}

function renderHourlyPieChart(labels, values) {
    const container = document.getElementById('fullPieChart');
    if (!container) return;
    
    const total = values.reduce((a, b) => a + b, 0);
    const colors = ['#EF4444', '#F97316', '#F59E0B', '#10B981', '#14B8A6', '#06B6D4', '#3B82F6', '#6366F1', '#8B5CF6', '#EC4899'];
    
    container.innerHTML = values.map((value, index) => {
        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
        const color = colors[index % colors.length];
        const hasData = value > 0;
        return `
        <div class="item-card" style="${!hasData ? 'opacity: 0.5;' : ''}">
            <div class="item-header">
                <span class="item-label">${labels[index]}</span>
                <span class="item-value">${formatCurrency(value)}</span>
            </div>
            <div class="item-bar">
                <div class="item-fill" style="width: ${hasData ? percentage : 0}%; background: ${color};"></div>
            </div>
            <div class="item-percent">${hasData ? percentage : '0.0'}% del total</div>
        </div>
        `;
    }).join('');
}

// ============================================
// GRÁFICOS ORIGINALES (day/month/year)
// ============================================

function renderLineChart(labels, values, view) {
    const canvas = document.getElementById('lineChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    if (chartInstances.line) chartInstances.line.destroy();
    
    const maxVal = Math.max(...values, 0);
    const peakIndex = values.indexOf(maxVal);
    
    chartInstances.line = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Ventas',
                data: values,
                borderColor: '#6366F1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: values.map((v, i) => i === peakIndex && v > 0 ? '#EF4444' : '#6366F1'),
                pointBorderColor: '#FFFFFF',
                pointBorderWidth: 2,
                pointRadius: values.map((v, i) => i === peakIndex && v > 0 ? 8 : 4),
                pointHoverRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {display: false},
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.98)',
                    titleColor: '#6366F1',
                    titleFont: {size: 14, weight: 'bold'},
                    bodyColor: '#0F172A',
                    borderColor: '#6366F1',
                    borderWidth: 2,
                    padding: 12,
                    displayColors: false,
                    callbacks: {
                        label: ctx => formatCurrency(ctx.parsed.y)
                    }
                }
            },
            scales: {
                x: {
                    grid: {color: 'rgba(99, 102, 241, 0.1)'},
                    ticks: {
                        color: '#0F172A',
                        font: {size: 11, weight: 'bold'},
                        maxRotation: 45,
                        minRotation: 45
                    }
                },
                y: {
                    beginAtZero: true,
                    grid: {color: 'rgba(99, 102, 241, 0.1)'},
                    ticks: {
                        color: '#94A3B8',
                        font: {size: 11, weight: 'bold'},
                        callback: v => formatCurrency(v)
                    }
                }
            }
        }
    });
}

function renderFullBarChart(labels, values, view) {
    const canvas = document.getElementById('fullBarChart');
    if (!canvas) return;
    
    if (chartInstances.fullBar) chartInstances.fullBar.destroy();
    
    const maxVal = Math.max(...values, 0);
    const threshold = maxVal * 0.85;
    
    const backgroundColors = values.map(v => {
        if (v === 0) return 'rgba(148, 163, 184, 0.3)';
        if (v >= threshold) return 'rgba(239, 68, 68, 0.8)';
        return 'rgba(99, 102, 241, 0.7)';
    });
    
    const borderColors = values.map(v => {
        if (v === 0) return 'rgba(148, 163, 184, 0.5)';
        if (v >= threshold) return '#EF4444';
        return '#6366F1';
    });
    
    const ctx = canvas.getContext('2d');
    
    chartInstances.fullBar = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [{
                label: view === 'year' ? 'Ventas Anuales' : view === 'month' ? 'Ventas Mensuales' : 'Ventas Diarias',
                data: values,
                backgroundColor: backgroundColors,
                borderColor: borderColors,
                borderWidth: 2,
                borderRadius: 8,
                borderSkipped: false,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y',
            plugins: {
                legend: {
                    display: true,
                    position: 'top',
                    labels: {
                        color: '#0F172A',
                        font: {size: 12, weight: 'bold'},
                        padding: 15
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.98)',
                    titleColor: '#6366F1',
                    bodyColor: '#0F172A',
                    borderColor: '#6366F1',
                    borderWidth: 2,
                    padding: 12,
                    callbacks: {
                        label: function(ctx) {
                            const value = ctx.parsed.x;
                            const total = values.reduce((a, b) => a + b, 0);
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                            return `${formatCurrency(value)} (${percentage}% del total)`;
                        }
                    }
                }
            },
            scales: {
                x: {
                    beginAtZero: true,
                    grid: { color: 'rgba(99, 102, 241, 0.1)', drawBorder: false },
                    ticks: {
                        color: '#0F172A',
                        font: {size: 11, weight: 'bold'},
                        callback: v => formatCurrency(v)
                    }
                },
                y: {
                    grid: { display: false, drawBorder: false },
                    ticks: {
                        color: '#0F172A',
                        font: {size: 11, weight: '600'}
                    }
                }
            }
        }
    });
}

function renderFullPieChart(periods, values, view) {
    const container = document.getElementById('fullPieChart');
    if (!container) return;
    
    const total = values.reduce((a, b) => a + b, 0);
    const colors = [
        '#EF4444', '#6366F1', '#10B981', '#F59E0B', '#EC4899',
        '#8B5CF6', '#14B8A6', '#F97316', '#06B6D4', '#84CC16'
    ];
    
    container.innerHTML = periods.map((period, index) => {
        const value = values[index];
        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
        const color = colors[index % colors.length];
        const hasData = value > 0;
        return `
        <div class="item-card" style="${!hasData ? 'opacity: 0.5;' : ''}">
            <div class="item-header">
                <span class="item-label">${period.name}</span>
                <span class="item-value">${formatCurrency(value)}</span>
            </div>
            <div class="item-bar">
                <div class="item-fill" style="width: ${hasData ? percentage : 0}%; background: ${color};"></div>
            </div>
            <div class="item-percent">${hasData ? percentage : '0.0'}% del total</div>
        </div>
        `;
    }).join('');
}

// ============================================
// 🔥 RENDERIZAR CALENDARIOS (CORREGIDO)
// ============================================

function renderMonthCalendars(data, view) {
    const container = document.getElementById('monthsContainer');
    if (!container) return;
    
    container.innerHTML = '';
    
    const startDateInput = document.getElementById('startDate')?.value;
    const endDateInput = document.getElementById('endDate')?.value;
    
    if (!startDateInput || !endDateInput) {
        container.innerHTML = '<div class="error">⚠️ Seleccione un rango de fechas válido</div>';
        container.classList.remove('hidden');
        return;
    }
    
    const startDate = parseDateLima(startDateInput);
    const endDate = parseDateLima(endDateInput);
    endDate.setHours(23, 59, 59, 999);
    
    const allPeriods = generateAllPeriodsInRange(startDateInput, endDateInput, view);
    
    const dataMap = new Map();
    data.forEach(item => {
        const key = getPeriodKey(item, view);
        if (!dataMap.has(key)) {
            dataMap.set(key, []);
        }
        dataMap.get(key).push(item);
    });
    
    const periodsToRender = allPeriods.map(period => {
        const items = dataMap.get(period.key) || [];
        return {
            key: period.key,
            name: period.name,
            sortValue: period.sortValue,
            items: items,
            hasData: items.length > 0
        };
    });
    
    periodsToRender.sort((a, b) => a.sortValue - b.sortValue);
    
    if (periodsToRender.length === 0) {
        container.innerHTML = '<div class="empty-state">📭 No hay períodos en este rango de fechas</div>';
    } else {
        periodsToRender.forEach(period => {
            const periodDiv = document.createElement('div');
            periodDiv.className = `month-calendar ${!period.hasData ? 'no-data' : ''}`;
            
            const header = document.createElement('div');
            header.className = 'month-header';
            header.innerHTML = `
                <span>${period.name}</span>
                ${!period.hasData ? '<span class="badge-empty">Sin datos</span>' : ''}
            `;
            periodDiv.appendChild(header);
            
            const grid = document.createElement('div');
            grid.className = 'calendar-grid';
            
            if ((view === 'day' || view === 'hour') && period.hasData) {
                const dayHeaders = ['LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB', 'DOM'];
                dayHeaders.forEach(day => {
                    const headerCell = document.createElement('div');
                    headerCell.className = 'calendar-day-header';
                    headerCell.textContent = day;
                    grid.appendChild(headerCell);
                });
                renderDayGrid(grid, period.items, period.sortValue, view, startDate, endDate);
            } else if (period.hasData) {
                const sortedItems = sortByChronological(period.items, view);
                renderMonthYearGrid(grid, sortedItems, view);
            } else {
                grid.innerHTML = '<div class="calendar-cell empty full-width" style="grid-column: 1 / -1; justify-content: center; color: var(--text-muted); font-style: italic; background: transparent; border: none;">📭 Sin registros</div>';
            }
            
            periodDiv.appendChild(grid);
            container.appendChild(periodDiv);
        });
    }
    
    container.classList.remove('hidden');
}

/**
 * 🔥 RENDERIZAR GRID DIARIO (CORREGIDO - OCULTA DÍAS FUERA DEL RANGO)
 */
function renderDayGrid(grid, items, periodSortValue, view, globalStart, globalEnd) {
    if (!items || items.length === 0) return;
    
    const validItems = items.filter(i => i.date && parseDateLima(i.date.split('T')[0]));
    if (validItems.length === 0) return;
    
    const sortedItems = sortByChronological(validItems, view);
    const values = sortedItems.map(d => d.value || d.total || 0).filter(v => v > 0);
    if (values.length === 0) return;
    
    const min = Math.min(...values);
    const max = Math.max(...values);
    const threshold = max * 0.85;
    
    const firstItemDate = parseDateLima(sortedItems[0].date);
    const year = firstItemDate.getFullYear();
    const month = firstItemDate.getMonth();
    
    const firstDate = new Date(year, month, 1);
    const lastDate = new Date(year, month + 1, 0);
    
    const startDay = firstDate.getDay();
    const adjustedStart = new Date(firstDate);
    adjustedStart.setDate(1 - (startDay === 0 ? 6 : startDay - 1));
    
    // 🔥 Mapa de datos con información completa por día
    const dataMap = {};
    sortedItems.forEach(item => {
        const dateStr = item.date.split('T')[0];
        dataMap[dateStr] = {
            value: item.value || item.total || 0,
            hours: item.hours || {},
            total: item.total || 0
        };
    });
    
    let currentDate = new Date(adjustedStart);
    let weeksRendered = 0;
    
    while (weeksRendered < 6) {
        for (let i = 0; i < 7; i++) {
            const dateStr = currentDate.toISOString().split('T')[0];
            const dayData = dataMap[dateStr];
            const value = dayData?.value || 0;
            const hours = dayData?.hours || {};
            
            const cell = document.createElement('div');
            
            // 🔥 Días de mes adyacente (enero o marzo cuando se ve febrero)
            if (currentDate.getMonth() !== month) {
                cell.className = 'calendar-cell empty';
                cell.innerHTML = `
                    <div class="cell-day">${currentDate.getDate()}</div>
                    <div class="cell-value" style="opacity:0.3">⊘</div>
                `;
                cell.style.pointerEvents = 'none';
                cell.title = 'Fuera del mes seleccionado';
            }
            // 🔥 Días del mes correcto pero FUERA DEL RANGO GLOBAL SELECCIONADO
            else if (currentDate < globalStart || currentDate > globalEnd) {
                cell.className = 'calendar-cell empty';
                cell.innerHTML = `
                    <div class="cell-day">${currentDate.getDate()}</div>
                    <div class="cell-value" style="opacity:0.4">⊘</div>
                `;
                cell.style.pointerEvents = 'none';
                cell.title = `Fuera del rango: ${globalStart.toLocaleDateString()} a ${globalEnd.toLocaleDateString()}`;
            }
            // 🔥 Días válidos CON datos
            else if (value > 0) {
                const intensity = getIntensityClass(value, min, max, threshold);
                cell.classList.add(intensity);
                const isPeak = value >= threshold;
                
                const hourBars = generateHourHeatmapBars(hours, value, threshold);
                
                cell.innerHTML = `
                    <div class="cell-header">
                        <span class="cell-day">${currentDate.getDate()}</span>
                        ${isPeak ? '<span class="cell-peak-badge">🔥</span>' : ''}
                    </div>
                    <div class="cell-heatmap-mini">${hourBars}</div>
                    <div class="cell-total">${formatCurrency(value)}</div>
                `;
                
                const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
                const hourDetails = Object.entries(hours)
                    .filter(([_, v]) => v > 0)
                    .map(([h, v]) => `${h}: ${formatCurrency(v)}`)
                    .join('\n');
                
                cell.title = `${currentDate.getDate()} ${monthNames[currentDate.getMonth()]} ${currentDate.getFullYear()}
Total: ${formatCurrency(value)}
🕐 Detalle horario:
${hourDetails || 'Sin datos horarios'}`;
            }
            // 🔥 Días válidos SIN datos
            else {
                cell.classList.add('empty');
                cell.innerHTML = `
                    <div class="cell-day">${currentDate.getDate()}</div>
                    <div class="cell-value" style="opacity:0.5">S/D</div>
                `;
                cell.title = 'Sin registros para esta fecha';
            }
            
            grid.appendChild(cell);
            currentDate.setDate(currentDate.getDate() + 1);
        }
        
        weeksRendered++;
        if (currentDate > lastDate && currentDate.getDay() === 1) break;
    }
}

function renderMonthYearGrid(grid, items, view) {
    if (!items || items.length === 0) return;
    
    const sortedItems = items;
    const values = sortedItems.map(d => d.value || 0).filter(v => v > 0);
    if (values.length === 0) return;
    
    const min = Math.min(...values);
    const max = Math.max(...values);
    const threshold = max * 0.85;
    
    sortedItems.forEach(item => {
        const cell = document.createElement('div');
        cell.className = 'calendar-cell';
        
        const value = item.value || 0;
        
        if (value <= 0) {
            cell.classList.add('empty');
            cell.innerHTML = '<div class="cell-day">-</div>';
            grid.appendChild(cell);
            return;
        }
        
        const intensity = getIntensityClass(value, min, max, threshold);
        cell.classList.add(intensity);
        
        const isPeak = value >= threshold;
        
        let label = '';
        if (view === 'month') {
            label = item.mes || formatDate(item.date, 'month').split(' ')[0];
        } else {
            label = item.anio || item.date || 'N/A';
        }
        
        cell.innerHTML = `
            <div class="cell-day">${label}</div>
            <div class="cell-value">${formatCurrency(value)}</div>
            ${isPeak ? '<div class="cell-peak-indicator" title="🔥 Pico máximo"></div>' : ''}
        `;
        
        let tooltipText = '';
        if (view === 'month') {
            tooltipText = `${item.mes || 'Mes'} ${item.anio || ''}: ${formatCurrency(value)}`;
        } else {
            tooltipText = `${item.anio || item.date || 'Año'}: ${formatCurrency(value)}`;
        }
        
        cell.title = tooltipText;
        grid.appendChild(cell);
    });
}

// ============================================
// RENDERIZAR MAPAS DE CALOR (Mes y Año)
// ============================================

function renderHeatmaps(data, view) {
    const startDateInput = document.getElementById('startDate')?.value;
    const endDateInput = document.getElementById('endDate')?.value;
    
    if (!startDateInput || !endDateInput) return;
    
    const startDate = parseDateLima(startDateInput);
    const endDate = parseDateLima(endDateInput);
    endDate.setHours(23, 59, 59, 999);
    
    const allPeriods = generateAllPeriodsInRange(startDateInput, endDateInput, view);
    
    const dataMap = new Map();
    const chronologicalData = sortByChronological(data, view);
    
    chronologicalData.forEach(item => {
        const key = getPeriodKey(item, view);
        const currentValue = dataMap.get(key) || 0;
        dataMap.set(key, currentValue + (item.value || 0));
    });
    
    const values = allPeriods.map(p => dataMap.get(p.key) || 0);
    const nonZeroValues = values.filter(v => v > 0);
    
    if (nonZeroValues.length === 0) {
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
        return;
    }
    
    const min = Math.min(...nonZeroValues);
    const max = Math.max(...nonZeroValues);
    const threshold = max * 0.85;
    
    if (view === 'month') {
        renderMonthHeatmap(allPeriods, dataMap, min, max, threshold);
    } else if (view === 'year') {
        renderYearHeatmap(allPeriods, dataMap, min, max, threshold);
    }
    
    document.getElementById('heatmapsContainer')?.classList.remove('hidden');
}

function getHeatmapIntensity(value, min, max, threshold) {
    if (!value || value <= 0) return 'empty';
    if (value >= threshold) return 'heatmap-intensity-peak';
    if (min === max) return 'heatmap-intensity-medium';
    const ratio = (value - min) / (max - min);
    if (ratio < 0.2) return 'heatmap-intensity-very-low';
    if (ratio < 0.4) return 'heatmap-intensity-low';
    if (ratio < 0.6) return 'heatmap-intensity-medium';
    if (ratio < 0.8) return 'heatmap-intensity-high';
    return 'heatmap-intensity-very-high';
}

function renderMonthHeatmap(periods, dataMap, min, max, threshold) {
    const container = document.getElementById('monthHeatmapGrid');
    const countBadge = document.getElementById('monthHeatmapCount');
    
    if (!container || !countBadge) return;
    
    const monthlyData = new Map();
    const monthNames = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
        'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
    
    periods.forEach(period => {
        const value = dataMap.get(period.key) || 0;
        const monthNum = parseInt(period.key.split('-')[1]) || 1;
        const monthKey = monthNum;
        const currentValue = monthlyData.get(monthKey) || 0;
        monthlyData.set(monthKey, currentValue + value);
    });
    
    countBadge.textContent = `${monthlyData.size} meses`;
    container.innerHTML = '';
    
    for (let month = 1; month <= 12; month++) {
        const value = monthlyData.get(month) || 0;
        const intensity = getHeatmapIntensity(value, min, max, threshold);
        const isPeak = value >= threshold && value > 0;
        
        const cell = document.createElement('div');
        cell.className = `heatmap-cell ${intensity}`;
        
        cell.innerHTML = `
            <div class="heatmap-label">${monthNames[month - 1]}</div>
            <div class="heatmap-value">${formatCurrency(value)}</div>
            <div class="heatmap-detail">${value > 0 ? 'Acumulado' : 'Sin datos'}</div>
            ${isPeak ? '<div class="heatmap-peak-indicator"></div>' : ''}
        `;
        
        cell.title = `${monthNames[month - 1]}: ${formatCurrency(value)}`;
        container.appendChild(cell);
    }
}

function renderYearHeatmap(periods, dataMap, min, max, threshold) {
    const container = document.getElementById('yearHeatmapGrid');
    const countBadge = document.getElementById('yearHeatmapCount');
    
    if (!container || !countBadge) return;
    
    countBadge.textContent = `${periods.length} años`;
    container.innerHTML = '';
    
    periods.forEach(period => {
        const value = dataMap.get(period.key) || 0;
        const intensity = getHeatmapIntensity(value, min, max, threshold);
        const isPeak = value >= threshold && value > 0;
        
        const cell = document.createElement('div');
        cell.className = `heatmap-cell ${intensity}`;
        
        cell.innerHTML = `
            <div class="heatmap-label">${period.name}</div>
            <div class="heatmap-value">${formatCurrency(value)}</div>
            <div class="heatmap-detail">${value > 0 ? 'Total anual' : 'Sin datos'}</div>
            ${isPeak ? '<div class="heatmap-peak-indicator"></div>' : ''}
        `;
        
        cell.title = `Año ${period.name}: ${formatCurrency(value)}`;
        container.appendChild(cell);
    });
}


// ============================================
// 🔥 CARGAR DATOS CON VALIDACIÓN DE RANGO (5 AÑOS)
// ============================================
async function loadData() {
    const startInput = document.getElementById('startDate');
    const endInput = document.getElementById('endDate');
    const serverSelect = document.getElementById('serverSelect');
    
    if (!startInput || !endInput || !serverSelect) {
        Swal.fire({
            icon: 'error',
            title: '⚠️ Error de Formulario',
            text: 'Elementos del formulario no encontrados. Recarga la página.',
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#6366F1'
        });
        return;
    }
    
    // Si es vista proyectada, abrir modal
    if (currentView === 'projected') {
        openProjectionModal();
        return;
    }
    
    const start = startInput.value;
    const end = endInput.value;
    const serverName = serverSelect.value;
    
    // Validar fechas seleccionadas
    if (!start || !end) {
        Swal.fire({
            icon: 'warning',
            title: '⚠️ Fechas Requeridas',
            text: 'Por favor seleccione el rango de fechas',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#F59E0B'
        });
        return;
    }
    
    // Validar servidor seleccionado
    if (!serverName) {
        Swal.fire({
            icon: 'warning',
            title: '⚠️ Servidor Requerido',
            text: 'Por favor seleccione un servidor',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#F59E0B'
        });
        return;
    }
    
    // ============================================
    // 🔥 VALIDACIÓN DE RANGO DE FECHAS (FRONTEND)
    // ============================================
    const startDate = new Date(start + 'T00:00:00');
    const endDate = new Date(end + 'T23:59:59');
    
    // Calcular diferencia en días
    const diffTime = Math.abs(endDate - startDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    // ============================================
    // 1️⃣ CONFIGURACIÓN DE LÍMITES POR VISTA (EN DÍAS)
    // ============================================
    const maxRangeByView = {
        'hour': 1825,        // 1 año para vista horaria
        'day': 1825,         // 2 años para vista diaria
        'month': 1825,      // ✅ 5 años para vista mensual
        'year': 1825,       // ✅ 5 años para vista anual
        'projected': 1825   // 10 años para proyección
    };
    
    const maxDays = maxRangeByView[currentView] || 365;
    const maxYears = (maxDays / 365).toFixed(1);
    const actualYears = (diffDays / 365).toFixed(1);
    
    // 🔥 VALIDAR SI EXCEDE EL LÍMITE
    if (diffDays > maxDays) {
        Swal.fire({
            icon: 'error',
            title: '❌ Rango Excedido',
            html: `
                <div style="text-align: left;">
                    <p><strong>📅 Vista Seleccionada:</strong> ${currentView.toUpperCase()}</p>
                    <p><strong>⏱️ Rango Solicitado:</strong> ${actualYears} años (${diffDays} días)</p>
                    <p><strong>✅ Límite Permitido:</strong> ${maxYears} años (${maxDays} días)</p>
                    <hr style="margin: 15px 0; border: 0; border-top: 1px solid #e2e8f0;">
                    <p style="color: #64748B; font-size: 0.9rem;">
                        💡 <strong>Solución:</strong> Reduce el rango de fechas o cambia a una vista con mayor límite (Mes/Año)
                    </p>
                </div>
            `,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#EF4444',
            showCancelButton: true,
            cancelButtonText: 'Cerrar',
            cancelButtonColor: '#64748B'
        });
        return;
    }
    
    // Validar que fecha inicio no sea mayor que fin
    if (startDate > endDate) {
        Swal.fire({
            icon: 'error',
            title: '❌ Fechas Inválidas',
            text: 'La fecha de inicio no puede ser mayor que la fecha de fin',
            confirmButtonText: 'Corregir',
            confirmButtonColor: '#EF4444'
        });
        return;
    }
    
    // Obtener IP del servidor
    serverIP = getServerIP(serverName);
    if (!serverIP) {
        Swal.fire({
            icon: 'error',
            title: '❌ Servidor No Encontrado',
            text: 'No se encontró la IP del servidor seleccionado',
            confirmButtonText: 'Verificar',
            confirmButtonColor: '#EF4444'
        });
        return;
    }
    
    // ============================================
    // MOSTRAR ESTADO DE CARGA
    // ============================================
    const containers = ['statsContainer', 'rankingSection', 'chartsSection', 'monthsContainer', 'heatmapsContainer']
        .map(id => document.getElementById(id))
        .filter(c => c);
    containers.forEach(c => c.classList.add('hidden'));
    
    const container = (currentView === 'day' || currentView === 'hour')
        ? document.getElementById('monthsContainer')
        : document.getElementById('heatmapsContainer');
    
    if (container) {
        container.classList.remove('hidden');
        let mensaje = '';
        let icon = '';
        if (currentView === 'hour') {
            mensaje = 'Cargando análisis horario...';
            icon = '⏰';
        } else if (currentView === 'day') {
            mensaje = 'Cargando calendarios diarios...';
            icon = '📅';
        } else if (currentView === 'month') {
            mensaje = 'Cargando datos mensuales...';
            icon = '🗓️';
        } else if (currentView === 'year') {
            mensaje = 'Cargando datos anuales...';
            icon = '📊';
        } else {
            mensaje = 'Cargando datos...';
            icon = '🔄';
        }
        container.innerHTML = `
            <div class="loading">
                <div style="font-size: 3rem; margin-bottom: 10px;">${icon}</div>
                <div>${mensaje}</div>
                <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 5px;">
                    Rango: ${diffDays} días (${actualYears} años)
                </div>
            </div>
        `;
    }
    
    // ============================================
    // PETICIÓN AL BACKEND
    // ============================================
    try {
        const url = `exportardataSokamica.php?start=${encodeURIComponent(start)}&end=${encodeURIComponent(end)}&Poolsip=${encodeURIComponent(serverIP)}&view=${currentView}&format=json`;
        console.log('📡 Request URL:', url);
        
        const response = await fetch(url);
        
        if (!response.ok) {
            throw new Error(`Error HTTP: ${response.status} ${response.statusText}`);
        }
        
        const rawData = await response.json();
        
        // Validar error del backend
        if (rawData.error) {
            throw new Error(rawData.error);
        }
        
        salesData = Array.isArray(rawData) ? rawData : [];
        
        // Filtrar datos por rango exacto de fechas
        if (salesData.length > 0) {
            salesData = filterDataByDateRange(salesData, start, end, currentView);
            salesData = sortByChronological(salesData, currentView);
        }
        
        if (!salesData || salesData.length === 0) {
            Swal.fire({
                icon: 'info',
                title: '📭 Sin Datos',
                text: 'No se encontraron datos para el período seleccionado',
                confirmButtonText: 'Aceptar',
                confirmButtonColor: '#6366F1'
            });
            if (container) {
                container.innerHTML = `
                    <div class="empty-state">
                        <div style="font-size: 3rem; margin-bottom: 10px;">📭</div>
                        <div>Sin registros disponibles</div>
                    </div>
                `;
            }
            return;
        }
        
        // Renderizar todos los componentes
        renderAll();
        
        // Alerta de éxito (opcional, solo si hay muchos datos)
        if (salesData.length > 100) {
            Swal.fire({
                icon: 'success',
                title: '✅ Datos Cargados',
                html: `
                    <p><strong>${salesData.length}</strong> registros encontrados</p>
                    <p style="color: #64748B; font-size: 0.9rem;">Rango: ${start} a ${end}</p>
                `,
                timer: 2000,
                showConfirmButton: false
            });
        }
        
    } catch (error) {
        console.error('❌ Error al cargar datos:', error);
        
        let errorMessage = error.message;
        let iconType = 'error';
        
        // Mensajes personalizados según el error
        if (errorMessage.includes('Rango máximo')) {
            iconType = 'warning';
            errorMessage = errorMessage + '. Por favor ajusta las fechas.';
        } else if (errorMessage.includes('base de datos') || errorMessage.includes('Database')) {
            iconType = 'error';
            errorMessage = 'Error de conexión a la base de datos. Verifica el servidor.';
        } else if (errorMessage.includes('HTTP')) {
            iconType = 'error';
            errorMessage = 'Error de comunicación con el servidor. Intenta nuevamente.';
        }
        
        Swal.fire({
            icon: iconType,
            title: '❌ Error al Cargar Datos',
            html: `
                <div style="text-align: left;">
                    <p><strong>Mensaje:</strong> ${errorMessage}</p>
                    <hr style="margin: 15px 0; border: 0; border-top: 1px solid #e2e8f0;">
                    <p style="color: #64748B; font-size: 0.85rem;">
                        💡 Verifica que el servidor esté disponible y las fechas sean correctas
                    </p>
                </div>
            `,
            confirmButtonText: 'Intentar Nuevamente',
            confirmButtonColor: '#EF4444',
            showCancelButton: true,
            cancelButtonText: 'Cerrar',
            cancelButtonColor: '#64748B'
        });
        
        if (container) {
            container.innerHTML = `
                <div class="error">
                    <div style="font-size: 3rem; margin-bottom: 10px;">❌</div>
                    <div>${errorMessage}</div>
                </div>
            `;
        }
    }
}

// ============================================
// INICIALIZACIÓN
// ============================================

window.onload = function() {
    const today = new Date();
    const start = new Date();
    start.setDate(today.getDate() - 30);
    
    const startInput = document.getElementById('startDate');
    const endInput = document.getElementById('endDate');
    
    if (startInput && endInput) {
        startInput.valueAsDate = start;
        endInput.valueAsDate = today;
    }
    
    console.log('✅ Dashboard de Ventas 24/7 inicializado');
    console.log('📌 Seleccione un servidor y haga clic en "Consultar"');
    console.log('🕐 Sistema preparado para trabajar con datos de 24 horas');
    console.log('📊 Todos los gráficos muestran el rango completo de fechas');
    console.log('📅 Vista DÍA: Calendarios con heatmap interno');
    console.log('⏰ Vista HORA: Solo gráficos, sin calendarios');
    console.log('🔥 Vista MES/AÑO: Mapas de calor');
};

window.addEventListener('beforeunload', function() {
    // Limpiar todos los gráficos
    Object.values(chartInstances).forEach(chart => {
        if (chart && typeof chart.destroy === 'function') {
            try { chart.destroy(); } catch(e) {}
        }
    });
    
    // Limpiar gráfico de escalabilidad
    if (window.scalabilityChart && typeof window.scalabilityChart.destroy === 'function') {
        try { window.scalabilityChart.destroy(); } catch(e) {}
    }
});


// ============================================
// ABRIR/CERRAR MODAL
// ============================================
function openProjectionModal() {
    // Pre-llenar con valores actuales si existen
    document.getElementById('projStartDate').value = document.getElementById('startDate')?.value || '';
    document.getElementById('projEndDate').value = document.getElementById('endDate')?.value || '';
    document.getElementById('projServerSelect').value = document.getElementById('serverSelect')?.value || '';
    
    document.getElementById('projectionModal').classList.remove('hidden');
}

function closeProjectionModal() {
    document.getElementById('projectionModal').classList.add('hidden');
}

// Toggle para factor de estacionalidad personalizado
document.getElementById('seasonalityFactor')?.addEventListener('change', function(e) {
    const customInput = document.getElementById('customSeasonality');
    if (e.target.value === 'custom') {
        customInput.classList.remove('hidden');
        customInput.focus();
    } else {
        customInput.classList.add('hidden');
    }
});

// ============================================
// CAMBIAR VISTA - INCLUIR PROYECTADO
// ============================================

// ============================================
// 🔥 CAMBIAR VISTA CON LIMPIEZA COMPLETA
// ============================================
function setView(view) {
    // 🔥 PRIMERO: LIMPIAR TODO
    clearAll();
    
    currentView = view;
    
    // Actualizar botones activos
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.view === view);
    });
    
    // Clase para estilos condicionales
    document.body.classList.toggle('view-projected', view === 'projected');
    
    // Configuración de rangos por vista
    const viewConfig = {
        'hour': { label: 'Por Hora', maxDays: 1825, defaultDays: 365, icon: '⏰' },
        'day': { label: 'Por Día', maxDays: 1825, defaultDays: 365, icon: '📅' },
        'month': { label: 'Por Mes', maxDays: 1825, defaultDays: 365, icon: '🗓️' },
        'year': { label: 'Por Año', maxDays: 1825, defaultDays: 365, icon: '📊' },
        'projected': { label: 'Proyectado', maxDays: 1825, defaultDays: 365, icon: '🔮' }
    };
    
    const config = viewConfig[view] || viewConfig['day'];
    
    // Auto-completar fechas
    const startInput = document.getElementById('startDate');
    const endInput = document.getElementById('endDate');
    if (startInput && endInput) {
        const today = new Date();
        const startDate = new Date();
        startDate.setDate(today.getDate() - config.defaultDays);
        const formatDate = (date) => {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };
        startInput.value = formatDate(startDate);
        endInput.value = formatDate(today);
    }
    
    // Si es proyectado, abrir modal
    if (view === 'projected') {
        openProjectionModal();
        return;
    }
    
    // Toast de estado
    Swal.fire({
        toast: true,
        position: 'top-end',
        icon: 'info',
        title: `${config.icon} Vista ${config.label}`,
        text: 'Datos limpios. Presione "Consultar" para cargar',
        showConfirmButton: false,
        timer: 2000,
        timerProgressBar: true
    });
}



// ============================================
// 🔥 VALIDACIÓN EN TIEMPO REAL AL CAMBIAR FECHAS
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    const startInput = document.getElementById('startDate');
    const endInput = document.getElementById('endDate');
    
    if (startInput && endInput) {
        // Validar al cambiar fecha inicio
        startInput.addEventListener('change', function() {
            validateDateRange();
        });
        
        // Validar al cambiar fecha fin
        endInput.addEventListener('change', function() {
            validateDateRange();
        });
    }
});
// ============================================
// 🔥 CALCULAR PROYECCIÓN - FECHAS CON LÓGICA PHP normalizeForSQL
// ============================================
async function calculateProjection() {
    // Obtener parámetros del modal
    const params = {
        startDate: document.getElementById('projStartDate').value,
        endDate: document.getElementById('projEndDate').value,
        growthRate: parseFloat(document.getElementById('growthRate').value) / 100,
        profitMargin: parseFloat(document.getElementById('profitMargin').value) / 100,
        seasonality: document.getElementById('seasonalityFactor').value === 'custom'
            ? parseFloat(document.getElementById('customSeasonality').value)
            : parseFloat(document.getElementById('seasonalityFactor').value),
        serverIP: getServerIP(document.getElementById('projServerSelect').value),
        sede: document.getElementById('projSede').value || 'Proyección',
        method: document.getElementById('projectionMethod').value,
        historicalYears: parseInt(document.getElementById('historicalYears').value)
    };
    
    // ============================================
    // VALIDACIÓN DE CAMPOS REQUERIDOS
    // ============================================
    if (!params.startDate || !params.endDate) {
        Swal.fire({
            icon: 'warning',
            title: '⚠️ Fechas Requeridas',
            text: 'Por favor selecciona el rango de fechas para la proyección',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#F59E0B'
        });
        return;
    }
    
    if (!params.serverIP) {
        Swal.fire({
            icon: 'warning',
            title: '⚠️ Servidor Requerido',
            text: 'Por favor selecciona un servidor para los datos históricos',
            confirmButtonText: 'Aceptar',
            confirmButtonColor: '#F59E0B'
        });
        return;
    }
    
    // ============================================
    // 🔥 NORMALIZAR FECHAS - LÓGIDA PHP normalizeForSQL()
    // ============================================
    /**
     * Normaliza fecha para SQL Server (mismo comportamiento que PHP)
     * @param {string} dateStr - Fecha en formato YYYY-MM-DD
     * @param {string} boundary - 'start' o 'end'
     * @returns {string} Fecha en formato ISO 8601: YYYY-MM-DDTHH:mm:ss
     */
    function normalizeForSQL(dateStr, boundary = 'start') {
        if (!dateStr) return null;
        
        // Parsear fecha base (sin hora)
        const [year, month, day] = dateStr.split('-').map(Number);
        const date = new Date(year, month - 1, day); // Mes 0-indexed en JS
        
        if (boundary === 'start') {
            // 🔥 Inicio: 10:00:00 del día seleccionado (igual que PHP)
            date.setHours(10, 0, 0, 0);
        } else {
            // 🔥 Fin: 10:00:00 del día SIGUIENTE al seleccionado (igual que PHP)
            date.setDate(date.getDate() + 1);
            date.setHours(10, 0, 0, 0);
        }
        
        // 🔥 FORMATO ISO 8601 CON 'T' PARA SQL SERVER
        // Ej: 2026-01-01T10:00:00
        const pad = (n) => String(n).padStart(2, '0');
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
    }
    
    // Aplicar normalización a fechas de proyección
    const normalizedStart = normalizeForSQL(params.startDate, 'start');
    const normalizedEnd = normalizeForSQL(params.endDate, 'end');
    
    // ============================================
    // 🔥 VALIDACIÓN DE RANGO DE FECHAS (FRONTEND)
    // ============================================
    const startDate = new Date(normalizedStart);
    const endDate = new Date(normalizedEnd);
    
    // Validar que fecha inicio no sea mayor que fin
    if (startDate > endDate) {
        Swal.fire({
            icon: 'error',
            title: '❌ Fechas Inválidas',
            text: 'La fecha de inicio no puede ser mayor que la fecha de fin',
            confirmButtonText: 'Corregir',
            confirmButtonColor: '#EF4444'
        });
        return;
    }
    
    // Calcular diferencia en días y años
    const diffTime = Math.abs(endDate - startDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    const diffYears = (diffDays / 365).toFixed(1);
    
    // ============================================
    // 1️⃣ CONFIGURACIÓN DE LÍMITES POR VISTA (EN DÍAS)
    // ============================================
    const maxRangeByView = {
        'hour': 1825,        // 1 año para vista horaria
        'day': 1825,         // 2 años para vista diaria
        'month': 1825,      // ✅ 5 años para vista mensual
        'year': 1825,       // ✅ 5 años para vista anual
        'projected': 1825   // 10 años para proyección
    };
    
    const maxDays = maxRangeByView['projected'] || 3650;
    const maxYears = (maxDays / 365).toFixed(1);
    
    // 🔥 VALIDAR SI EXCEDE EL LÍMITE DE PROYECCIÓN
    if (diffDays > maxDays) {
        Swal.fire({
            icon: 'error',
            title: '❌ Rango de Proyección Excedido',
            html: `
                <div style="text-align: left;">
                    <p><strong>📅 Vista:</strong> PROYECCIÓN</p>
                    <p><strong>⏱️ Rango Solicitado:</strong> ${diffYears} años (${diffDays} días)</p>
                    <p><strong>✅ Límite Permitido:</strong> ${maxYears} años (${maxDays} días)</p>
                    <hr style="margin: 15px 0; border: 0; border-top: 1px solid #e2e8f0;">
                    <p style="color: #64748B; font-size: 0.9rem;">
                        💡 <strong>Recomendación:</strong> Para proyecciones confiables, se sugiere un rango de 1-5 años
                    </p>
                </div>
            `,
            confirmButtonText: 'Entendido',
            confirmButtonColor: '#EF4444',
            showCancelButton: true,
            cancelButtonText: 'Cerrar',
            cancelButtonColor: '#64748B'
        });
        return;
    }
    
    // ============================================
    // VALIDACIÓN DE PARÁMETROS DE PROYECCIÓN
    // ============================================
    if (params.growthRate < -0.50 || params.growthRate > 2.00) {
        Swal.fire({
            icon: 'warning',
            title: '⚠️ Tasa de Crecimiento Extrema',
            html: `
                <p>La tasa de crecimiento seleccionada (${(params.growthRate * 100).toFixed(1)}%) puede generar proyecciones poco realistas.</p>
                <p style="color: #64748B; font-size: 0.9rem; margin-top: 10px;">
                    💡 Rango recomendado: -50% a +200%
                </p>
            `,
            confirmButtonText: 'Continuar de Todos Modos',
            confirmButtonColor: '#F59E0B',
            showCancelButton: true,
            cancelButtonText: 'Ajustar',
            cancelButtonColor: '#64748B'
        }).then((result) => {
            if (result.isConfirmed) {
                proceedWithProjection(params, normalizedStart, normalizedEnd, diffDays, diffYears);
            }
        });
        return;
    }
    
    // Si todas las validaciones pasan, proceder
    proceedWithProjection(params, normalizedStart, normalizedEnd, diffDays, diffYears);
}
// ============================================
// 🔥 FUNCIÓN DE VALIDACIÓN DE RANGO
// ============================================
function validateDateRange() {
    const startInput = document.getElementById('startDate');
    const endInput = document.getElementById('endDate');
    
    if (!startInput || !endInput || !startInput.value || !endInput.value) {
        return;
    }

    function normalizeDate(dateStr, boundary = 'start') {
        if (!dateStr) return null;
        
        const [year, month, day] = dateStr.split('-').map(Number);
        const date = new Date(year, month - 1, day); // Mes 0-indexed en JS
        
        if (boundary === 'start') {
            // 🔥 Inicio: 10:00:00 del día seleccionado (igual que PHP)
            date.setHours(10, 0, 0, 0);
        } else {
            // 🔥 Fin: 10:00:00 del día SIGUIENTE (igual que PHP)
            date.setDate(date.getDate() + 1);
            date.setHours(10, 0, 0, 0);
        }
        
        return date;
    }
    
    // Aplicar normalización
    const startDate = normalizeDate(startInput.value, 'start');
    
    
    const endDate = normalizeDate(endInput.value, 'end');
    
    // ============================================
    // 🔥 CALCULAR DIFERENCIA EN DÍAS
    // ============================================
    const diffTime = Math.abs(endDate - startDate);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    // ============================================
    // 🔥 CONFIGURACIÓN DE LÍMITES POR VISTA (EN DÍAS)
    // ============================================
    const maxRangeByView = {
        'hour': 1825,      
        'day': 1825,         
        'month': 1825,      
        'year': 1825,      
        'projected': 1825   
    };
    
    const maxDays = maxRangeByView[currentView] || 365;
    const maxYears = (maxDays / 365).toFixed(1);
    const actualYears = (diffDays / 365).toFixed(1);
    
    // ============================================
    // 🔥 ACTUALIZAR UI SEGÚN VALIDACIÓN
    // ============================================
    const btnConsultar = document.querySelector('.btn-primary');
    
    if (btnConsultar) {
        // Validar: rango excedido O fecha inicio > fecha fin
        if (diffDays > maxDays || startDate > endDate) {
            btnConsultar.disabled = true;
            btnConsultar.style.opacity = '0.5';
            btnConsultar.style.cursor = 'not-allowed';
            btnConsultar.title = `⚠️ Rango máximo: ${maxYears} años`;
        } else {
            btnConsultar.disabled = false;
            btnConsultar.style.opacity = '1';
            btnConsultar.style.cursor = 'pointer';
            btnConsultar.title = '';
        }
    }
    
    // ============================================
    // 🔥 INDICADOR VISUAL EN INPUTS
    // ============================================
    const inputs = [startInput, endInput];
    
    if (diffDays > maxDays) {
        // 🔴 Rango excedido
        inputs.forEach(input => {
            if (input) {
                input.style.borderColor = '#EF4444';
                input.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                input.title = `⚠️ Rango excede el límite de ${maxYears} años`;
            }
        });
        
        // Mostrar mensaje de advertencia (opcional)
        const warningEl = document.getElementById('dateRangeWarning');
        if (warningEl) {
            warningEl.textContent = `⚠️ Rango de ${actualYears} años excede el límite de ${maxYears} años para vista '${currentView}'`;
            warningEl.style.display = 'block';
            warningEl.style.color = '#EF4444';
            warningEl.style.fontSize = '0.8rem';
            warningEl.style.marginTop = '5px';
        }
        
    } else if (startDate > endDate) {
        // 🔴 Fechas invertidas
        inputs.forEach(input => {
            if (input) {
                input.style.borderColor = '#EF4444';
                input.style.boxShadow = '0 0 0 3px rgba(239, 68, 68, 0.1)';
                input.title = '⚠️ La fecha de inicio no puede ser mayor que la fecha de fin';
            }
        });
        
        const warningEl = document.getElementById('dateRangeWarning');
        if (warningEl) {
            warningEl.textContent = '⚠️ La fecha de inicio no puede ser mayor que la fecha de fin';
            warningEl.style.display = 'block';
            warningEl.style.color = '#EF4444';
            warningEl.style.fontSize = '0.8rem';
            warningEl.style.marginTop = '5px';
        }
        
    } else {
        // ✅ Rango válido
        inputs.forEach(input => {
            if (input) {
                input.style.borderColor = '#E2E8F0';
                input.style.boxShadow = 'none';
                input.title = '';
            }
        });
        
        const warningEl = document.getElementById('dateRangeWarning');
        if (warningEl) {
            warningEl.style.display = 'none';
        }
    }
    
    
}


// ============================================
// 🔥 FUNCIÓN AUXILIAR: EJECUTAR PROYECCIÓN
// ============================================

async function proceedWithProjection(params, normalizedStart, normalizedEnd, diffDays, diffYears) {
    // Guardar parámetros globales
    projectionParams = params;
    closeProjectionModal();
    
    // ============================================
    // MOSTRAR ESTADO DE CARGA
    // ============================================
    const container = document.getElementById('statsContainer');
    const scalabilitySection = document.getElementById('scalabilitySection');
    const chartsSection = document.getElementById('chartsSection');
    
    container?.classList.remove('hidden');
    container.innerHTML = `
        <div class="loading">
            <div style="font-size: 3rem; margin-bottom: 10px;">🔮</div>
            <div>Analizando ${params.historicalYears} años históricos...</div>
            <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 5px;">
                Rango SQL: ${normalizedStart} → ${normalizedEnd}
            </div>
        </div>
    `;
    
    // Ocultar temporalmente escalabilidad durante carga
    scalabilitySection?.classList.add('hidden');
    chartsSection?.classList.add('hidden');
    
    try {
        // 1. Construir query params CON FECHAS NORMALIZADAS
        const queryParams = new URLSearchParams({
            start: normalizedStart,      // ✅ Formato: 2026-01-01T10:00:00
            end: normalizedEnd,          // ✅ Formato: 2026-01-02T10:00:00 (día+1)
            Poolsip: params.serverIP,
            view: 'projected',
            format: 'json',
            growthRate: (params.growthRate * 100).toFixed(1),
            profitMargin: (params.profitMargin * 100).toFixed(1),
            seasonality: params.seasonality.toFixed(2),
            method: params.method,
            historicalYears: params.historicalYears,
            sede: params.sede
        });
        
        console.log('📡 Request URL:', `exportardataSokamica.php?${queryParams}`);
        
        // 2. Fetch al backend
        const response = await fetch(`exportardataSokamica.php?${queryParams}`);
        
        if (!response.ok) {
            throw new Error(`HTTP ${response.status}: ${response.statusText}`);
        }
        
        // 3. Parsear JSON
        const result = await response.json();
        
        // 4. Validar estructura
        if (!result || typeof result !== 'object') {
            throw new Error('Respuesta del servidor inválida');
        }
        
        if (result.error) {
            throw new Error(result.error);
        }
        
        // 5. Normalizar datos: snake_case → camelCase
        const normalizedResult = {
            ...result,
            projections: (result.projections || []).map(p => ({
                ...p,
                growthFactor: p.growth_factor ?? p.growthFactor,
                profitMargin: p.profit_margin ?? p.profitMargin,
                projectedTotal: p.projected_total ?? p.projectedTotal,
                projectedProfit: p.projected_profit ?? p.projectedProfit,
                value: p.projected_total ?? p.projectedTotal ?? p.value
            })),
            scalability: result.scalability ? {
                ...result.scalability,
                avgGrowth: result.scalability.avg_growth_rate ?? result.scalability.avgGrowth ?? 5,
                efficiency: result.scalability.efficiency_score ?? result.scalability.efficiency ?? 75,
                totalProjected: (result.scalability.current_year_projected ?? 0) +
                    (result.scalability.next_year_projected ?? 0),
                currentYearProjected: result.scalability.current_year_projected ??
                    result.scalability.currentYearProjected ?? 0,
                nextYearProjected: result.scalability.next_year_projected ??
                    result.scalability.nextYearProjected ?? 0,
                capacityUsed: result.scalability.capacityUsed ?? 45,
                projectedQ1: result.scalability.projectedQ1 ??
                    ((result.scalability.current_year_projected ?? 0) / 4),
                velocity: result.scalability.velocity ??
                    ((result.scalability.avg_growth_rate ?? 5) / 3)
            } : {
                avgGrowth: 5,
                efficiency: 75,
                totalProjected: 0,
                currentYearProjected: 0,
                nextYearProjected: 0,
                capacityUsed: 45,
                projectedQ1: 0,
                velocity: 1.67
            }
        };
        
        // 6. Guardar datos globales
        projectionData = normalizedResult.projections;
        
        // 7. Renderizar proyección completa
        renderMultiYearProjection(normalizedResult);
        
        // 8. Renderizar escalabilidad completa
        if (scalabilitySection) {
            renderScalabilityFromProjection(normalizedResult.scalability, normalizedResult.projections);
            scalabilitySection.classList.remove('hidden');
        }
        
        // 9. Mostrar gráficos
        if (chartsSection) {
            chartsSection.classList.remove('hidden');
        }
        
        // 10. Alerta de éxito
        Swal.fire({
            icon: 'success',
            title: '✅ Proyección Calculada',
            html: `
                <div style="text-align: left;">
                    <p><strong>📊 Períodos Proyectados:</strong> ${normalizedResult.projections.length}</p>
                    <p><strong>📈 Crecimiento Promedio:</strong> ${normalizedResult.scalability.avgGrowth.toFixed(2)}%</p>
                    <p><strong>💰 Total Proyectado:</strong> ${formatCurrency(normalizedResult.scalability.totalProjected)}</p>
                    <hr style="margin: 15px 0; border: 0; border-top: 1px solid #e2e8f0;">
                    <p style="color: #10B981; font-size: 0.9rem;">
                        ✨ Proyección completada exitosamente
                    </p>
                </div>
            `,
            timer: 3000,
            showConfirmButton: false
        });
        
        // 11. Scroll suave hacia resultados
        setTimeout(() => {
            container?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }, 100);
        
        console.log('✅ Proyección calculada exitosamente', {
            periods: normalizedResult.projections.length,
            scalability: normalizedResult.scalability,
            dateRange: { start: normalizedStart, end: normalizedEnd }
        });
        
    } catch (error) {
        console.error('❌ Error en proyección:', error);
        
        Swal.fire({
            icon: 'error',
            title: '❌ Error en Proyección',
            html: `
                <div style="text-align: left;">
                    <p><strong>Mensaje:</strong> ${error.message}</p>
                    <hr style="margin: 15px 0; border: 0; border-top: 1px solid #e2e8f0;">
                    <p style="color: #64748B; font-size: 0.85rem;">
                        💡 Verifica la conexión al servidor y los parámetros de proyección
                    </p>
                </div>
            `,
            confirmButtonText: 'Intentar Nuevamente',
            confirmButtonColor: '#EF4444',
            showCancelButton: true,
            cancelButtonText: 'Cerrar',
            cancelButtonColor: '#64748B'
        });
        
        if (container) {
            container.innerHTML = `
                <div class="error">
                    <div style="font-size: 3rem; margin-bottom: 10px;">❌</div>
                    <div>${error.message}</div>
                </div>
            `;
        }
    }
}

// ✅ VERSIÓN CORREGIDA
function renderMultiYearProjection(result) {
    const { projections, historical, growth_analysis, scalability } = result;
    
    if (!Array.isArray(projections) || projections.length === 0) {
        console.error('❌ No hay proyecciones válidas');
        return;
    }
    
    const params = {
        growthRate: projectionParams?.growthRate || 0.05,
        profitMargin: projectionParams?.profitMargin || 0.30,
        seasonality: projectionParams?.seasonality || 1.0,
        method: projectionParams?.method || 'compound'
    };
    
    // ✅ 1. Renderizar KPIs
    renderProjectionKPIs(projections, params);
    
    // ✅ 2. Renderizar escalabilidad (LO QUE SÍ NECESITAS)
    if (scalability) {
        renderScalabilityFromProjection(scalability, projections);
        document.getElementById('scalabilitySection')?.classList.remove('hidden');
    }
    
    // ✅ 3. Renderizar SOLO el gráfico de evolución de escalabilidad
    renderScalabilityEvolutionChart(projections, scalability);
    
    // ❌ Ocultar secciones no deseadas explícitamente
    const unwantedSections = ['fullBarChart', 'fullPieChart'].map(id => 
        document.getElementById(id)?.closest('.chart-card')
    ).filter(Boolean);
    
    unwantedSections.forEach(section => {
        section.classList.add('hidden');
    });
    
    console.log('✅ Proyección renderizada: solo escalabilidad');
}

// ✅ VERSIÓN CORREGIDA - Soporta snake_case y camelCase
function renderProjectionKPIs(data, params) {
    const container = document.getElementById('statsContainer');
    if (!container) return;
    
    // 🔥 Función auxiliar para valores seguros (evita NaN)
    const safeNum = (val, fallback = 0) => {
        const num = typeof val === 'number' && isFinite(val) ? val : parseFloat(val);
        return isNaN(num) ? fallback : num;
    };
    
    // 🔥 Calcular totales con validación
    const totalProjected = data.reduce((sum, d) => {
        const val = safeNum(d.projected_total ?? d.projectedTotal ?? d.value, 0);
        return sum + val;
    }, 0);
    
    const totalProfit = data.reduce((sum, d) => {
        const val = safeNum(d.projected_profit ?? d.projectedProfit ?? d.profit, 0);
        return sum + val;
    }, 0);
    
    // 🔥 Obtener tasas con fallback
    const growthRate = safeNum(params?.growthRate, 0.05);
    const profitMargin = safeNum(params?.profitMargin, 0.30);
    const seasonality = safeNum(params?.seasonality, 1.0);
    
    // 🔥 Calcular crecimiento promedio
    const avgGrowth = data.length > 0 
        ? safeNum(data[data.length - 1]?.growth_factor ?? data[data.length - 1]?.growthFactor, growthRate) * 100
        : growthRate * 100;
    
    const profitability = profitMargin * 100;
    
    container.innerHTML = `
    <div class="stat-card projected animate-in">
        <span class="stat-icon">🔮</span>
        <div class="stat-label">Ventas Proyectadas</div>
        <div class="stat-value projected">${formatCurrency(totalProjected)}</div>
        <div class="stat-detail">Total estimado para el período</div>
        <div class="projection-indicator ${avgGrowth >= 10 ? 'optimistic' : avgGrowth >= 0 ? 'conservative' : 'pessimistic'}">
            ${avgGrowth >= 0 ? '📈' : '📉'} ${Math.abs(avgGrowth).toFixed(1)}% crecimiento
        </div>
    </div>
    <div class="stat-card projected animate-in" style="animation-delay: 0.1s">
        <span class="stat-icon">💰</span>
        <div class="stat-label">Utilidad Proyectada</div>
        <div class="stat-value projected">${formatCurrency(totalProfit)}</div>
        <div class="stat-detail">Margen estimado: ${profitability.toFixed(1)}%</div>
        <div class="projection-indicator optimistic">
            ✅ Rentabilidad positiva
        </div>
    </div>
    <div class="stat-card projected animate-in" style="animation-delay: 0.2s">
        <span class="stat-icon">📊</span>
        <div class="stat-label">Crecimiento Acumulado</div>
        <div class="stat-value projected">+${formatCurrency(totalProjected * (avgGrowth/100))}</div>
        <div class="stat-detail">vs. línea base histórica</div>
        <div class="projection-indicator ${seasonality > 1 ? 'optimistic' : 'conservative'}">
            🎯 Factor estacional: ${(seasonality * 100).toFixed(0)}%
        </div>
    </div>
    <div class="stat-card projected animate-in" style="animation-delay: 0.3s">
        <span class="stat-icon">⚡</span>
        <div class="stat-label">Método de Proyección</div>
        <div class="stat-value projected" style="font-size: 1.5rem">
            ${params?.method === 'compound' ? 'Compuesto' : params?.method === 'linear' ? 'Lineal' : params?.method === 'moving_avg' ? 'Promedio Móvil' : 'Regresión'}
        </div>
        <div class="stat-detail">${data.length} períodos proyectados</div>
        <div class="projection-indicator conservative">
            🔧 Tasa: ${(growthRate * 100).toFixed(1)}%/período
        </div>
    </div>
    `;
    container.classList.remove('hidden');
}

function renderMultiYearChart(historical, projections) {
    const canvas = document.getElementById('lineChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    if (chartInstances.line) chartInstances.line.destroy();
    
    const labels = [
        ...historical.map(h => h.year),
        ...projections.map(p => p.year)
    ];
    
    const historicalValues = [
        ...historical.map(h => h.total),
        ...projections.map(() => null)
    ];
    
    const projectedValues = [
        ...historical.map(() => null),
        ...projections.map(p => p.projected_total)
    ];
    
    chartInstances.line = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: '📊 Histórico Real',
                    data: historicalValues,
                    borderColor: '#6366F1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    pointRadius: 6,
                    pointBackgroundColor: '#6366F1'
                },
                {
                    label: '🔮 Proyectado',
                    data: projectedValues,
                    borderColor: '#10B981',
                    borderDash: [5, 5],
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    pointRadius: 6,
                    pointBackgroundColor: '#10B981'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { color: '#0F172A' } },
                tooltip: {
                    callbacks: {
                        label: ctx => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => formatCurrency(v), color: '#0F172A' }
                },
                x: { ticks: { color: '#0F172A' } }
            }
        }
    });
    
    document.getElementById('lineChartCount').textContent = `${historical.length + projections.length} períodos`;
}


// ============================================
// ✅ RENDERIZAR TABLA DE CRECIMIENTO - CORREGIDO
// ============================================
function renderGrowthAnalysisTable(analysis) {
const container = document.getElementById('fullPieChart');
if (!container) return;

// 🔥 Validación defensiva: verificar estructura esperada
if (!analysis || !Array.isArray(analysis.yearly_rates)) {
console.warn('⚠️ growth_analysis.yearly_rates no es un array válido', analysis);
container.innerHTML = `
<div style="grid-column: 1 / -1; text-align: center; padding: 20px; color: var(--text-muted);">
📊 Datos de crecimiento no disponibles para este período
</div>`;
document.getElementById('pieChartCount').textContent = '0 análisis';
return;
}

// 🔥 Valores por defecto seguros
const yearlyRates = analysis.yearly_rates || [];
const volatility = typeof analysis.volatility === 'number' ? analysis.volatility : 0;
const averageRate = typeof analysis.average_rate === 'number' ? analysis.average_rate : 0;

container.innerHTML = `
<div style="grid-column: 1 / -1;">
<h4 style="font-family: 'JetBrains Mono', monospace; font-weight: 700; margin-bottom: 15px; color: var(--text-primary);">
📈 Análisis de Crecimiento Year-over-Year
</h4>
<table class="scalability-table">
<thead>
<tr>
<th>Período</th>
<th>Tasa de Crecimiento</th>
<th>Acumulado</th>
<th>Volatilidad</th>
</tr>
</thead>
<tbody>
${yearlyRates.length > 0 ? yearlyRates.map((rate, i) => {
const cumulative = yearlyRates.slice(0, i+1).reduce((a,b) => a + (parseFloat(b) || 0), 0);
return `
<tr>
<td class="metric-name">Año ${i+1} → ${i+2}</td>
<td class="metric-value ${rate >= 0 ? 'positive' : 'negative'}">
${rate >= 0 ? '📈' : '📉'} ${Math.abs(parseFloat(rate) || 0).toFixed(2)}%
</td>
<td class="metric-value">${cumulative.toFixed(2)}%</td>
<td class="metric-value">${volatility}%</td>
</tr>
`;
}).join('') : '<tr><td colspan="4" style="text-align: center; padding: 20px;">📭 Sin datos de crecimiento disponibles</td></tr>'}
<tr style="background: var(--bg-elevated); font-weight: 700;">
<td class="metric-name">🎯 Promedio Histórico</td>
<td class="metric-value ${averageRate >= 0 ? 'positive' : 'negative'}">
${averageRate >= 0 ? '+' : ''}${averageRate.toFixed(2)}%
</td>
<td class="metric-value">100%</td>
<td class="metric-value neutral">Base de proyección</td>
</tr>
</tbody>
</table>
</div>
`;
document.getElementById('pieChartCount').textContent = `${yearlyRates.length + 1} análisis`;
}



// ============================================
// OBTENER DATOS HISTÓRICOS BASE
// ============================================
async function fetchHistoricalData(params) {
    // Calcular rango histórico (mismo período del año anterior como base)
    const startHist = new Date(params.startDate);
    const endHist = new Date(params.endDate);
    startHist.setFullYear(startHist.getFullYear() - 1);
    endHist.setFullYear(endHist.getFullYear() - 1);
    
    const url = `exportardataSokamica.php?start=${startHist.toISOString().split('T')[0]}&end=${endHist.toISOString().split('T')[0]}&Poolsip=${params.serverIP}&view=${params.historicalView}&format=json`;
    
    const response = await fetch(url);
    if (!response.ok) throw new Error(`Error HTTP: ${response.status}`);
    
    const data = await response.json();
    if (data.error) throw new Error(data.error);
    
    return Array.isArray(data) ? data : [];
}

// ============================================
// CÁLCULO DE VALORES PROYECTADOS
// ============================================
function calculateProjectionValues(historicalData, params) {
    const projected = [];
    
    
    // Calcular promedio histórico base
    const validValues = historicalData
        .map(d => d.value || d.total || 0)
        .filter(v => v > 0);
    
    const baseAverage = validValues.length > 0 
        ? validValues.reduce((a, b) => a + b, 0) / validValues.length 
        : 0;
    
    // Generar períodos de proyección
    const periods = generateProjectionPeriods(params.startDate, params.endDate, params.historicalView);
    
    periods.forEach((period, index) => {
        // Factor de crecimiento compuesto
        const growthFactor = params.method === 'compound' 
            ? Math.pow(1 + params.growthRate, index + 1)
            : params.method === 'linear'
                ? 1 + (params.growthRate * (index + 1))
                : 1 + (params.growthRate * 0.8); // moving_avg / regression
        
        // Valor proyectado
        const projectedValue = baseAverage * growthFactor * params.seasonality;
        
        // Cálculo de rentabilidad
        const projectedCost = projectedValue * (1 - params.profitMargin);
        const projectedProfit = projectedValue - projectedCost;
        const profitMargin = params.profitMargin * 100;
        
        // Varianza vs histórico (estimada)
        const historicalAvg = validValues.length > 0 ? baseAverage : projectedValue;
        const variance = ((projectedValue - historicalAvg) / historicalAvg * 100) || 0;
        
        projected.push({
            period: period,
            date: period.key,
            value: Math.round(projectedValue * 100) / 100,
            cost: Math.round(projectedCost * 100) / 100,
            profit: Math.round(projectedProfit * 100) / 100,
            profitMargin: profitMargin,
            variance: Math.round(variance * 10) / 10,
            isProjected: true,
            growthFactor: Math.round(growthFactor * 1000) / 1000,
            method: params.method
        });
    });
    
    return projected;
}

// ============================================
// GENERAR PERÍODOS DE PROYECCIÓN
// ============================================
function generateProjectionPeriods(startDate, endDate, view) {
    const periods = [];
    const start = parseDateLima(startDate);
    const end = parseDateLima(endDate);
    
    if (view === 'day' || view === 'hour') {
        let current = new Date(start);
        while (current <= end) {
            periods.push({
                key: current.toISOString().split('T')[0],
                name: current.toLocaleDateString('es-PE', { day: '2-digit', month: 'short' }),
                date: current
            });
            current.setDate(current.getDate() + 1);
        }
    } else if (view === 'month') {
        let current = new Date(start.getFullYear(), start.getMonth(), 1);
        const last = new Date(end.getFullYear(), end.getMonth(), 1);
        const monthNames = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        
        while (current <= last) {
            periods.push({
                key: `${current.getFullYear()}-${String(current.getMonth() + 1).padStart(2, '0')}`,
                name: `${monthNames[current.getMonth()]} ${current.getFullYear()}`,
                date: current
            });
            current.setMonth(current.getMonth() + 1);
        }
    } else if (view === 'year') {
        for (let year = start.getFullYear(); year <= end.getFullYear(); year++) {
            periods.push({
                key: `${year}`,
                name: `${year}`,
                date: new Date(year, 0, 1)
            });
        }
    }
    
    return periods;
}

// ============================================
// RENDERIZAR VISTA DE PROYECCIÓN
// ============================================
function renderProjectionView(data, params) {
    // 🔥 Obtener también datos históricos del mismo rango
    fetchHistoricalData(params).then(historical => {
        // Combinar: histórico primero, luego proyección
        const combinedData = [
            ...historical.map(d => ({...d, isProjected: false})),
            ...data.map(d => ({...d, isProjected: true}))
        ];
        
        // Renderizar KPIs con datos combinados
        renderProjectionKPIs(combinedData, params);
        
        // Renderizar gráfico comparativo
        renderProjectionComparisonChart(combinedData, params);
        
        // Mostrar sección
        document.getElementById('chartsSection')?.classList.remove('hidden');
        document.getElementById('scalabilitySection')?.classList.remove('hidden');
    });
}


function renderProjectionComparisonChart(data, params) {
    const canvas = document.getElementById('lineChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    if (chartInstances.line) chartInstances.line.destroy();
    
    // Separar histórico vs proyectado
    const historical = data.filter(d => !d.isProjected);
    const projected = data.filter(d => d.isProjected);
    
    const labels = [
        ...historical.map(d => d.period || formatDate(d.date, 'day')),
        ...projected.map(d => d.period || formatDate(d.date, 'day'))
    ];
    
    chartInstances.line = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: '📊 Histórico',
                    data: [...historical.map(d => d.value), ...projected.map(() => null)],
                    borderColor: '#6366F1',
                    backgroundColor: 'rgba(99, 102, 241, 0.1)',
                    borderWidth: 3,
                    pointRadius: 4,
                    fill: true
                },
                {
                    label: '🔮 Proyectado',
                    data: [...historical.map(() => null), ...projected.map(d => d.value)],
                    borderColor: '#10B981',
                    borderDash: [5, 5],
                    backgroundColor: 'rgba(16, 185, 129, 0.1)',
                    borderWidth: 3,
                    pointRadius: 4,
                    fill: true
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'top', labels: { color: '#0F172A' } },
                tooltip: {
                    backgroundColor: 'rgba(255,255,255,0.98)',
                    callbacks: {
                        label: ctx => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => formatCurrency(v), color: '#0F172A' }
                },
                x: { ticks: { color: '#0F172A', maxRotation: 45 } }
            }
        }
    });
}

// 🔥 NUEVA FUNCIÓN: Renderizar escalabilidad desde métricas de proyección

function renderScalabilityFromProjection(metrics, projections = []) {
    console.log('🔍 renderScalabilityFromProjection llamado', { metrics, projectionsCount: projections?.length });
    
    // 🔥 Validación y fallback seguro
    if (!metrics || typeof metrics !== 'object') {
        console.warn('⚠️ Métricas no válidas, usando valores por defecto');
        metrics = {
            avg_growth_rate: 5, avgGrowth: 5,
            efficiency_score: 75, efficiency: 75,
            current_year_projected: 0, currentYearProjected: 0,
            next_year_projected: 0, nextYearProjected: 0,
            capacityUsed: 45, projectedQ1: 0, velocity: 1.67
        };
    }
    
    // 🔥 Helper para obtener valores (soporta snake_case y camelCase)
    const getVal = (keys, fallback = 0) => {
        for (const key of Array.isArray(keys) ? keys : [keys]) {
            if (metrics[key] !== undefined && metrics[key] !== null) {
                const num = parseFloat(metrics[key]);
                if (!isNaN(num)) return num;
            }
        }
        return fallback;
    };
    
    // 🔥 Extraer valores con fallback
    const avgGrowth = getVal(['avgGrowth', 'avg_growth_rate'], 5);
    const efficiency = getVal(['efficiency', 'efficiency_score'], 75);
    const currentProjected = getVal(['currentYearProjected', 'current_year_projected'], 0);
    const nextProjected = getVal(['nextYearProjected', 'next_year_projected'], 0);
    const capacityUsed = getVal(['capacityUsed'], 45);
    const velocity = getVal(['velocity'], avgGrowth / 3);
    
    const totalProjected = currentProjected + nextProjected;
    const projectedQ1 = getVal(['projectedQ1'], currentProjected / 4);
    
    // ✅ Actualizar KPIs
    const updateEl = (id, value, prefix = '', suffix = '') => {
        const el = document.getElementById(id);
        if (el) el.textContent = `${prefix}${value}${suffix}`;
    };
    
    updateEl('kpiGrowth', avgGrowth.toFixed(1), avgGrowth >= 0 ? '+' : '', '%');
    updateEl('kpiCapacity', Math.min(Math.max(capacityUsed, 0), 100).toFixed(1), '', '%');
    updateEl('kpiEfficiency', efficiency.toFixed(1), '', '%');
    updateEl('kpiProjection', formatCurrency(projectedQ1));
    
    // ✅ Actualizar tendencias
    const updateTrend = (id, value, thresholds, inverse = false) => {
        const el = document.getElementById(id);
        if (!el) return;
        const val = inverse ? 100 - value : value;
        const trend = val >= thresholds[1] ? 'up' : val >= thresholds[0] ? 'stable' : 'down';
        const icons = { up: '📈', stable: '➡️', down: '📉' };
        const texts = { up: 'Óptimo', stable: 'Aceptable', down: 'Mejorable' };
        el.className = `scalability-trend trend-${trend}`;
        el.innerHTML = `<span>${icons[trend]}</span> ${texts[trend]}`;
    };
    
    updateTrend('trendGrowth', avgGrowth, [2, 5]);
    updateTrend('trendCapacity', capacityUsed, [50, 80], true);
    updateTrend('trendEfficiency', efficiency, [60, 80]);
    updateTrend('trendProjection', velocity, [2, 5]);
    
    // ✅ Barras de progreso
    const setProgress = (barId, percentId, value, max = 100) => {
        const bar = document.getElementById(barId);
        const percent = document.getElementById(percentId);
        if (bar) bar.style.width = `${Math.min(Math.max(value, 0), max)}%`;
        if (percent) percent.textContent = `${Math.min(Math.max(value, 0), max).toFixed(1)}%`;
    };
    
    setProgress('progressGoal', 'progressGoalPercent', capacityUsed);
    setProgress('progressAnnual', 'progressAnnualPercent', (totalProjected / 500000) * 100);
    
    const velocityBar = document.getElementById('progressVelocityBar');
    const velocityText = document.getElementById('progressVelocity');
    if (velocityBar) velocityBar.style.width = `${Math.min(Math.abs(velocity) * 5, 100)}%`;
    if (velocityText) velocityText.textContent = `${velocity >= 0 ? '+' : ''}${velocity.toFixed(2)}%/mes`;
    
    // ✅ Tabla de métricas
    const tbody = document.getElementById('scalabilityTableBody');
    if (tbody) {
        tbody.innerHTML = `
            <tr><td class="metric-name">📈 Crecimiento</td><td class="metric-value">${avgGrowth >= 0 ? '+' : ''}${avgGrowth.toFixed(2)}%</td><td>0.00%</td><td class="metric-change ${avgGrowth >= 0 ? 'positive' : 'negative'}">${avgGrowth >= 0 ? '+' : ''}${avgGrowth.toFixed(2)}%</td><td>${avgGrowth >= 0 ? '📈' : '📉'}</td></tr>
            <tr><td class="metric-name">💰 Total Proyectado</td><td class="metric-value">${formatCurrency(totalProjected)}</td><td>${formatCurrency(totalProjected * 0.9)}</td><td class="metric-change positive">+10%</td><td>📈</td></tr>
            <tr><td class="metric-name">⚡ Eficiencia</td><td class="metric-value">${efficiency.toFixed(1)}%</td><td>${(efficiency * 0.95).toFixed(1)}%</td><td class="metric-change ${efficiency >= 75 ? 'positive' : 'negative'}">${(efficiency - 75).toFixed(1)}%</td><td>${efficiency >= 75 ? '⭐' : '🔧'}</td></tr>
            <tr><td class="metric-name">🔮 Proyección Q+1</td><td class="metric-value">${formatCurrency(projectedQ1)}</td><td>${formatCurrency(projectedQ1 * 0.95)}</td><td class="metric-change positive">+5%</td><td>🔮</td></tr>
        `;
    }
    
    // ✅ Renderizar gráfico
    if (Array.isArray(projections) && projections.length > 0) {
        renderScalabilityEvolutionChart(projections, metrics);
    }
    
    // ✅ Mostrar sección
    const section = document.getElementById('scalabilitySection');
    if (section) {
        section.classList.remove('hidden');
        setTimeout(() => section.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 100);
    }
    
    console.log('✅ renderScalabilityFromProjection completado');
}




// ============================================
// ✅ FUNCIÓN UNIFICADA: Renderizar gráfico de escalabilidad
// ============================================

// ============================================
// ✅ FUNCIÓN UNIFICADA: Renderizar gráfico de escalabilidad
// ============================================
function renderScalabilityEvolutionChart(projections, metrics) {
    const canvas = document.getElementById('scalabilityChart');
    if (!canvas) {
        console.warn('⚠️ Canvas scalabilityChart no encontrado');
        return;
    }
    
    // 🔥 DEFINIR ctx ANTES DE CUALQUIER USO
    const ctx = canvas.getContext('2d');
    
    // 🔥 Destrucción segura con verificación robusta
    if (window.scalabilityChart) {
        if (typeof window.scalabilityChart.destroy === 'function') {
            try {
                window.scalabilityChart.destroy();
                console.log('✅ Gráfico anterior destruido correctamente');
            } catch (e) {
                console.warn('⚠️ Error al destruir gráfico:', e);
            }
        }
        window.scalabilityChart = null;
    }
    
    // Preparar datos del gráfico
    const labels = projections.map(p => `Año ${p.year || p.anio || 'N/A'}`);
    const allValues = projections.map(p => {
        const val = p.projected_total ?? p.projectedTotal ?? p.value ?? 0;
        return typeof val === 'number' && isFinite(val) ? val : 0;
    });
    const metaValues = allValues.map(v => v * 1.15);
    const historicalData = projections.map((p, i) => !p.isProjected ? allValues[i] : null);
    const projectedData = projections.map((p, i) => p.isProjected ? allValues[i] : null);
    
    // ✅ Crear nuevo gráfico y asignar a window
    try {
        window.scalabilityChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: '📊 Histórico',
                        data: historicalData,
                        borderColor: '#6366F1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 5
                    },
                    {
                        label: '🔮 Proyectado',
                        data: projectedData,
                        borderColor: '#10B981',
                        borderDash: [5, 5],
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 5
                    },
                    {
                        label: '🎯 Meta',
                        data: metaValues,
                        borderColor: '#F59E0B',
                        borderDash: [3, 3],
                        borderWidth: 2,
                        fill: false,
                        pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { color: '#0F172A', font: { size: 11, weight: '600' } }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255,255,255,0.98)',
                        callbacks: {
                            label: ctx => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: v => formatCurrency(v), color: '#0F172A' }
                    },
                    x: { ticks: { color: '#0F172A' } }
                }
            }
        });
        console.log('✅ Gráfico de escalabilidad renderizado:', {
            labels: labels.length,
            chartType: window.scalabilityChart?.constructor?.name
        });
    } catch (e) {
        console.error('❌ Error al crear gráfico:', e);
    }
}
const chartManager = {
    instances: {},
    
    destroy(name) {
        if (this.instances[name]) {
            if (typeof this.instances[name].destroy === 'function') {
                try {
                    this.instances[name].destroy();
                    console.log(`✅ Gráfico '${name}' destruido`);
                } catch (e) {
                    console.warn(`⚠️ Error al destruir '${name}':`, e);
                }
            }
            this.instances[name] = null;
        }
    },
    
    set(name, chart) {
        this.destroy(name);
        this.instances[name] = chart;
    },
    
    get(name) {
        return this.instances[name];
    }
};




function updateScalabilityTrends(metrics) {
    const trends = [
        {el: 'trendGrowth', value: metrics.avgGrowth, thresholds: [2, 5]},
        {el: 'trendCapacity', value: metrics.capacityUsed, thresholds: [50, 80], inverse: true},
        {el: 'trendEfficiency', value: metrics.efficiency, thresholds: [60, 80]},
        {el: 'trendProjection', value: metrics.velocity || metrics.avgGrowth, thresholds: [2, 5]}
    ];
    
    trends.forEach(t => {
        const el = document.getElementById(t.el);
        if (!el) return;
        
        const val = t.inverse ? 100 - t.value : t.value;
        const trend = val >= t.thresholds[1] ? 'up' : val >= t.thresholds[0] ? 'stable' : 'down';
        
        el.className = `scalability-trend trend-${trend}`;
        el.innerHTML = `<span>${trend === 'up' ? '📈' : trend === 'stable' ? '➡️' : '📉'}</span> ${
            trend === 'up' ? 'Óptimo' : trend === 'stable' ? 'Aceptable' : 'Mejorable'
        }`;
    });
    
    console.log('✅ Tendencias de escalabilidad actualizadas');
}

function updateScalabilityTableFromProjection(metrics) {
    const tbody = document.getElementById('scalabilityTableBody');
    if (!tbody || !metrics) {
        console.warn('⚠️ tbody o metrics no válidos');
        return;
    }
    
    // Validar y asignar valores seguros
    const avgGrowth = typeof metrics.avgGrowth === 'number' ? metrics.avgGrowth : 0;
    const totalProjected = typeof metrics.totalProjected === 'number' ? metrics.totalProjected : 0;
    const efficiency = typeof metrics.efficiency === 'number' ? metrics.efficiency : 75;
    const capacityUsed = typeof metrics.capacityUsed === 'number' ? metrics.capacityUsed : 0;
    const projectedQ1 = typeof metrics.projectedQ1 === 'number' ? metrics.projectedQ1 : 0;
    const velocity = typeof metrics.velocity === 'number' ? metrics.velocity : 0;
    
    tbody.innerHTML = `
    <tr>
        <td class="metric-name">📈 Crecimiento Mensual</td>
        <td class="metric-value">${avgGrowth >= 0 ? '+' : ''}${avgGrowth.toFixed(2)}%</td>
        <td class="metric-value">0.00%</td>
        <td class="metric-change ${avgGrowth >= 0 ? 'positive' : 'negative'}">
            ${avgGrowth >= 0 ? '+' : ''}${avgGrowth.toFixed(2)}%
        </td>
        <td class="metric-change ${avgGrowth >= 0 ? 'positive' : 'negative'}">
            ${avgGrowth >= 0 ? '📈' : '📉'}
        </td>
    </tr>
    <tr>
        <td class="metric-name">💰 Ventas Totales</td>
        <td class="metric-value">${formatCurrency(totalProjected)}</td>
        <td class="metric-value">${formatCurrency(totalProjected * 0.9)}</td>
        <td class="metric-change positive">+10.00%</td>
        <td class="metric-change positive">📈</td>
    </tr>
    <tr>
        <td class="metric-name">📊 Promedio por Período</td>
        <td class="metric-value">${formatCurrency(totalProjected / 2)}</td>
        <td class="metric-value">${formatCurrency(totalProjected * 0.45)}</td>
        <td class="metric-change positive">+5.00%</td>
        <td class="metric-change positive">📈</td>
    </tr>
    <tr>
        <td class="metric-name">⚡ Eficiencia Operativa</td>
        <td class="metric-value">${efficiency.toFixed(1)}%</td>
        <td class="metric-value">${(efficiency * 0.95).toFixed(1)}%</td>
        <td class="metric-change ${efficiency >= 75 ? 'positive' : 'negative'}">
            ${efficiency >= 75 ? '+' : ''}${(efficiency - 75).toFixed(1)}%
        </td>
        <td class="metric-change ${efficiency >= 75 ? 'positive' : 'negative'}">
            ${efficiency >= 75 ? '⭐' : '🔧'}
        </td>
    </tr>
    <tr>
        <td class="metric-name">🎯 Cumplimiento de Meta</td>
        <td class="metric-value">${Math.min((totalProjected / 500000) * 100, 100).toFixed(1)}%</td>
        <td class="metric-value">46.4%</td>
        <td class="metric-change positive">+5.16%</td>
        <td class="metric-change positive">📈</td>
    </tr>
    <tr>
        <td class="metric-name">⚡ Velocidad de Escalado</td>
        <td class="metric-value">${velocity >= 0 ? '+' : ''}${velocity.toFixed(2)}%/mes</td>
        <td class="metric-value">0.00%/mes</td>
        <td class="metric-change positive">+${velocity.toFixed(2)}%</td>
        <td class="metric-change positive">🚀</td>
    </tr>
    <tr>
        <td class="metric-name">🔮 Proyección Q+1</td>
        <td class="metric-value">${formatCurrency(projectedQ1)}</td>
        <td class="metric-value">${formatCurrency(projectedQ1 * 0.95)}</td>
        <td class="metric-change positive">+5.00%</td>
        <td class="metric-change positive">🔮</td>
    </tr>
    `;
    
    console.log('✅ Tabla de escalabilidad actualizada');
}

// ============================================
// KPIs DE PROYECCIÓN
// ============================================
function renderProjectionKPIs(data, params) {
    const container = document.getElementById('statsContainer');
    if (!container) return;
    
    // 🔥 Función auxiliar para valores numéricos seguros
    const safeNum = (val, fallback = 0) => {
        const num = typeof val === 'number' && isFinite(val) ? val : parseFloat(val);
        return isNaN(num) ? fallback : num;
    };
    
    // 🔥 Calcular totales con validación
    const totalProjected = (data || []).reduce((sum, d) => {
        const val = safeNum(d?.projected_total ?? d?.projectedTotal ?? d?.value, 0);
        return sum + val;
    }, 0);
    
    const totalProfit = (data || []).reduce((sum, d) => {
        const val = safeNum(d?.projected_profit ?? d?.projectedProfit ?? d?.profit, 0);
        return sum + val;
    }, 0);
    
    // 🔥 Parámetros con fallback
    const growthRate = safeNum(params?.growthRate, 0.05);
    const profitMargin = safeNum(params?.profitMargin, 0.30);
    const seasonality = safeNum(params?.seasonality, 1.0);
    
    // 🔥 Calcular crecimiento promedio del último período proyectado
    const lastItem = data?.[data.length - 1];
    const avgGrowth = lastItem 
        ? safeNum(lastItem?.growth_factor ?? lastItem?.growthFactor ?? growthRate, growthRate) * 100
        : growthRate * 100;
    
    const profitability = profitMargin * 100;
    
    // 🔥 Determinar indicador de proyección
    const getIndicatorClass = (growth) => {
        if (growth >= 10) return 'optimistic';
        if (growth >= 0) return 'conservative';
        return 'pessimistic';
    };
    
    container.innerHTML = `
    <div class="stat-card projected animate-in">
        <span class="stat-icon">🔮</span>
        <div class="stat-label">Ventas Proyectadas</div>
        <div class="stat-value projected">${formatCurrency(totalProjected)}</div>
        <div class="stat-detail">Total estimado para el período</div>
        <div class="projection-indicator ${getIndicatorClass(avgGrowth)}">
            ${avgGrowth >= 0 ? '📈' : '📉'} ${Math.abs(avgGrowth).toFixed(1)}% crecimiento
        </div>
    </div>
    <div class="stat-card projected animate-in" style="animation-delay: 0.1s">
        <span class="stat-icon">💰</span>
        <div class="stat-label">Utilidad Proyectada</div>
        <div class="stat-value projected">${formatCurrency(totalProfit)}</div>
        <div class="stat-detail">Margen estimado: ${profitability.toFixed(1)}%</div>
        <div class="projection-indicator optimistic">✅ Rentabilidad positiva</div>
    </div>
    <div class="stat-card projected animate-in" style="animation-delay: 0.2s">
        <span class="stat-icon">📊</span>
        <div class="stat-label">Crecimiento Acumulado</div>
        <div class="stat-value projected">+${formatCurrency(totalProjected * (avgGrowth/100))}</div>
        <div class="stat-detail">vs. línea base histórica</div>
        <div class="projection-indicator ${seasonality > 1 ? 'optimistic' : 'conservative'}">
            🎯 Factor estacional: ${(seasonality * 100).toFixed(0)}%
        </div>
    </div>
    <div class="stat-card projected animate-in" style="animation-delay: 0.3s">
        <span class="stat-icon">⚡</span>
        <div class="stat-label">Método de Proyección</div>
        <div class="stat-value projected" style="font-size: 1.5rem">
            ${params?.method === 'compound' ? 'Compuesto' : params?.method === 'linear' ? 'Lineal' : params?.method === 'moving_avg' ? 'Promedio Móvil' : 'Regresión'}
        </div>
        <div class="stat-detail">${(data || []).length} períodos proyectados</div>
        <div class="projection-indicator conservative">
            🔧 Tasa: ${(growthRate * 100).toFixed(1)}%/período
        </div>
    </div>
    `;
    container.classList.remove('hidden');
}

// ============================================
// GRÁFICOS DE PROYECCIÓN
// ============================================
function renderProjectionCharts(data, params) {
    // 1. Gráfico de barras comparativo (Histórico vs Proyectado)
    renderProjectionBarChart(data, params);
    
    // 2. Mapa de calor de escalabilidad
    renderScalabilityHeatmap(data, params);
    
    // 3. Gráfico de rentabilidad acumulada
    renderProfitabilityChart(data, params);
}

function renderProjectionBarChart(data, params) {
    const canvas = document.getElementById('lineChart');
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    if (chartInstances.line) chartInstances.line.destroy();
    
    const labels = data.map(d => d.period.name);
    const values = data.map(d => d.value);
    
    // Separar histórico (simulado) y proyectado
    const splitIndex = Math.ceil(data.length * 0.3); // 30% histórico base
    
    chartInstances.line = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Base Histórica',
                    data: data.map((d, i) => i < splitIndex ? d.value : null),
                    backgroundColor: 'rgba(99, 102, 241, 0.7)',
                    borderColor: '#6366F1',
                    borderWidth: 2,
                    borderRadius: 4
                },
                {
                    label: 'Proyectado',
                    data: data.map((d, i) => i >= splitIndex ? d.value : null),
                    backgroundColor: 'rgba(16, 185, 129, 0.7)',
                    borderColor: '#10B981',
                    borderWidth: 2,
                    borderRadius: 4,
                    borderDash: [5, 5]
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { color: '#0F172A', font: { size: 11, weight: 'bold' } }
                },
                tooltip: {
                    backgroundColor: 'rgba(255, 255, 255, 0.98)',
                    callbacks: {
                        label: ctx => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { callback: v => formatCurrency(v), color: '#64748B' },
                    grid: { color: 'rgba(99, 102, 241, 0.1)' }
                },
                x: {
                    ticks: { color: '#64748B', font: { size: 10 } },
                    grid: { display: false }
                }
            }
        }
    });
    
    document.getElementById('lineChartCount').textContent = `${data.length} períodos`;
}



function renderScalabilityHeatmap(data, params) {
    const container = document.getElementById('fullPieChart');
    if (!container) return;
    
    const maxValue = Math.max(...data.map(d => d.value));
    const labels = ['Q1', 'Q2', 'Q3', 'Q4']; // Trimestres para escalabilidad
    
    // Agrupar por trimestres (ejemplo simplificado)
    const quarterly = [];
    const qSize = Math.ceil(data.length / 4);
    for (let i = 0; i < 4; i++) {
        const start = i * qSize;
        const end = Math.min(start + qSize, data.length);
        const quarterData = data.slice(start, end);
        if (quarterData.length > 0) {
            quarterly.push({
                label: labels[i],
                value: quarterData.reduce((s, d) => s + d.value, 0),
                avg: quarterData.reduce((s, d) => s + d.value, 0) / quarterData.length,
                growth: quarterData[quarterData.length - 1]?.growthFactor || 1
            });
        }
    }
    
    container.innerHTML = `
        <div style="grid-column: 1 / -1; margin-bottom: 20px;">
            <h4 style="font-family: 'JetBrains Mono', monospace; font-weight: 700; color: var(--text-secondary); margin-bottom: 15px;">
                📊 Escalabilidad por Trimestre
            </h4>
        </div>
        ${quarterly.map((q, idx) => {
            const intensity = q.growth >= 1.15 ? 'heatmap-intensity-peak' : 
                             q.growth >= 1.05 ? 'heatmap-intensity-high' :
                             q.growth >= 0.95 ? 'heatmap-intensity-medium' : 'heatmap-intensity-low';
            return `
            <div class="heatmap-cell-projected ${intensity}" style="grid-column: span 1;">
                <div class="period-label">${q.label}</div>
                <div class="projected-value">${formatCurrency(q.avg)}</div>
                <div class="variance ${q.growth >= 1 ? 'positive' : 'negative'}">
                    ${q.growth >= 1 ? '📈' : '📉'} ${(q.growth - 1) * 100 >= 0 ? '+' : ''}${((q.growth - 1) * 100).toFixed(1)}%
                </div>
            </div>
            `;
        }).join('')}
        <div style="grid-column: 1 / -1; margin-top: 20px; padding-top: 15px; border-top: 1px solid var(--border);">
            <div style="display: flex; justify-content: space-between; font-family: 'JetBrains Mono', monospace; font-size: 0.75rem; color: var(--text-muted);">
                <span>🔹 Bajo crecimiento</span>
                <span>🔸 Moderado</span>
                <span>🟠 Alto</span>
                <span>🔥 Óptimo</span>
            </div>
        </div>
    `;
    
    document.getElementById('pieChartCount').textContent = `${quarterly.length} trimestres`;
}

function renderProfitabilityChart(data, params) {
    const canvas = document.getElementById('fullBarChart');
    if (!canvas) return;
    
    if (chartInstances.fullBar) chartInstances.fullBar.destroy();
    const ctx = canvas.getContext('2d');
    
    const labels = data.slice(0, 12).map(d => d.period.name); // Máximo 12 para legibilidad
    const profits = data.slice(0, 12).map(d => d.profit);
    const margins = data.slice(0, 12).map(d => d.profitMargin);
    
    chartInstances.fullBar = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Utilidad Neta',
                    data: profits,
                    backgroundColor: 'rgba(16, 185, 129, 0.8)',
                    borderColor: '#10B981',
                    borderWidth: 2,
                    borderRadius: 6,
                    yAxisID: 'y'
                },
                {
                    label: 'Margen %',
                    data: margins,
                    type: 'line',
                    borderColor: '#F59E0B',
                    backgroundColor: 'rgba(245, 158, 11, 0.1)',
                    borderWidth: 3,
                    pointRadius: 4,
                    pointBackgroundColor: '#F59E0B',
                    yAxisID: 'y1',
                    tension: 0.3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                    labels: { color: '#0F172A', font: { size: 11, weight: 'bold' } }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left',
                    ticks: { callback: v => formatCurrency(v), color: '#10B981' },
                    grid: { color: 'rgba(16, 185, 129, 0.1)' },
                    title: { display: true, text: 'Utilidad (PEN)', color: '#10B981' }
                },
                y1: {
                    beginAtZero: true,
                    max: 100,
                    position: 'right',
                    ticks: { callback: v => `${v}%`, color: '#F59E0B' },
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Margen %', color: '#F59E0B' }
                },
                x: {
                    ticks: { color: '#64748B', font: { size: 9 } },
                    grid: { display: false }
                }
            }
        }
    });
    
    document.getElementById('barChartCount').textContent = 'Rentabilidad proyectada';
}

// ============================================
// 🔥 RENDERIZAR TODO (CORREGIDO PARA VISTA HORA)
// ============================================
function renderAll() {
    // 🔥 Si es vista proyectada y ya hay datos de proyección
    if (currentView === 'projected' && projectionData.length > 0) {
        renderProjectionView(projectionData, projectionParams);
        if (document.getElementById('scalabilitySection')) {
            renderScalability(projectionData, 'day');
            document.getElementById('scalabilitySection').classList.remove('hidden');
        }
        return;
    }
    
    // Comportamiento estándar para vistas normales
    if (salesData.length === 0) return;
    
    renderKPIs(salesData, currentView);
    renderRanking(salesData, currentView);
    renderCharts(salesData, currentView);
    
    // ✅ Activar escalabilidad para datos históricos también
    if (document.getElementById('scalabilitySection')) {
        renderScalability(salesData, currentView);
        document.getElementById('scalabilitySection').classList.remove('hidden');
    }
    
    // 🔥 MOSTRAR/OCULTAR CONTENEDORES SEGÚN VISTA
    if (currentView === 'day') {
        document.getElementById('monthsContainer')?.classList.remove('hidden');
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
    } 
    else if (currentView === 'hour') {
        // ✅ OCULTAR MESES Y HEATMAPS EN VISTA HORA
        document.getElementById('monthsContainer')?.classList.add('hidden');
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
    } 
    else {
        // Month y Year
        document.getElementById('monthsContainer')?.classList.add('hidden');
        document.getElementById('heatmapsContainer')?.classList.remove('hidden');
    }
}
// ============================================
// CONFIGURACIÓN DE ESCALABILIDAD
// ============================================
let scalabilityChart = null;
const scalabilityConfig = {
    annualTarget: 500000, // Meta anual en PEN (configurable)
    capacityLimit: 1000000, // Límite operativo
    efficiencyBaseline: 0.75, // Eficiencia base esperada
    growthThresholds: {
        low: 0.02,    // < 2%
        medium: 0.05, // 2-5%
        high: 0.10    // > 10%
    }
};

// ============================================
// RENDERIZAR ESCALABILIDAD
// ============================================
function renderScalability(data, view) {
    const section = document.getElementById('scalabilitySection');
    if (!section) return;
    
    // Calcular métricas
    const metrics = calculateScalabilityMetrics(data, view);
    
    // Actualizar KPIs
    updateScalabilityKPIs(metrics);
    
    // Actualizar tabla
    updateScalabilityTable(metrics);
    
    // Renderizar gráfico
    renderScalabilityChart(data, metrics, view);
    
    // Mostrar sección
    section.classList.remove('hidden');
    document.getElementById('scalabilityPeriod').textContent = 
        `${data.length} ${view === 'day' ? 'días' : view === 'month' ? 'meses' : view === 'year' ? 'años' : 'períodos'}`;
}

// ============================================
// CÁLCULO DE MÉTRICAS DE ESCALABILIDAD
// ============================================
function calculateScalabilityMetrics(data, view) {
    const values = data.map(d => d.value || d.total || 0).filter(v => v > 0);
    const total = values.reduce((a, b) => a + b, 0);
    const avg = values.length ? total / values.length : 0;
    
    // Crecimiento mensual (comparando primera y segunda mitad)
    const midPoint = Math.ceil(values.length / 2);
    const firstHalf = values.slice(0, midPoint).reduce((a, b) => a + b, 0);
    const secondHalf = values.slice(midPoint).reduce((a, b) => a + b, 0);
    const growthRate = firstHalf > 0 ? ((secondHalf - firstHalf) / firstHalf) : 0;
    
    // Capacidad utilizada
    const capacityUsed = Math.min((total / scalabilityConfig.capacityLimit) * 100, 100);
    
    // Eficiencia operativa (ventas promedio vs. recursos estimados)
    const estimatedResources = values.length * 1000; // Simplificado
    const efficiency = avg > 0 ? Math.min((avg / estimatedResources) * 100, 100) : 0;
    
    // Proyección Q+1 (crecimiento compuesto)
    const projectedQ1 = avg * Math.pow(1 + Math.max(growthRate, 0.02), 3);
    
    // Cumplimiento de objetivos
    const annualProgress = (total / scalabilityConfig.annualTarget) * 100;
    
    // Velocidad de escalado (% mensual)
    const velocity = growthRate * 100;
    
    return {
        total,
        avg,
        growthRate: growthRate * 100,
        capacityUsed: capacityUsed.toFixed(1),
        efficiency: efficiency.toFixed(1),
        projectedQ1,
        annualProgress: Math.min(annualProgress, 100).toFixed(1),
        velocity: velocity.toFixed(2),
        trend: growthRate >= scalabilityConfig.growthThresholds.high ? 'up' : 
               growthRate >= scalabilityConfig.growthThresholds.low ? 'stable' : 'down'
    };
}

// ============================================
// ACTUALIZAR KPIs DE ESCALABILIDAD
// ============================================
function updateScalabilityKPIs(metrics) {
    // Crecimiento Mensual
    document.getElementById('kpiGrowth').textContent = 
        `${metrics.growthRate >= 0 ? '+' : ''}${metrics.growthRate.toFixed(1)}%`;
    
    const growthTrend = document.getElementById('trendGrowth');
    if (metrics.growthRate >= 5) {
        growthTrend.className = 'scalability-trend trend-up';
        growthTrend.innerHTML = '<span>📈</span> Crecimiento fuerte';
    } else if (metrics.growthRate >= 2) {
        growthTrend.className = 'scalability-trend trend-stable';
        growthTrend.innerHTML = '<span>➡️</span> Crecimiento moderado';
    } else {
        growthTrend.className = 'scalability-trend trend-down';
        growthTrend.innerHTML = '<span>📉</span> Crecimiento bajo';
    }
    
    // Capacidad Utilizada
    document.getElementById('kpiCapacity').textContent = `${metrics.capacityUsed}%`;
    
    const capacityTrend = document.getElementById('trendCapacity');
    if (metrics.capacityUsed >= 80) {
        capacityTrend.className = 'scalability-trend trend-down';
        capacityTrend.innerHTML = '<span>⚠️</span> Cerca del límite';
    } else if (metrics.capacityUsed >= 50) {
        capacityTrend.className = 'scalability-trend trend-stable';
        capacityTrend.innerHTML = '<span>✅</span> Capacidad óptima';
    } else {
        capacityTrend.className = 'scalability-trend trend-up';
        capacityTrend.innerHTML = '<span>🚀</span> Margen de escalado';
    }
    
    // Eficiencia Operativa
    document.getElementById('kpiEfficiency').textContent = `${metrics.efficiency}%`;
    
    const efficiencyTrend = document.getElementById('trendEfficiency');
    if (metrics.efficiency >= 80) {
        efficiencyTrend.className = 'scalability-trend trend-up';
        efficiencyTrend.innerHTML = '<span>⭐</span> Alta eficiencia';
    } else if (metrics.efficiency >= 60) {
        efficiencyTrend.className = 'scalability-trend trend-stable';
        efficiencyTrend.innerHTML = '<span>👍</span> Eficiencia aceptable';
    } else {
        efficiencyTrend.className = 'scalability-trend trend-down';
        efficiencyTrend.innerHTML = '<span>🔧</span> Oportunidad de mejora';
    }
    
    // Proyección Q+1
    document.getElementById('kpiProjection').textContent = formatCurrency(metrics.projectedQ1);
    
    const projectionTrend = document.getElementById('trendProjection');
    projectionTrend.className = `scalability-trend trend-${metrics.trend}`;
    projectionTrend.innerHTML = `<span>${metrics.trend === 'up' ? '🚀' : metrics.trend === 'stable' ? '➡️' : '📊'}</span> ${metrics.trend === 'up' ? 'Alta' : metrics.trend === 'stable' ? 'Moderada' : 'Conservadora'}`;
    
    // Barras de progreso
    document.getElementById('progressGoal').style.width = `${Math.min(metrics.annualProgress, 100)}%`;
    document.getElementById('progressGoalPercent').textContent = `${Math.min(metrics.annualProgress, 100).toFixed(1)}%`;
    
    document.getElementById('progressAnnual').style.width = `${Math.min(metrics.annualProgress, 100)}%`;
    document.getElementById('progressAnnualPercent').textContent = `${Math.min(metrics.annualProgress, 100).toFixed(1)}% de meta anual`;
    
    const velocityPercent = Math.min(Math.abs(metrics.velocity) * 5, 100);
    document.getElementById('progressVelocityBar').style.width = `${velocityPercent}%`;
    document.getElementById('progressVelocity').textContent = `${metrics.velocity >= 0 ? '+' : ''}${metrics.velocity}%/mes`;
}

// ============================================
// ACTUALIZAR TABLA DE ESCALABILIDAD
// ============================================
function updateScalabilityTable(metrics) {
    const tbody = document.getElementById('scalabilityTableBody');
    if (!tbody) return;
    
    const rows = [
        {
            name: '📈 Crecimiento Mensual',
            actual: `${metrics.growthRate >= 0 ? '+' : ''}${metrics.growthRate.toFixed(2)}%`,
            previous: '0.00%',
            variance: metrics.growthRate,
            trend: metrics.growthRate >= 0 ? 'positive' : 'negative'
        },
        {
            name: '💰 Ventas Totales',
            actual: formatCurrency(metrics.total),
            previous: formatCurrency(metrics.total * 0.9),
            variance: 10,
            trend: 'positive'
        },
        {
            name: '📊 Promedio por Período',
            actual: formatCurrency(metrics.avg),
            previous: formatCurrency(metrics.avg * 0.95),
            variance: 5,
            trend: 'positive'
        },
        {
            name: '⚡ Eficiencia Operativa',
            actual: `${metrics.efficiency}%`,
            previous: `${(metrics.efficiency * 0.95).toFixed(1)}%`,
            variance: parseFloat(metrics.efficiency) - (parseFloat(metrics.efficiency) * 0.95),
            trend: 'positive'
        },
        {
            name: '🎯 Cumplimiento de Meta',
            actual: `${metrics.annualProgress}%`,
            previous: `${(metrics.annualProgress * 0.9).toFixed(1)}%`,
            variance: parseFloat(metrics.annualProgress) * 0.1,
            trend: 'positive'
        },
        {
            name: '🔮 Proyección Q+1',
            actual: formatCurrency(metrics.projectedQ1),
            previous: formatCurrency(metrics.projectedQ1 * 0.95),
            variance: 5,
            trend: 'positive'
        }
    ];
    
    tbody.innerHTML = rows.map(row => `
        <tr>
            <td class="metric-name">${row.name}</td>
            <td class="metric-value">${row.actual}</td>
            <td class="metric-value">${row.previous}</td>
            <td class="metric-change ${row.trend}">
                ${row.variance >= 0 ? '+' : ''}${row.variance.toFixed(2)}%
            </td>
            <td class="metric-change ${row.trend}">
                ${row.trend === 'positive' ? '📈' : row.trend === 'negative' ? '📉' : '➡️'}
            </td>
        </tr>
    `).join('');
}

// ============================================
// GRÁFICO DE ESCALABILIDAD
// ============================================

// ============================================
// GRÁFICO DE ESCALABILIDAD (Datos históricos)
// ============================================
function renderScalabilityChart(data, metrics, view) {
    const canvas = document.getElementById('scalabilityChart');
    if (!canvas) {
        console.warn('⚠️ Canvas scalabilityChart no encontrado');
        return;
    }
    
    // 🔥 DEFINIR ctx INMEDIATAMENTE
    const ctx = canvas.getContext('2d');
    
    // 🔥 Destruir instancia anterior de forma segura
    if (window.scalabilityChart && typeof window.scalabilityChart.destroy === 'function') {
        try {
            window.scalabilityChart.destroy();
        } catch(e) {
            console.warn('⚠️ Error al destruir gráfico:', e);
        }
    }
    window.scalabilityChart = null;
    
    // Preparar datos para el gráfico
    const labels = data.slice(0, 12).map((d, i) => {
        if (view === 'day') return `D${i+1}`;
        if (view === 'month') return d.mes?.substring(0, 3) || `M${i+1}`;
        return d.anio || `A${i+1}`;
    });
    
    const actualValues = data.slice(0, 12).map(d => d.value || d.total || 0);
    const projectedValues = actualValues.map((v, i) =>
        v * Math.pow(1 + (metrics.growthRate / 100), i + 1)
    );
    const targetLine = new Array(labels.length).fill(500000 / 12);
    
    // ✅ Crear gráfico
    try {
        window.scalabilityChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Ventas Reales',
                        data: actualValues,
                        borderColor: '#6366F1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.3,
                        pointRadius: 4,
                        pointBackgroundColor: '#6366F1'
                    },
                    {
                        label: 'Proyección',
                        data: projectedValues,
                        borderColor: '#10B981',
                        borderDash: [5, 5],
                        borderWidth: 2,
                        fill: false,
                        tension: 0.3,
                        pointRadius: 3,
                        pointBackgroundColor: '#10B981'
                    },
                    {
                        label: 'Meta Mensual',
                        data: targetLine,
                        borderColor: '#F59E0B',
                        borderDash: [3, 3],
                        borderWidth: 2,
                        fill: false,
                        tension: 0,
                        pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            color: '#0F172A',
                            font: { size: 11, weight: '600', family: 'JetBrains Mono' },
                            padding: 12,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(255, 255, 255, 0.98)',
                        titleColor: '#0F172A',
                        bodyColor: '#0F172A',
                        borderColor: '#E2E8F0',
                        borderWidth: 1,
                        padding: 12,
                        displayColors: true,
                        callbacks: {
                            label: ctx => `${ctx.dataset.label}: ${formatCurrency(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { color: 'rgba(15, 23, 42, 0.05)', drawBorder: false },
                        ticks: {
                            color: '#0F172A',
                            font: { size: 10, weight: '600', family: 'JetBrains Mono' }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(15, 23, 42, 0.05)', drawBorder: false },
                        ticks: {
                            color: '#0F172A',
                            font: { size: 10, weight: '600', family: 'JetBrains Mono' },
                            callback: value => formatCurrency(value)
                        },
                        title: {
                            display: true,
                            text: 'Monto (PEN)',
                            color: '#0F172A',
                            font: { size: 11, weight: '700', family: 'JetBrains Mono' }
                        }
                    }
                },
                interaction: { intersect: false, mode: 'index' }
            }
        });
        console.log('✅ Gráfico de escalabilidad creado');
    } catch (e) {
        console.error('❌ Error al crear gráfico:', e);
    }
}

// ============================================
// INTEGRAR EN renderAll()
// ============================================
// Reemplazar o actualizar la función renderAll():

function renderAll() {
    // Renderizar componentes base
    renderKPIs(salesData, currentView);
    renderRanking(salesData, currentView);
    renderCharts(salesData, currentView);
    
    // 🔥 Renderizar nueva sección de escalabilidad
    if (salesData.length > 0) {
        renderScalability(salesData, currentView);
    }
    
    // Mostrar contenedores según vista
    if (currentView === 'day') {
        renderMonthCalendars(salesData, currentView);
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
        document.getElementById('monthsContainer')?.classList.remove('hidden');
    }
    else if (currentView === 'hour') {
        document.getElementById('monthsContainer')?.classList.add('hidden');
        document.getElementById('heatmapsContainer')?.classList.add('hidden');
    }
    else {
        document.getElementById('monthsContainer')?.classList.add('hidden');
        renderHeatmaps(salesData, currentView);
        document.getElementById('heatmapsContainer')?.classList.remove('hidden');
    }
}



// ============================================
// 🔥 CONFIRMAR LIMPIEZA EN CADA CLICK DE VISTA
// ============================================
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            console.log('🖱️ Click en vista:', this.dataset.view);
            // La función setView() ya llama a clearAll()
        });
    });
});

</script>



    </body>
</html>