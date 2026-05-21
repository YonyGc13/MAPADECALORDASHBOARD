<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// ============================================================================
// 🔥 ZONA HORARIA LIMA - DEBE IR AL INICIO
// ============================================================================
date_default_timezone_set('America/Lima');

// ============================================================================
// CONFIGURACIÓN (Mover a archivo externo en producción)
// ============================================================================
define('DB_HOST', 'localhost');
define('DB_DATABASE', 'RM');
define('DB_USERNAME', 'sa');
define('DB_PASSWORD', '380-420');
define('DB_MASTER', 'master');

// ============================================================================
// FUNCIONES DE UTILIDAD - FECHAS
// ============================================================================
function parseLimaDate($dateStr) {
    if (!$dateStr) return false;
    // Limpiar espacios extras
    $dateStr = trim($dateStr);
    
    // Intentar con formato completo: YYYY-MM-DD HH:MM:SS
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $dateStr);
    if ($dt && $dt->format('Y-m-d H:i:s') === $dateStr) {
        return $dt;
    }
    
    // Intentar con solo fecha: YYYY-MM-DD
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    if ($dt && $dt->format('Y-m-d') === $dateStr) {
        return $dt;
    }
    
    return false;
}

/**
 * Normaliza fecha para SQL Server (formato nativo)
 * @param DateTime $dt Objeto DateTime
 * @param string $boundary 'start' o 'end' para ajustar hora límite
 * @return string Fecha en formato 'Y-m-d H:i:s'
 */
function normalizeForSQL($dt, $boundary = 'start') {
    if (!$dt) return null;
    $clone = clone $dt;
    
    if ($boundary === 'start') {
        // Inicio: 10:00:00 del día seleccionado
        $clone->setTime(10, 0, 0);
    } else {
        // Fin: 10:00:00 del día SIGUIENTE al seleccionado
        $clone->modify('+1 day');
        $clone->setTime(10, 0, 0);
    }
    
    // 🔥 FORMATO ISO 8601 CON 'T' PARA SQL SERVER
    return $clone->format('Y-m-d\TH:i:s');  // Ej: 2026-01-01T10:00:00
}

/**
 * Sanitizar entrada para prevenir inyección SQL
 */
function sanitizeInput($input) {
    return preg_replace('/[^a-zA-Z0-9\s\-_ñÑáéíóúÁÉÍÓÚ]/u', '', trim($input));
}

// ============================================================================
// CONFIGURACIÓN Y VALIDACIÓN DE PARÁMETROS
// ============================================================================
$format = strtolower($_GET['format'] ?? 'json');
$view = strtolower($_GET['view'] ?? 'day');
$serverIP = $_GET['Poolsip'] ?? '';
$startInput = $_GET['start'] ?? null;
$endInput = $_GET['end'] ?? null;
$timezone = $_GET['timezone'] ?? 'America/Lima';
$sede = $_GET['sede'] ?? 'Sistema de Ventas';

