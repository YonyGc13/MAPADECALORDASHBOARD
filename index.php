<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard de Reportes</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            width: 100%;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 50px;
            animation: fadeInDown 0.8s ease;
        }

        .header h1 {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            animation: fadeInUp 0.8s ease;
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 5px;
            background: linear-gradient(90deg, #667eea, #764ba2);
            transform: scaleX(0);
            transition: transform 0.4s ease;
        }

        .card:hover::before {
            transform: scaleX(1);
        }

        .card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .card-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 2.5rem;
            color: white;
            transition: transform 0.4s ease;
        }

        .card:hover .card-icon {
            transform: rotate(360deg) scale(1.1);
        }

        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            text-align: center;
        }

        .card-description {
            font-size: 0.95rem;
            color: #666;
            line-height: 1.6;
            text-align: center;
            margin-bottom: 25px;
        }

        .card-button {
            display: block;
            width: 100%;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            text-align: center;
            font-weight: 600;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .card-button:hover {
            transform: scale(1.05);
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }

        .stats {
            display: flex;
            justify-content: space-around;
            margin-top: 60px;
            animation: fadeIn 1s ease 0.5s both;
        }

        .stat-item {
            text-align: center;
            color: white;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        @keyframes fadeInDown {
            from {
                opacity: 0;
                transform: translateY(-30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }

            .cards-grid {
                grid-template-columns: 1fr;
            }

            .stats {
                flex-direction: column;
                gap: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📊 Dashboard de Reportes</h1>
            <p>Sistema de Análisis y Estadísticas - Mapas de Calor</p>
        </div>

        <div class="cards-grid">
            <div class="card">
                <div class="card-icon">📅</div>
                <h2 class="card-title">Mapa por Meses</h2>
                <p class="card-description">
                    Visualiza la distribución de datos a lo largo de los meses del año. Ideal para análisis de tendencias estacionales.
                </p>
                <a href="MapaDeCalorPorMeses.php" target="_blank" class="card-button">Ver Reporte</a>
            </div>

            <div class="card">
                <div class="card-icon">🕐</div>
                <h2 class="card-title">Mapa por Horas y Días</h2>
                <p class="card-description">
                    Analiza patrones por hora del día para cada día de la semana. Perfecto para optimización de recursos.
                </p>
                <a href="MapaDeCalorPorHorasxDia.php" target="_blank" class="card-button">Ver Reporte</a>
            </div>

            <div class="card">
                <div class="card-icon">📆</div>
                <h2 class="card-title">Mapa por Día y Mes</h2>
                <p class="card-description">
                    Explora la actividad día a día dentro de cada mes. Identifica picos y valles de actividad específicos.
                </p>
                <a href="MapaDeCalorPorDiayMes.php" target="_blank" class="card-button">Ver Reporte</a>
            </div>
            
              <div class="card">
                <div class="card-icon">📆</div>
                <h2 class="card-title">Proyeccion de Ventas</h2>
                <p class="card-description">
                    Explora la actividad día a día dentro de cada mes. Identifica picos y valles de actividad específicos.
                </p>
                <a href="ProyectadoSistemss.php" target="_blank" class="card-button">Ver Poryeccion</a>
            </div>
            
              <div class="card">
                  <div class="card-icon"  style=" background: linear-gradient(135deg, #ff005a 0%, #764ba2 100%);">📊</div>
                <h2 class="card-title">Reporteria  Administrativa</h2>
                <p class="card-description">
                    Dashboard
                </p>
                <a href="ReporteriaSokamica.php" target="_blank" class="card-button" 
                   style=" background: linear-gradient(135deg, #ff005a 0%, #764ba2 100%);">Ver Poryeccion</a>
            </div>
            
            
               <div class="card">
                  <div class="card-icon"  style=" background: linear-gradient(135deg, #ff005a 0%, #764ba2 100%);">📊</div>
                <h2 class="card-title">Reporteria Administrativa</h2>
                <p class="card-description">
                    Detallado por Productos
                </p>
                <a href="EstadisticosGustavofrontd.php" target="_blank" class="card-button" 
                   style=" background: linear-gradient(135deg, #ff005a 0%, #764ba2 100%);">Ver Poryeccion</a>
            </div>
            
        </div>

        <div class="stats">
            <div class="stat-item">
                <span class="stat-number">3</span>
                <span class="stat-label">Reportes Disponibles</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">24/7</span>
                <span class="stat-label">Acceso Continuo</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">100%</span>
                <span class="stat-label">Datos en Tiempo Real</span>
            </div>
        </div>
    </div>
</body>
</html>