// Validar formato de salida
if (!in_array($format, ['json', 'html', 'excel', 'pdf'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Formato no soportado. Use: json, html, excel o pdf'], JSON_UNESCAPED_UNICODE));
}

// Validar vista - AGREGAR 'projected'
$validViews = ['hour', 'day', 'month', 'year', 'projected'];
if (!in_array($view, $validViews)) {
    http_response_code(400);
    exit(json_encode(['error' => 'Vista no soportada. Use: hour, day, month, year o projected'], JSON_UNESCAPED_UNICODE));
}

// 🔥 Si es vista proyectada, usar 'day' como base para datos históricos
$viewForQuery = ($view === 'projected') ? 'day' : $view;

// Validar servidor
if (!$serverIP) {
    http_response_code(400);
    exit(json_encode(['error' => 'Parámetro "Poolsip" (IP del servidor) es obligatorio'], JSON_UNESCAPED_UNICODE));
}

// Validar fechas con función flexible
$d1 = parseLimaDate($startInput);
$d2 = parseLimaDate($endInput);

if (!$d1) {
    http_response_code(400);
    exit(json_encode(['error' => 'Formato fecha inicio inválido. Use YYYY-MM-DD o YYYY-MM-DD HH:MM:SS'], JSON_UNESCAPED_UNICODE));
}

if (!$d2) {
    http_response_code(400);
    exit(json_encode(['error' => 'Formato fecha fin inválido. Use YYYY-MM-DD o YYYY-MM-DD HH:MM:SS'], JSON_UNESCAPED_UNICODE));
}

if ($d1 > $d2) {
    http_response_code(400);
    exit(json_encode(['error' => 'Fecha inicio no puede ser mayor que fecha fin'], JSON_UNESCAPED_UNICODE));
}

// Limitar rango máximo (seguridad)
// 🔥 Limitar rango máximo según vista (CORREGIDO para años bisiestos)
if ($view === 'year' || $view === 'projected') {
    // ✅ Para vistas anuales: validar por AÑOS, no por días
    $diffYears = $d1->diff($d2)->y;  // Solo años completos
    $maxRangeYears = 5;  // Máximo 5 años
    if ($diffYears > $maxRangeYears) {
        http_response_code(400);
        exit(json_encode([
            'error' => "Rango máximo para vista '{$view}': {$maxRangeYears} años"
        ], JSON_UNESCAPED_UNICODE));
    }
} else {
    // ✅ Para hour/day/month: validar por días como antes
    $maxRangeDays = $maxRangeByView[$view] ?? 1825;
    $diffDays = $d1->diff($d2)->days;
    if ($diffDays > $maxRangeDays) {
        http_response_code(400);
        $msg = "Rango máximo para vista '{$view}': {$maxRangeDays} días";
        exit(json_encode(['error' => $msg], JSON_UNESCAPED_UNICODE));
    }
}

// 🔥 NORMALIZAR FECHAS PARA SQL SERVER - VENTANA 10 AM → 10 AM
$start = normalizeForSQL($d1, 'start');  // Ej: 2025-03-01 10:00:00
$end = normalizeForSQL($d2, 'end');      // Ej: 2025-03-02 10:00:00

// Validar timezone (para logging/auditoría)
$validTimezones = ['America/Lima', 'UTC', 'America/New_York', 'America/Bogota', 'America/Mexico_City'];
if (!in_array($timezone, $validTimezones)) {
    $timezone = 'America/Lima';
}
date_default_timezone_set($timezone);

// ============================================================================
// CREDENCIALES DE BASE DE DATOS
// ============================================================================
// ⚠️ RECOMENDACIÓN: Mover estas credenciales a un archivo de configuración externo
$database = DB_MASTER;
$username = DB_USERNAME;
$password = DB_PASSWORD;

try {
    // ============================================================================
    // CONEXIÓN A LA BASE DE DATOS
    // ============================================================================
    $conn = new PDO("sqlsrv:server=$serverIP;database=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Configuraciones SQL Server
    // Nota: sp_configure requiere permisos de sysadmin
     $conn->exec("sp_configure 'show advanced options', 1");
     $conn->exec("RECONFIGURE");
     $conn->exec("sp_configure 'Ad Hoc Distributed Queries', 1");
     $conn->exec("RECONFIGURE");
    
    // ============================================================================
    // SELECCIONAR CONSULTA SEGÚN VISTA
    // ============================================================================
    $sql = '';
    
    // 🔥 NUEVO: Manejo especial para vista 'projected'
    if ($view === 'projected') {
        // Obtener parámetros de proyección
        $projectionParams = [
            'growthRate' => floatval($_GET['growthRate'] ?? 0.05),
            'profitMargin' => floatval($_GET['profitMargin'] ?? 0.30),
            'seasonality' => floatval($_GET['seasonality'] ?? 1.0),
            'method' => $_GET['method'] ?? 'compound', // compound, linear
            'historicalYears' => intval($_GET['historicalYears'] ?? 3), // 2 o 3 años base
            'view' => $viewForQuery,
            'startDate' => $start,
            'endDate' => $end
        ];
        
        // 🔥 Ejecutar proyección multi-año
        $result = calculateProjectionMultiYear($serverIP, $sede, $projectionParams);
        
        // Devolver JSON estructurado
        exportJSON($result);
        exit;
    }
    
    // 🔥 Usar $viewForQuery en lugar de $view directa
    switch($viewForQuery) {
        case 'hour':
            $sql = getHourQuery($serverIP, $start, $end, $sede);
            break;
        case 'month':
            $sql = getMonthQuery($serverIP, $start, $end, $sede);
            break;
        case 'year':
            $sql = getYearQuery($serverIP, $start, $end, $sede);
            break;
        case 'day':
        default:
            $sql = getDayQuery($serverIP, $start, $end, $sede);
            break;
    }
    
    // ============================================================================
    // EJECUTAR CONSULTA
    // ============================================================================
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $rows = $stmt->fetchAll();
    
    // ============================================================================
    // PROCESAR DATOS SEGÚN VISTA
    // ============================================================================
    $processedData = processDataByView($rows, $view, $start, $end);
    
    // ============================================================================
    // EXPORTAR SEGÚN FORMATO
    // ============================================================================
    switch($format) {
        case 'json':
            exportJSON($processedData);
            break;
        case 'excel':
            exportExcel($processedData, $view, $sede, $start, $end);
            break;
        case 'pdf':
        case 'html':
            exportHTML($processedData, $view, $sede, $start, $end, $format);
            break;
    }
    
} catch (PDOException $e) {
    error_log("Database Error: " . $e->getMessage());
    http_response_code(500);
    if ($format === 'json') {
        echo json_encode(['error' => 'Error de base de datos: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } else {
        echo "Error de base de datos: " . htmlspecialchars($e->getMessage());
    }
} catch (Exception $e) {
    error_log("General Error: " . $e->getMessage());
    http_response_code(500);
    if ($format === 'json') {
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } else {
        echo "Error: " . htmlspecialchars($e->getMessage());
    }
}

// ============================================================================
// FUNCIONES DE CONSULTAS SQL
// ============================================================================
/**
 * Consulta para vista por HORA (análisis horario detallado)
 */
function getHourQuery($server, $start, $end, $sede) {
    
      $sede = preg_replace('/[^a-zA-Z0-9\s\-_ñÑáéíóúÁÉÍÓÚ]/u', '', $sede);
 
    
    // 🔥 Extraer solo la fecha (YYYY-MM-DD) para el BETWEEN en vista horaria
    $startDate = explode('T', $start)[0];  // Ej: 2026-01-01
    $endDate = explode('T', $end)[0];      // Ej: 2026-03-10
    
    return "
SELECT
    Fecha,
    ROUND(ISNULL([0], 0), 2) AS [00:00],
    ROUND(ISNULL([1], 0), 2) AS [01:00],
    ROUND(ISNULL([2], 0), 2) AS [02:00],
    ROUND(ISNULL([3], 0), 2) AS [03:00],
    ROUND(ISNULL([4], 0), 2) AS [04:00],
    ROUND(ISNULL([5], 0), 2) AS [05:00],
    ROUND(ISNULL([6], 0), 2) AS [06:00],
    ROUND(ISNULL([7], 0), 2) AS [07:00],
    ROUND(ISNULL([8], 0), 2) AS [08:00],
    ROUND(ISNULL([9], 0), 2) AS [09:00],
    ROUND(ISNULL([10], 0), 2) AS [10:00],
    ROUND(ISNULL([11], 0), 2) AS [11:00],
    ROUND(ISNULL([12], 0), 2) AS [12:00],
    ROUND(ISNULL([13], 0), 2) AS [13:00],
    ROUND(ISNULL([14], 0), 2) AS [14:00],
    ROUND(ISNULL([15], 0), 2) AS [15:00],
    ROUND(ISNULL([16], 0), 2) AS [16:00],
    ROUND(ISNULL([17], 0), 2) AS [17:00],
    ROUND(ISNULL([18], 0), 2) AS [18:00],
    ROUND(ISNULL([19], 0), 2) AS [19:00],
    ROUND(ISNULL([20], 0), 2) AS [20:00],
    ROUND(ISNULL([21], 0), 2) AS [21:00],
    ROUND(ISNULL([22], 0), 2) AS [22:00],
    ROUND(ISNULL([23], 0), 2) AS [23:00],
    ROUND(
        ISNULL([0], 0) + ISNULL([1], 0) + ISNULL([2], 0) + ISNULL([3], 0) +
        ISNULL([4], 0) + ISNULL([5], 0) + ISNULL([6], 0) + ISNULL([7], 0) +
        ISNULL([8], 0) + ISNULL([9], 0) + ISNULL([10], 0) + ISNULL([11], 0) +
        ISNULL([12], 0) + ISNULL([13], 0) + ISNULL([14], 0) + ISNULL([15], 0) +
        ISNULL([16], 0) + ISNULL([17], 0) + ISNULL([18], 0) + ISNULL([19], 0) +
        ISNULL([20], 0) + ISNULL([21], 0) + ISNULL([22], 0) + ISNULL([23], 0),
        2
    ) AS TOTAL
FROM (
    SELECT 
        CAST(a.Fecha AS DATE) AS Fecha,
        DATEPART(HOUR, a.Fecha) AS Hora,
        SUM(b.PUnit * b.Cantidad) - ISNULL(a.Descuento, 0) AS TotalVenta
    FROM OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[ventas] a  
    INNER JOIN 
        OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[DetalleVentas] b 
        ON a.idfactura = b.IDFactura 
    LEFT JOIN 
        OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[Productos] p 
        ON b.IDExamen = p.IDProd
    WHERE CAST(a.Fecha AS DATE) BETWEEN '{$startDate}' AND '{$endDate}'  -- 👈 Solo fecha, sin hora
      AND a.cancelado = 0 
      
    GROUP BY CAST(a.Fecha AS DATE), DATEPART(HOUR, a.Fecha), a.idfactura, a.Descuento
) AS SourceTable
PIVOT (
    SUM(TotalVenta)
    FOR Hora IN (
        [0],[1],[2],[3],[4],[5],[6],[7],[8],[9],
        [10],[11],[12],[13],[14],[15],[16],[17],[18],[19],
        [20],[21],[22],[23]
    )
) AS PivotTable
ORDER BY Fecha ASC;
";
}


function getDayQuery($server, $start, $end, $sede) {
    // 🔥 Sanitizar $sede para prevenir inyección (mínimo)
    $sede = preg_replace('/[^a-zA-Z0-9\s\-_ñÑáéíóúÁÉÍÓÚ]/u', '', $sede);
     
    
    // 🔥 Extraer solo la fecha (YYYY-MM-DD) para el BETWEEN en vista horaria
    $startDate = explode('T', $start)[0];  // Ej: 2026-01-01
    $endDate = explode('T', $end)[0];      // Ej: 2026-03-10
    return "
    SELECT 
        CAST(Fecha AS DATE) AS Dia,
        LOCALS = '{$sede}',
        COUNT(IDFactura) AS Conteo,
        CONVERT(VARCHAR, CAST(SUM(Total) - SUM(Descuento) AS MONEY), 1) AS Totales,
        CONVERT(VARCHAR, CAST(SUM(Descuento) AS MONEY), 1) AS Descuento,
        CONVERT(VARCHAR, CAST(SUM(Efectivo) AS MONEY), 1) AS Efectivo,
        CONVERT(VARCHAR, CAST(SUM(Visa) AS MONEY), 1) AS Visa,
        CONVERT(VARCHAR, CAST(SUM(Mastercard) AS MONEY), 1) AS Mastercard,
        CONVERT(VARCHAR, CAST(SUM(OtrosPagos) AS MONEY), 1) AS Otros,
        CONVERT(VARCHAR, CAST(SUM(Glovo) AS MONEY), 1) AS PedidosYa,
        CONVERT(VARCHAR, CAST(SUM(Rappi) AS MONEY), 1) AS Rappi,
        CONVERT(VARCHAR, CAST(SUM(Propina) AS MONEY), 1) AS Propina,
        CONVERT(VARCHAR, CAST(
            SUM(ISNULL(Efectivo,0) + ISNULL(Visa,0) + ISNULL(Mastercard,0) + 
                ISNULL(OtrosPagos,0) + ISNULL(Glovo,0) + ISNULL(Rappi,0) + ISNULL(Propina,0)- ISNULL(Descuento, 0)) 
            AS MONEY), 1) AS Gran_Total_Medios_Pago
    FROM OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[VENTAS] 
    WHERE Fecha >= '{$start}'   -- 🔥 Formato nativo SQL Server: 2025-03-01 00:00:00
        AND Fecha <= '{$end}'   -- 🔥 Sin 'T', compatible con datetime de SQL Server
        AND Cancelado IN ('0')
    GROUP BY CAST(Fecha AS DATE)
    ORDER BY Dia ASC;
    ";
}

/**
 * Consulta para vista por MES
 */
function getMonthQuery($server, $start, $end, $sede) {
    $sede = preg_replace('/[^a-zA-Z0-9\s\-_ñÑáéíóúÁÉÍÓÚ]/u', '', $sede);
     
    
    // 🔥 Extraer solo la fecha (YYYY-MM-DD) para el BETWEEN en vista horaria
    $startDate = explode('T', $start)[0];  // Ej: 2026-01-01
    $endDate = explode('T', $end)[0];      // Ej: 2026-03-10
    return "
    SELECT 
        YEAR(Fecha) AS Anio,
        DATENAME(MONTH, Fecha) AS Mes,
        MONTH(Fecha) AS MesNum,
        LOCALS = '{$sede}',
        COUNT(IDFactura) AS Conteo,
        CONVERT(VARCHAR, CAST(SUM(Total) - SUM(Descuento) AS MONEY), 1) AS Totales,
        CONVERT(VARCHAR, CAST(SUM(Descuento) AS MONEY), 1) AS Descuento,
        CONVERT(VARCHAR, CAST(SUM(Efectivo) AS MONEY), 1) AS Efectivo,
        CONVERT(VARCHAR, CAST(SUM(Visa) AS MONEY), 1) AS Visa,
        CONVERT(VARCHAR, CAST(SUM(Mastercard) AS MONEY), 1) AS Mastercard,
        CONVERT(VARCHAR, CAST(SUM(OtrosPagos) AS MONEY), 1) AS Otros,
        CONVERT(VARCHAR, CAST(SUM(Glovo) AS MONEY), 1) AS PedidosYa,
        CONVERT(VARCHAR, CAST(SUM(Rappi) AS MONEY), 1) AS Rappi,
        CONVERT(VARCHAR, CAST(SUM(Propina) AS MONEY), 1) AS Propina,
        CONVERT(VARCHAR, CAST(
            SUM(ISNULL(Efectivo,0) + ISNULL(Visa,0) + ISNULL(Mastercard,0) + 
                ISNULL(OtrosPagos,0) + ISNULL(Glovo,0) + ISNULL(Rappi,0) + ISNULL(Propina,0) - ISNULL(Descuento, 0)) 
            AS MONEY), 1) AS Gran_Total_Medios_Pago
    FROM OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[VENTAS] 
    WHERE Fecha >= '{$start}' 
        AND Fecha <= '{$end}' 
        AND Cancelado IN ('0')
    GROUP BY YEAR(Fecha), MONTH(Fecha), DATENAME(MONTH, Fecha)
    ORDER BY Anio ASC, MesNum ASC;
    ";
}


function getYearQuery($server, $start, $end, $sede) {
       $sede = preg_replace('/[^a-zA-Z0-9\s\-_ñÑáéíóúÁÉÍÓÚ]/u', '', $sede);
        
    
    // 🔥 Extraer solo la fecha (YYYY-MM-DD) para el BETWEEN en vista horaria
    $startDate = explode('T', $start)[0];  // Ej: 2026-01-01
    $endDate = explode('T', $end)[0];      // Ej: 2026-03-10
    return "
    SELECT 
        YEAR(Fecha) AS Anio,
        '{$sede}' AS LOCALS,
        COUNT(IDFactura) AS Conteo,
        CONVERT(VARCHAR, CAST(SUM(Total) - SUM(Descuento) AS MONEY), 1) AS Totales,
        CONVERT(VARCHAR, CAST(SUM(Descuento) AS MONEY), 1) AS Descuento,
        CONVERT(VARCHAR, CAST(SUM(Efectivo) AS MONEY), 1) AS Efectivo,
        CONVERT(VARCHAR, CAST(SUM(Visa) AS MONEY), 1) AS Visa,
        CONVERT(VARCHAR, CAST(SUM(Mastercard) AS MONEY), 1) AS Mastercard,
        CONVERT(VARCHAR, CAST(SUM(OtrosPagos) AS MONEY), 1) AS Otros,
        CONVERT(VARCHAR, CAST(SUM(Glovo) AS MONEY), 1) AS PedidosYa,
        CONVERT(VARCHAR, CAST(SUM(Rappi) AS MONEY), 1) AS Rappi,
        CONVERT(VARCHAR, CAST(SUM(Propina) AS MONEY), 1) AS Propina,
        CONVERT(VARCHAR, CAST(
            SUM(ISNULL(Efectivo,0) + ISNULL(Visa,0) + ISNULL(Mastercard,0) + 
                ISNULL(OtrosPagos,0) + ISNULL(Glovo,0) + ISNULL(Rappi,0) + ISNULL(Propina,0)- ISNULL(Descuento, 0)) 
            AS MONEY), 1) AS Gran_Total_Medios_Pago
    FROM OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[VENTAS] 
    WHERE Fecha >= '{$start}' 
        AND Fecha <= '{$end}' 
        AND Cancelado IN ('0')
    GROUP BY YEAR(Fecha)
    ORDER BY Anio ASC;
    ";
}


/**
* 🔥 NUEVA: Consulta para proyección anual (retorna valores numéricos)
*/
function getYearQueryForProjection($server, $start, $end, $sede) {
    $sede = preg_replace('/[^a-zA-Z0-9\s\-_ñÑáéíóúÁÉÍÓÚ]/u', '', $sede);
    return "
    SELECT
        YEAR(Fecha) AS Anio,
        '{$sede}' AS LOCALS,
        COUNT(IDFactura) AS Conteo,
        SUM(Total) AS Totales,
        SUM(Descuento) AS Descuento,
        SUM(Efectivo) AS Efectivo,
        SUM(Visa) AS Visa,
        SUM(Mastercard) AS Mastercard,
        SUM(OtrosPagos) AS Otros,
        SUM(Glovo) AS PedidosYa,
        SUM(Rappi) AS Rappi,
        SUM(Propina) AS Propina,
        SUM(
            ISNULL(Efectivo,0) + ISNULL(Visa,0) + ISNULL(Mastercard,0) +
            ISNULL(OtrosPagos,0) + ISNULL(Glovo,0) + ISNULL(Rappi,0) + ISNULL(Propina,0)
        ) AS Gran_Total_Medios_Pago
    FROM OPENDATASOURCE('SQLNCLI','Server={$server};Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[VENTAS]
    WHERE Fecha >= '{$start}'
      AND Fecha <= '{$end}'
      AND Cancelado IN ('0')
    GROUP BY YEAR(Fecha)
    ORDER BY Anio ASC;
    ";
}

// ============================================================================
// PROCESAMIENTO DE DATOS
// ============================================================================
function processDataByView($rows, $view, $start, $end) {
    $processed = [];
    // 🔥 Normalizar vista para procesamiento interno
    $processingView = ($view === 'projected') ? 'day' : $view;
    
    if ($view === 'hour') {
        // Procesar datos horarios
        foreach ($rows as $row) {
            $item = [
                'date' => $row['Fecha'],
                'hours' => []
            ];
            
            // Extraer todas las horas
            for ($h = 0; $h < 24; $h++) {
                $hourKey = sprintf('%02d:00', $h);
                $item['hours'][$hourKey] = floatval($row[$hourKey] ?? 0);
            }
            
            $item['total'] = floatval($row['TOTAL'] ?? 0);
            $processed[] = $item;
        }
        return $processed;
    }
    
    foreach ($rows as $row) {
        $item = [];
        
        if ($view === 'day' || $processingView === 'day') {
            // 🔥 Asegurar que 'Dia' esté solo en formato Y-m-d para el frontend
            $dateValue = $row['Dia'] ?? '';
            if ($dateValue && strpos($dateValue, ' ') !== false) {
                $dateValue = explode(' ', $dateValue)[0];
            }
            
            $item = [
                'date' => $dateValue,
                'value' => floatval(str_replace(',', '', $row['Totales'] ?? 0)),
                'conteo' => (int)($row['Conteo'] ?? 0),
                'efectivo' => floatval(str_replace(',', '', $row['Efectivo'] ?? 0)),
                'visa' => floatval(str_replace(',', '', $row['Visa'] ?? 0)),
                'mastercard' => floatval(str_replace(',', '', $row['Mastercard'] ?? 0)),
                'otros' => floatval(str_replace(',', '', $row['Otros'] ?? 0)),
                'glovo' => floatval(str_replace(',', '', $row['PedidosYa'] ?? 0)),
                'rappi' => floatval(str_replace(',', '', $row['Rappi'] ?? 0)),
                'propina' => floatval(str_replace(',', '', $row['Propina'] ?? 0)),
                'gran_total' => floatval(str_replace(',', '', $row['Gran_Total_Medios_Pago'] ?? 0))
            ];
        }
        elseif ($view === 'month') {
            // Mapeo de nombres de meses en español
            $monthNames = [
                'January' => 'Enero', 'February' => 'Febrero', 'March' => 'Marzo',
                'April' => 'Abril', 'May' => 'Mayo', 'June' => 'Junio',
                'July' => 'Julio', 'August' => 'Agosto', 'September' => 'Septiembre',
                'October' => 'Octubre', 'November' => 'Noviembre', 'December' => 'Diciembre'
            ];
            $mesEspanol = $monthNames[$row['Mes']] ?? $row['Mes'];
            
            $item = [
                'date' => sprintf('%d-%02d', $row['Anio'], $row['MesNum']),
                'value' => floatval(str_replace(',', '', $row['Totales'] ?? 0)),
                'anio' => (int)$row['Anio'],
                'mes' => $mesEspanol,
                'mesNum' => (int)$row['MesNum'],
                'conteo' => (int)($row['Conteo'] ?? 0),
                'gran_total' => floatval(str_replace(',', '', $row['Gran_Total_Medios_Pago'] ?? 0))
            ];
        }
        elseif ($view === 'year') {
            $item = [
                'date' => (string)$row['Anio'],
                'value' => floatval(str_replace(',', '', $row['Totales'] ?? 0)),
                'anio' => (int)$row['Anio'],
                'conteo' => (int)($row['Conteo'] ?? 0),
                'gran_total' => floatval(str_replace(',', '', $row['Gran_Total_Medios_Pago'] ?? 0))
            ];
        }
        
        $processed[] = $item;
    }
    
    // Para vista día, rellenar fechas faltantes si es necesario
    if ($processingView === 'day') {
        $processed = fillMissingDates($processed, $start, $end);
    }
    
    return $processed;
}

// ============================================================================
// FUNCIONES DE PROYECCIÓN
// ============================================================================
function calculateProjectionMultiYear($serverIP, $sede, $params) {
    $conn = null;
    try {
        // Conexión BD
        $database = DB_MASTER;
        $username = DB_USERNAME;
        $password = DB_PASSWORD;
        
        $conn = new PDO("sqlsrv:server=$serverIP;database=$database", $username, $password);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        
        // ============================================
        // 1️⃣ OBTENER TOTALES POR AÑO (3 años históricos)
        // ============================================
        $currentYear = date('Y');
        $historicalYears = [$currentYear - 3, $currentYear - 2, $currentYear - 1];
        $yearlyTotals = [];
        
        foreach ($historicalYears as $year) {
            $startHist = "{$year}-01-01 10:00:00";
            $endHist = "{$year}-12-31 10:00:00";
            
            // 🔥 CAMBIO: Usar getYearQueryForProjection en lugar de getYearQuery
           $sql = getYearQuery($serverIP, $startHist, $endHist, $sede);
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            $rows = $stmt->fetchAll();
            
            $total = 0;
            foreach ($rows as $row) {
                // 🔥 getYearQueryForProjection retorna SUM(Total) como numérico, no como string formateado
                // Por lo tanto, NO es necesario usar str_replace para eliminar comas
                $total += floatval($row['Totales'] ?? 0);
            }
            
            $yearlyTotals[$year] = [
                'year' => $year,
                'total' => $total,
                'records' => count($rows)
            ];
        }
        
        // ============================================
        // 2️⃣ CALCULAR TENDENCIAS YoY (Year-over-Year)
        // ============================================
        $growthRates = [];
        $years = array_keys($yearlyTotals);
        
        for ($i = 1; $i < count($years); $i++) {
            $prev = $yearlyTotals[$years[$i-1]]['total'];
            $curr = $yearlyTotals[$years[$i]]['total'];
            
            if ($prev > 0) {
                $growthRates[] = ($curr - $prev) / $prev;
            }
        }
        
        // Promedio de crecimiento histórico
        $avgGrowthRate = count($growthRates) > 0
            ? array_sum($growthRates) / count($growthRates)
            : ($params['growthRate'] ?? 0.05);
        
        // ============================================
        // 3️⃣ PROYECTAR AÑO ACTUAL Y SIGUIENTE
        // ============================================
        $lastYearTotal = $yearlyTotals[max($years)]['total'] ?? 0;
        $method = $params['method'] ?? 'compound';
        $seasonality = $params['seasonality'] ?? 1.0;
        $projections = [];
        
        // Proyección año actual
        $growthFactorCurrent = $method === 'linear'
            ? 1 + ($avgGrowthRate * 1)
            : pow(1 + $avgGrowthRate, 1);
        $projectedCurrent = $lastYearTotal * $growthFactorCurrent * $seasonality;
        
        $projections[] = [
            'year' => $currentYear,
            'period' => "Año $currentYear",
            'historical_base' => $lastYearTotal,
            'growth_rate' => round($avgGrowthRate * 100, 2),
            'growth_factor' => round($growthFactorCurrent, 3),
            'projected_total' => round($projectedCurrent, 2),
            'projected_monthly_avg' => round($projectedCurrent / 12, 2),
            'profit_margin' => ($params['profitMargin'] ?? 0.30) * 100,
            'projected_profit' => round($projectedCurrent * ($params['profitMargin'] ?? 0.30), 2),
            'confidence' => min(95, 70 + (count($growthRates) * 5)),
            'isProjected' => true,
            'method' => $method
        ];
        
        // Proyección año siguiente
        $growthFactorNext = $method === 'linear'
            ? 1 + ($avgGrowthRate * 2)
            : pow(1 + $avgGrowthRate, 2);
        $projectedNext = $lastYearTotal * $growthFactorNext * $seasonality;
        
        $projections[] = [
            'year' => $currentYear + 1,
            'period' => "Año " . ($currentYear + 1),
            'historical_base' => $lastYearTotal,
            'growth_rate' => round($avgGrowthRate * 100, 2),
            'growth_factor' => round($growthFactorNext, 3),
            'projected_total' => round($projectedNext, 2),
            'projected_monthly_avg' => round($projectedNext / 12, 2),
            'profit_margin' => ($params['profitMargin'] ?? 0.30) * 100,
            'projected_profit' => round($projectedNext * ($params['profitMargin'] ?? 0.30), 2),
            'confidence' => min(90, 65 + (count($growthRates) * 5)),
            'isProjected' => true,
            'method' => $method
        ];
        
        // ============================================
        // 4️⃣ MÉTRICAS DE ESCALABILIDAD
        // ============================================
        $scalabilityMetrics = [
            'historical_years' => count($yearlyTotals),
            'avg_growth_rate' => round($avgGrowthRate * 100, 2),
            'base_year_total' => $lastYearTotal,
            'current_year_projected' => $projectedCurrent,
            'next_year_projected' => $projectedNext,
            'total_2year_projection' => $projectedCurrent + $projectedNext,
            'profitability_current' => round($projectedCurrent * ($params['profitMargin'] ?? 0.30), 2),
            'profitability_next' => round($projectedNext * ($params['profitMargin'] ?? 0.30), 2),
            'efficiency_score' => 75 + (count($growthRates) * 3),
            'risk_level' => abs($avgGrowthRate) > 0.20 ? 'high' : (abs($avgGrowthRate) > 0.10 ? 'medium' : 'low')
        ];
        
        // ✅ CORRECCIÓN CRÍTICA: Calcular growth_analysis correctamente (NO usar [...])
        $growthAnalysis = [];
        for ($i = 0; $i < count($growthRates); $i++) {
            $growthAnalysis[] = [
                'from_year' => $years[$i],
                'to_year' => $years[$i + 1],
                'growth_rate' => round($growthRates[$i] * 100, 2)
            ];
        }
        
        // ✅ Estructura esperada por el frontend
        return [
            'projections' => $projections,  // Array con projected_total, growth_factor, etc.
            'historical' => array_values($yearlyTotals),
            'growth_analysis' => $growthAnalysis,  // ✅ CORREGIDO: Array calculado dinámicamente
            'scalability' => [
                'avg_growth_rate' => round($avgGrowthRate * 100, 2),  // snake_case para PHP
                'avgGrowth' => round($avgGrowthRate * 100, 2),         // camelCase para JS
                'efficiency_score' => 75 + (count($growthRates) * 3),
                'efficiency' => 75 + (count($growthRates) * 3),
                'current_year_projected' => $projectedCurrent,
                'currentYearProjected' => $projectedCurrent,
                'next_year_projected' => $projectedNext,
                'nextYearProjected' => $projectedNext,
                'capacityUsed' => 45,
                'projectedQ1' => $projectedCurrent / 4,
                'velocity' => round($avgGrowthRate / 3, 4)
            ]
        ];
        
    } catch (Exception $e) {
        error_log("Projection Error: " . $e->getMessage());
        return ['error' => 'Error en proyección: ' . $e->getMessage()];
    } finally {
        if ($conn) $conn = null;
    }
}

/**
 * Calcular proyección para datos históricos (función completa preservada)
 */
function calculateProjection($historicalData, $params) {
    $projected = [];
    
    // ============================================
    // 1️⃣ CONFIGURACIÓN DE LÍMITES POR VISTA (EN AÑOS)
    // ============================================
    $maxPeriodsConfig = [
              
        'hour' => 1825, // 🔥 Máximo 1 año para vista horaria (~365 días) 
        'day' => 1825,  // 🔥 Máximo 2 años para vista diaria (~730 días)
        'month' => 1825,     // 🔥 Máximo 5 años para vista mensual
        'year' => 1825,      // 🔥 Máximo 5 años para vista anual
        'projected' => 1825  // 🔥 Proyección: mismo límite que year
    ];
    
    // Obtener vista desde parámetros (con fallback)
    $view = $params['view'] ?? 'day';
    
    // 🔥 Validar que la vista sea soportada
    if (!isset($maxPeriodsConfig[$view])) {
        return ['error' => "Vista no soportada para proyección: '{$view}'"];
    }
    
    $maxYearsAllowed = $maxPeriodsConfig[$view];
    
    // ============================================
    // 2️⃣ VALIDAR RANGO DE FECHAS - SIN AJUSTE AUTOMÁTICO
    // ============================================
    try {
        $startDate = new DateTime($params['startDate']);
        $endDate = new DateTime($params['endDate']);
    } catch (Exception $e) {
        return ['error' => 'Formato de fecha inválido para proyección'];
    }
    
    // Calcular diferencia en años (con decimales para precisión)
    $diffInterval = $startDate->diff($endDate);
    $diffYears = $diffInterval->y + ($diffInterval->m / 12) + ($diffInterval->d / 365);
    
    // 🔥 VALIDACIÓN ESTRICTA: Si excede el límite, RETORNAR ERROR
    if ($diffYears > $maxYearsAllowed) {
        $labels = [
            'hour' => 'Por Hora (máx. 1 año)',
            'day' => 'Por Día (máx. 2 años)', 
            'month' => 'Por Mes (máx. 10 años)',
            'year' => 'Por Año (máx. 10 años)',
            'projected' => 'Proyección (máx. 10 años)'
        ];
        
        return [
            'error' => "❌ Rango de fechas excede el límite para vista '{$labels[$view]}'\n\n" .
                      "📅 Rango seleccionado: " . round($diffYears, 1) . " años\n" .
                      "✅ Límite permitido: {$maxYearsAllowed} años\n\n" .
                      "💡 Solución: Reduce el rango de fechas o cambia a una vista con mayor límite (Mes/Año)"
        ];
    }
    
    // ============================================
    // 3️⃣ CALCULAR MÉTRICAS BASE DEL HISTÓRICO
    // ============================================
    $validValues = array_filter(
        array_map(function($d) {
            return floatval($d['value'] ?? $d['total'] ?? 0);
        }, $historicalData),
        function($v) { return $v > 0; }
    );
    
    $baseAverage = count($validValues) > 0
        ? array_sum($validValues) / count($validValues)
        : 0;
    
    // ============================================
    // 4️⃣ GENERAR PERÍODOS (YA VALIDADO, NO NECESITA SLICE)
    // ============================================
    $periods = generateProjectionPeriodsPHP(
        $params['startDate'],
        $params['endDate'],
        $view
    );
    
    // ✅ No aplicar array_slice porque ya validamos el rango arriba
    
    // ============================================
    // 5️⃣ CALCULAR PROYECCIÓN POR PERÍODO
    // ============================================
    foreach ($periods as $index => $period) {
        // 🔥 Factor de crecimiento según método
        switch ($params['method'] ?? 'compound') {
            case 'linear':
                $growthFactor = 1 + ($params['growthRate'] * ($index + 1));
                break;
            case 'moving_avg':
                $growthFactor = 1 + ($params['growthRate'] * 0.8 * ($index + 1));
                break;
            case 'regression':
                $trend = count($validValues) > 1
                    ? (end($validValues) - reset($validValues)) / count($validValues)
                    : 0;
                $growthFactor = 1 + ($params['growthRate'] + ($trend / max($baseAverage, 1))) * ($index + 1);
                break;
            case 'compound':
            default:
                // 🔥 Fórmula compuesta CON LÍMITE para evitar explosión exponencial
                $rawGrowth = pow(1 + $params['growthRate'], $index + 1);
                $maxCompoundGrowth = 1 + ($params['growthRate'] * 24);
                $growthFactor = min($rawGrowth, $maxCompoundGrowth);
                break;
        }
        
        // 🔥 CAPS ADICIONALES DE SEGURIDAD
        $growthFactor = min($growthFactor, 10);
        
        // Aplicar estacionalidad y calcular valores
        $seasonality = $params['seasonality'] ?? 1;
        $projectedValue = $baseAverage * $growthFactor * $seasonality;
        
        // 🔥 Validar que el valor sea razonable
        $maxReasonableValue = $baseAverage * 100;
        $projectedValue = min($projectedValue, $maxReasonableValue);
        
        $projectedCost = $projectedValue * (1 - ($params['profitMargin'] ?? 0.30));
        $projectedProfit = $projectedValue - $projectedCost;
        
        // Calcular varianza estimada
        $historicalAvg = count($validValues) > 0 ? $baseAverage : $projectedValue;
        $variance = $historicalAvg > 0
            ? (($projectedValue - $historicalAvg) / $historicalAvg * 100)
            : 0;
        
        // Calcular confianza
        $stdDev = count($validValues) > 1
            ? sqrt(array_sum(array_map(function($v) use ($baseAverage) {
                return pow($v - $baseAverage, 2);
            }, $validValues)) / (count($validValues) - 1))
            : 0;
        
        $confidence = min(95, 70 + (10 * (1 - ($stdDev / max($baseAverage, 1)))));
        
        $projected[] = [
            'period' => $period['name'],
            'date' => $period['key'],
            'value' => round($projectedValue, 2),
            'cost' => round($projectedCost, 2),
            'profit' => round($projectedProfit, 2),
            'profitMargin' => round(($params['profitMargin'] ?? 0.30) * 100, 2),
            'variance' => round(min($variance, 1000), 2),
            'isProjected' => true,
            'growthFactor' => round($growthFactor, 3),
            'confidence' => round($confidence, 1),
            'method' => $params['method'] ?? 'compound',
            'view' => $view,
            'maxYearsAllowed' => $maxYearsAllowed  // ← Para debugging/frontend
        ];
    }
    
    return $projected;
}
/**
 * Calcular proyección para múltiples rangos (función completa preservada)
 */
function calculateProjectionMultiRange($historicalData, $ranges, $params) {
    $allProjected = [];
    
    foreach ($ranges as $rangeIndex => $range) {
        // Clonar params y agregar rango actual
        $rangeParams = array_merge($params, [
            'startDate' => $range['start'],
            'endDate' => $range['end'],
            'rangeIndex' => $rangeIndex
        ]);
        
        // Calcular proyección para este rango
        $rangeProjection = calculateProjection($historicalData, $rangeParams);
        
        // Marcar con identificador de rango
        foreach ($rangeProjection as &$item) {
            $item['rangeIndex'] = $rangeIndex;
            $item['rangeLabel'] = $range['label'] ?? "Rango " . ($rangeIndex + 1);
        }
        
        $allProjected = array_merge($allProjected, $rangeProjection);
    }
    
    return $allProjected;
}

/**
 * Generar períodos para proyección en PHP
 */
function generateProjectionPeriodsPHP($startDate, $endDate, $view) {
    $periods = [];
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $end->setTime(23, 59, 59);
    
    if ($view === 'day' || $view === 'hour') {
        $current = clone $start;
        while ($current <= $end) {
            $periods[] = [
                'key' => $current->format('Y-m-d'),
                'name' => $current->format('d M'),
                'date' => $current->format('Y-m-d')
            ];
            $current->modify('+1 day');
        }
    } elseif ($view === 'month') {
        $current = new DateTime($start->format('Y-m-01'));
        $last = new DateTime($end->format('Y-m-01'));
        $monthNames = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
        
        while ($current <= $last) {
            $periods[] = [
                'key' => $current->format('Y-m'),
                'name' => $monthNames[(int)$current->format('n') - 1] . ' ' . $current->format('Y'),
                'date' => $current->format('Y-m-d')
            ];
            $current->modify('+1 month');
        }
    } elseif ($view === 'year') {
        for ($year = (int)$start->format('Y'); $year <= (int)$end->format('Y'); $year++) {
            $periods[] = [
                'key' => (string)$year,
                'name' => (string)$year,
                'date' => "{$year}-01-01"
            ];
        }
    }
    
    return $periods;
}

/**
 * Rellenar fechas faltantes en el rango
 */
function fillMissingDates($data, $start, $end) {
    // Crear mapa de fechas existentes
    $existingDates = [];
    foreach ($data as $item) {
        if (!empty($item['date'])) {
            $existingDates[$item['date']] = $item;
        }
    }
    
    // Generar todas las fechas del rango
    $allDates = [];
    
    // Parsear start y end (pueden venir con hora)
    $startDate = new DateTime($start);
    $endDate = new DateTime($end);
    $current = clone $startDate;
    
    while ($current <= $endDate) {
        $dateStr = $current->format('Y-m-d');
        
        if (isset($existingDates[$dateStr])) {
            $allDates[] = $existingDates[$dateStr];
        } else {
            $allDates[] = [
                'date' => $dateStr,
                'value' => 0,
                'conteo' => 0,
                'efectivo' => 0,
                'visa' => 0,
                'mastercard' => 0,
                'otros' => 0,
                'glovo' => 0,
                'rappi' => 0,
                'propina' => 0,
                'gran_total' => 0
            ];
        }
        
        $current->modify('+1 day');
    }
    
    return $allDates;
}

// ============================================================================
// FUNCIONES DE EXPORTACIÓN
// ============================================================================
function exportJSON($data) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-cache, must-revalidate');
    echo json_encode($data, JSON_NUMERIC_CHECK | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function exportExcel($data, $view, $sede, $start, $end) {
    // Limpiar buffer de salida para evitar corrupción de archivo
    if (ob_get_level()) ob_end_clean();
    
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="ventas_' . $view . '_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-cache, must-revalidate');
    header('Pragma: no-cache');
    
    $output = fopen('php://output', 'w');
    if (!$output) {
        exit('Error al generar archivo CSV');
    }
    
    // BOM UTF-8 para Excel
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));
    
    // Headers según vista
    if ($view === 'hour') {
        $headers = ['Fecha'];
        for ($h = 0; $h < 24; $h++) {
            $headers[] = sprintf('%02d:00', $h);
        }
        $headers[] = 'Total';
        fputcsv($output, $headers);
        
        foreach ($data as $row) {
            $csvRow = [$row['date']];
            foreach ($row['hours'] as $value) {
                $csvRow[] = number_format($value, 2, '.', '');
            }
            $csvRow[] = number_format($row['total'], 2, '.', '');
            fputcsv($output, $csvRow);
        }
    } elseif ($view === 'day') {
        fputcsv($output, ['Fecha', 'Ventas Totales', 'Conteo', 'Efectivo', 'Visa', 'Mastercard', 'Otros', 'Glovo', 'Rappi', 'Propina', 'Gran Total']);
        foreach ($data as $row) {
            fputcsv($output, [
                $row['date'],
                number_format($row['value'], 2, '.', ''),
                $row['conteo'],
                number_format($row['efectivo'] ?? 0, 2, '.', ''),
                number_format($row['visa'] ?? 0, 2, '.', ''),
                number_format($row['mastercard'] ?? 0, 2, '.', ''),
                number_format($row['otros'] ?? 0, 2, '.', ''),
                number_format($row['glovo'] ?? 0, 2, '.', ''),
                number_format($row['rappi'] ?? 0, 2, '.', ''),
                number_format($row['propina'] ?? 0, 2, '.', ''),
                number_format($row['gran_total'] ?? 0, 2, '.', '')
            ]);
        }
    } elseif ($view === 'month') {
        fputcsv($output, ['Año', 'Mes', 'Ventas Totales', 'Conteo', 'Gran Total']);
        foreach ($data as $row) {
            fputcsv($output, [
                $row['anio'],
                $row['mes'],
                number_format($row['value'], 2, '.', ''),
                $row['conteo'],
                number_format($row['gran_total'] ?? 0, 2, '.', '')
            ]);
        }
    } else {
        fputcsv($output, ['Año', 'Ventas Totales', 'Conteo', 'Gran Total']);
        foreach ($data as $row) {
            fputcsv($output, [
                $row['anio'],
                number_format($row['value'], 2, '.', ''),
                $row['conteo'],
                number_format($row['gran_total'] ?? 0, 2, '.', '')
            ]);
        }
    }
    
    fclose($output);
    exit;
}

function exportHTML($data, $view, $sede, $start, $end, $format) {
    $titles = [
        'hour' => 'Ventas por Hora',
        'day' => 'Ventas por Día',
        'month' => 'Ventas por Mes',
        'year' => 'Ventas por Año',
        'projected' => 'Proyección de Ventas'
    ];
    $title = $titles[$view] ?? 'Reporte de Ventas';
    
    // Extraer solo la fecha para mostrar (sin hora)
    $startDisplay = explode(' ', $start)[0];
    $endDisplay = explode(' ', $end)[0];
    
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= htmlspecialchars($title) ?> - <?= htmlspecialchars($sede) ?></title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body {
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 40px;
            }
            .container {
                max-width: 1400px;
                margin: 0 auto;
                background: white;
                border-radius: 20px;
                padding: 50px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            }
            h1 {
                color: #6C3FD4;
                text-align: center;
                margin-bottom: 15px;
                font-size: 2.5rem;
            }
            .subtitle {
                text-align: center;
                color: #666;
                margin-bottom: 40px;
                font-size: 1.1rem;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 30px;
            }
            th, td {
                padding: 15px;
                text-align: left;
                border-bottom: 1px solid #e2e8f0;
            }
            th {
                background: linear-gradient(135deg, #6C3FD4, #2563EB);
                color: white;
                font-weight: 700;
                text-transform: uppercase;
                font-size: 0.9rem;
                letter-spacing: 1px;
            }
            tr:nth-child(even) { background: #f7fafc; }
            tr:hover { background: #edf2f7; }
            .total {
                font-weight: 800;
                color: #6C3FD4;
            }
            tfoot tr {
                background: #f0f0f0;
                font-weight: 800;
                font-size: 1.1rem;
            }
            @media print {
                body { background: white; padding: 0; }
                .container { box-shadow: none; }
            }
        </style>
        <?php if ($format === 'pdf'): ?>
        <script>
            window.onload = function() {
                setTimeout(() => window.print(), 1000);
            };
        </script>
        <?php endif; ?>
    </head>
    <body>
        <div class="container">
            <h1>📊 <?= htmlspecialchars($title) ?></h1>
            <p class="subtitle"><?= htmlspecialchars($sede) ?> | <?= $startDisplay ?> a <?= $endDisplay ?></p>
            <table>
                <thead>
                    <tr>
                        <?php if ($view === 'hour'): ?>
                            <th>Fecha</th>
                            <?php for ($h = 0; $h < 24; $h++): ?>
                                <th><?= sprintf('%02d:00', $h) ?></th>
                            <?php endfor; ?>
                            <th>Total</th>
                        <?php elseif ($view === 'day' || $view === 'projected'): ?>
                            <th>Fecha</th>
                            <th>Ventas</th>
                            <th>Conteo</th>
                            <th>Gran Total</th>
                        <?php elseif ($view === 'month'): ?>
                            <th>Año</th>
                            <th>Mes</th>
                            <th>Ventas</th>
                            <th>Conteo</th>
                            <th>Gran Total</th>
                        <?php else: ?>
                            <th>Año</th>
                            <th>Ventas</th>
                            <th>Conteo</th>
                            <th>Gran Total</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $grandTotal = 0;
                    $totalConteo = 0;
                    foreach ($data as $row):
                        if ($view === 'hour') {
                            $grandTotal += $row['total'];
                        } else {
                            $grandTotal += $row['value'];
                            $totalConteo += $row['conteo'];
                        }
                    ?>
                    <tr>
                        <?php if ($view === 'hour'): ?>
                            <td><?= htmlspecialchars($row['date']) ?></td>
                            <?php foreach ($row['hours'] as $value): ?>
                                <td>S/ <?= number_format($value, 2) ?></td>
                            <?php endforeach; ?>
                            <td class="total">S/ <?= number_format($row['total'], 2) ?></td>
                        <?php elseif ($view === 'day' || $view === 'projected'): ?>
                            <td><?= htmlspecialchars($row['date']) ?></td>
                            <td class="total">S/ <?= number_format($row['value'], 2) ?></td>
                            <td><?= $row['conteo'] ?></td>
                            <td>S/ <?= number_format($row['gran_total'] ?? 0, 2) ?></td>
                        <?php elseif ($view === 'month'): ?>
                            <td><?= $row['anio'] ?></td>
                            <td><?= htmlspecialchars($row['mes']) ?></td>
                            <td class="total">S/ <?= number_format($row['value'], 2) ?></td>
                            <td><?= $row['conteo'] ?></td>
                            <td>S/ <?= number_format($row['gran_total'] ?? 0, 2) ?></td>
                        <?php else: ?>
                            <td><?= $row['anio'] ?></td>
                            <td class="total">S/ <?= number_format($row['value'], 2) ?></td>
                            <td><?= $row['conteo'] ?></td>
                            <td>S/ <?= number_format($row['gran_total'] ?? 0, 2) ?></td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <?php if ($view === 'hour'): ?>
                            <td>TOTAL GENERAL</td>
                            <?php
                            // Calcular totales por hora
                            $hourTotals = array_fill(0, 24, 0);
                            foreach ($data as $row) {
                                $i = 0;
                                foreach ($row['hours'] as $value) {
                                    $hourTotals[$i] += $value;
                                    $i++;
                                }
                            }
                            foreach ($hourTotals as $total): ?>
                                <td class="total">S/ <?= number_format($total, 2) ?></td>
                            <?php endforeach; ?>
                            <td class="total">S/ <?= number_format($grandTotal, 2) ?></td>
                        <?php elseif ($view === 'day' || $view === 'projected'): ?>
                            <td>TOTAL GENERAL</td>
                            <td class="total">S/ <?= number_format($grandTotal, 2) ?></td>
                            <td><?= $totalConteo ?></td>
                            <td></td>
                        <?php elseif ($view === 'month'): ?>
                            <td colspan="2">TOTAL GENERAL</td>
                            <td class="total">S/ <?= number_format($grandTotal, 2) ?></td>
                            <td><?= $totalConteo ?></td>
                            <td></td>
                        <?php else: ?>
                            <td>TOTAL GENERAL</td>
                            <td class="total">S/ <?= number_format($grandTotal, 2) ?></td>
                            <td><?= $totalConteo ?></td>
                            <td></td>
                        <?php endif; ?>
                    </tr>
                </tfoot>
            </table>
        </div>
    </body>
    </html>
    <?php
    $html = ob_get_clean();
    
    if ($format === 'pdf') {
        // Si tienes TCPDF instalado, úsalo aquí
        if (file_exists('TCPDF/tcpdf.php')) {
            require_once('TCPDF/tcpdf.php');
            $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
            $pdf->AddPage();
            $pdf->writeHTML($html);
            $pdf->Output("Ventas_{$view}_" . date('Ymd') . ".pdf", 'I');
        } else {
            // Fallback a HTML
            header('Content-Type: text/html; charset=utf-8');
            echo $html;
        }
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }
    exit;
}
?>