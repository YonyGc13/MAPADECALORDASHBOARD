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
define('DB_USERNAME', 'sa');
define('DB_PASSWORD', '380-420');
define('DB_DATABASE', 'RM');

// ============================================================================
// FUNCIONES DE UTILIDAD - FECHAS Y CÁLCULOS
// ============================================================================
function parseLimaDate($dateStr) {
    if (!$dateStr) return false;
    $dateStr = trim($dateStr);
    
    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $dateStr);
    if ($dt && $dt->format('Y-m-d H:i:s') === $dateStr) return $dt;
    
    $dt = DateTime::createFromFormat('Y-m-d', $dateStr);
    if ($dt && $dt->format('Y-m-d') === $dateStr) return $dt;
    
    return false;
}

function normalizeForSQL($dt, $boundary = 'start') {
    if (!$dt) return null;
    $clone = clone $dt;
    if ($boundary === 'start') {
        $clone->setTime(10, 0, 0);
    } else {
        $clone->modify('+1 day');
        $clone->setTime(10, 0, 0);
    }
    return $clone->format('Y-m-d\TH:i:s');
}

function calculateVariance($current, $previous, $decimals = 2) {
    if ($previous === null || $previous == 0) {
        return $current > 0 
            ? ['absolute' => $current, 'percent' => 100.00, 'trend' => 'up'] 
            : ['absolute' => 0, 'percent' => 0.00, 'trend' => 'neutral'];
    }
    $absolute = $current - $previous;
    $percent = ($absolute / abs($previous)) * 100;
    return [
        'absolute' => round($absolute, $decimals),
        'percent' => round($percent, $decimals),
        'trend' => $absolute > 0 ? 'up' : ($absolute < 0 ? 'down' : 'neutral')
    ];
}

// ============================================================================
// CONFIGURACIÓN Y VALIDACIÓN DE PARÁMETROS
// ============================================================================
$format = strtolower($_GET['format'] ?? 'json');
$view = strtolower($_GET['view'] ?? 'day');
$serverIP = $_GET['Poolsip'] ?? '';
$startInput = $_GET['start'] ?? null;
$endInput = $_GET['end'] ?? null;
$compare = filter_var($_GET['compare'] ?? false, FILTER_VALIDATE_BOOLEAN);
$comparePeriod = $_GET['compare_period'] ?? 'previous';
$sede = $_GET['sede'] ?? 'Sistema de Ventas';

// Validaciones básicas
if (!in_array($format, ['json', 'html', 'excel'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Formato no soportado'], JSON_UNESCAPED_UNICODE));
}
if (!in_array($view, ['hour', 'day', 'month', 'year'])) {
    http_response_code(400);
    exit(json_encode(['error' => 'Vista no soportada'], JSON_UNESCAPED_UNICODE));
}
if (!$serverIP) {
    http_response_code(400);
    exit(json_encode(['error' => 'Parámetro Poolsip es obligatorio'], JSON_UNESCAPED_UNICODE));
}

$d1 = parseLimaDate($startInput);
$d2 = parseLimaDate($endInput);
if (!$d1 || !$d2 || $d1 > $d2) {
    http_response_code(400);
    exit(json_encode(['error' => 'Fechas inválidas'], JSON_UNESCAPED_UNICODE));
}

// Límites de rango
$maxRangeByView = ['hour' => 31, 'day' => 365, 'month' => 730, 'year' => 1825];
$maxRangeDays = $maxRangeByView[$view] ?? 365;
if ($d1->diff($d2)->days > $maxRangeDays) {
    http_response_code(400);
    exit(json_encode(['error' => "Rango máximo para vista '{$view}': {$maxRangeDays} días"], JSON_UNESCAPED_UNICODE));
}

$start = normalizeForSQL($d1, 'start');
$end = normalizeForSQL($d2, 'end');
$username = DB_USERNAME;
$password = DB_PASSWORD;
$database = DB_DATABASE;

try {
    // ============================================================================
    // CONEXIÓN A SQL SERVER
    // ============================================================================
    $connMaster = new PDO("sqlsrv:server=localhost;database=master", $username, $password);
    $connMaster->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $connMaster->exec("sp_configure 'show advanced options', 1");
    $connMaster->exec("RECONFIGURE");
    $connMaster->exec("sp_configure 'Ad Hoc Distributed Queries', 1");
    $connMaster->exec("RECONFIGURE");
    
    // ============================================================================
    // CONSULTAS SEGÚN VISTA CON SOPORTE DE COMPARACIÓN
    // ============================================================================
    $sql = '';
    
    switch ($view) {
        case 'day':
            // Fechas para comparación
            $prevStart = clone $d1;
            $prevEnd = clone $d2;
            if ($compare && $comparePeriod === 'same_last_year') {
                $prevStart->modify('-1 year');
                $prevEnd->modify('-1 year');
            } elseif ($compare) {
                $interval = $d1->diff($d2)->days + 1;
                $prevStart->modify("-{$interval} days");
                $prevEnd = clone $d1;
                $prevEnd->modify('-1 day');
            }
            $prevStartSQL = normalizeForSQL($prevStart, 'start');
            $prevEndSQL = normalizeForSQL($prevEnd, 'end');
            
            $compareJoin = $compare ? "
                LEFT JOIN (
                    SELECT CAST(Fecha AS DATE) AS DiaPrev, SUM(Total) AS PrevTotal
                    FROM OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[VENTAS]
                    WHERE Fecha >= '$prevStartSQL' AND Fecha <= '$prevEndSQL' AND Cancelado = '0'
                    GROUP BY CAST(Fecha AS DATE)
                ) p ON CAST(c.Fecha AS DATE) = p.DiaPrev
            " : "";
            
            $compareSelect = $compare ? ", p.PrevTotal, 
                CASE WHEN p.PrevTotal IS NOT NULL AND p.PrevTotal != 0 
                    THEN ROUND(((c.Totales - p.PrevTotal) / p.PrevTotal) * 100, 2) 
                    ELSE NULL END AS VariacionPct,
                CASE WHEN p.PrevTotal IS NOT NULL 
                    THEN c.Totales - p.PrevTotal ELSE NULL END AS VariacionAbs" : "";
            
            $sql = "
                SELECT 
                    CAST(c.Fecha AS DATE) AS FECHA,
                    '$sede' AS LOCALS,
                    COUNT(c.IDFactura) AS Conteo,
                    SUM(c.Total) AS TOTAL_VENTA, 
                    SUM(c.Descuento) AS TOTAL_DESCUENTO,
                    SUM(c.Efectivo) AS EFECTIVO,
                    SUM(c.Visa + c.Mastercard + c.OtrosPagos) AS TARJETA,
                    SUM(c.Glovo + c.Rappi) AS DELIVERY,
                    SUM(c.Propina) AS TOTAL_PROPINA,
                    SUM(c.Efectivo + c.Visa + c.Mastercard + c.OtrosPagos + c.Glovo + c.Rappi + c.Propina) AS GRAN_TOTAL
                    $compareSelect
                FROM OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[VENTAS] c
                $compareJoin
                WHERE c.Fecha >= '$start' AND c.Fecha <= '$end' AND c.Cancelado = '0'
                GROUP BY CAST(c.Fecha AS DATE) $compareSelect
                ORDER BY FECHA
            ";
            break;
            
        case 'month':
            $compareJoin = $compare ? "
                LEFT JOIN (
                    SELECT YEAR(Fecha) AS AnioP, MONTH(Fecha) AS MesP, SUM(Total) AS PrevTotal
                    FROM OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[VENTAS]
                    WHERE Fecha >= DATEADD(YEAR, -1, '$start') AND Fecha <= DATEADD(YEAR, -1, '$end') AND Cancelado = '0'
                    GROUP BY YEAR(Fecha), MONTH(Fecha)
                ) p ON YEAR(c.Fecha) = p.AnioP AND MONTH(c.Fecha) = p.MesP
            " : "";
            
            $compareSelect = $compare ? ", p.PrevTotal,
                CASE WHEN p.PrevTotal IS NOT NULL AND p.PrevTotal != 0 
                    THEN ROUND(((SUM(c.Total) - p.PrevTotal) / p.PrevTotal) * 100, 2) 
                    ELSE NULL END AS VariacionPct,
                CASE WHEN p.PrevTotal IS NOT NULL 
                    THEN SUM(c.Total) - p.PrevTotal ELSE NULL END AS VariacionAbs" : "";
            
            $sql = "
                SELECT 
                    YEAR(c.Fecha) AS ANIO,
                    DATENAME(MONTH, c.Fecha) AS MES,
                    '$sede' AS LOCALS,
                    COUNT(c.IDFactura) AS Conteo,
                    SUM(c.Total) AS TOTAL_VENTA,
                    SUM(c.Descuento) AS TOTAL_DESCUENTO,
                    SUM(c.Efectivo) AS EFECTIVO,
                    SUM(c.Visa + c.Mastercard) AS TARJETA,
                    SUM(c.Propina) AS TOTAL_PROPINA
                    $compareSelect
                FROM OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[VENTAS] c
                $compareJoin
                WHERE c.Fecha >= '$start' AND c.Fecha <= '$end' AND c.Cancelado = '0'
                GROUP BY YEAR(c.Fecha), MONTH(c.Fecha), DATENAME(MONTH, c.Fecha)
                ORDER BY ANIO, MONTH(c.Fecha)
            ";
            break;
            
        case 'year':
            $compareSelect = $compare ? ", 
                LAG(SUM(c.Total)) OVER (ORDER BY YEAR(c.Fecha)) AS PrevTotal,
                CASE WHEN LAG(SUM(c.Total)) OVER (ORDER BY YEAR(c.Fecha)) IS NOT NULL 
                    THEN ROUND(((SUM(c.Total) - LAG(SUM(c.Total)) OVER (ORDER BY YEAR(c.Fecha))) / 
                    LAG(SUM(c.Total)) OVER (ORDER BY YEAR(c.Fecha))) * 100, 2) 
                    ELSE NULL END AS VariacionPct,
                CASE WHEN LAG(SUM(c.Total)) OVER (ORDER BY YEAR(c.Fecha)) IS NOT NULL 
                    THEN SUM(c.Total) - LAG(SUM(c.Total)) OVER (ORDER BY YEAR(c.Fecha)) 
                    ELSE NULL END AS VariacionAbs" : "";
            
            $sql = "
                SELECT 
                    YEAR(c.Fecha) AS ANIO,
                    '$sede' AS LOCALS,
                    COUNT(c.IDFactura) AS Conteo,
                    SUM(c.Total) AS TOTAL_VENTA,
                    SUM(c.Descuento) AS TOTAL_DESCUENTO,
                    SUM(c.Efectivo) AS EFECTIVO,
                    SUM(c.Visa + c.Mastercard) AS TARJETA,
                    SUM(c.Propina) AS TOTAL_PROPINA
                    $compareSelect
                FROM OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[VENTAS] c
                WHERE c.Fecha >= '$start' AND c.Fecha <= '$end' AND c.Cancelado = '0'
                GROUP BY YEAR(c.Fecha)
                ORDER BY ANIO
            ";
            break;
            
        case 'hour':
            $sql = "
                SELECT 
                    CAST(a.Fecha AS DATE) AS FECHA,
                    ROUND(ISNULL([0], 0), 2) AS H00, ROUND(ISNULL([1], 0), 2) AS H01,
                    ROUND(ISNULL([2], 0), 2) AS H02, ROUND(ISNULL([3], 0), 2) AS H03,
                    ROUND(ISNULL([4], 0), 2) AS H04, ROUND(ISNULL([5], 0), 2) AS H05,
                    ROUND(ISNULL([6], 0), 2) AS H06, ROUND(ISNULL([7], 0), 2) AS H07,
                    ROUND(ISNULL([8], 0), 2) AS H08, ROUND(ISNULL([9], 0), 2) AS H09,
                    ROUND(ISNULL([10], 0), 2) AS H10, ROUND(ISNULL([11], 0), 2) AS H11,
                    ROUND(ISNULL([12], 0), 2) AS H12, ROUND(ISNULL([13], 0), 2) AS H13,
                    ROUND(ISNULL([14], 0), 2) AS H14, ROUND(ISNULL([15], 0), 2) AS H15,
                    ROUND(ISNULL([16], 0), 2) AS H16, ROUND(ISNULL([17], 0), 2) AS H17,
                    ROUND(ISNULL([18], 0), 2) AS H18, ROUND(ISNULL([19], 0), 2) AS H19,
                    ROUND(ISNULL([20], 0), 2) AS H20, ROUND(ISNULL([21], 0), 2) AS H21,
                    ROUND(ISNULL([22], 0), 2) AS H22, ROUND(ISNULL([23], 0), 2) AS H23,
                    ROUND(
                        ISNULL([0],0)+ISNULL([1],0)+ISNULL([2],0)+ISNULL([3],0)+ISNULL([4],0)+ISNULL([5],0)+
                        ISNULL([6],0)+ISNULL([7],0)+ISNULL([8],0)+ISNULL([9],0)+ISNULL([10],0)+ISNULL([11],0)+
                        ISNULL([12],0)+ISNULL([13],0)+ISNULL([14],0)+ISNULL([15],0)+ISNULL([16],0)+ISNULL([17],0)+
                        ISNULL([18],0)+ISNULL([19],0)+ISNULL([20],0)+ISNULL([21],0)+ISNULL([22],0)+ISNULL([23],0), 2
                    ) AS TOTAL_DIA
                FROM (
                    SELECT CAST(a.Fecha AS DATE) AS Fecha, DATEPART(HOUR, a.Fecha) AS Hora,
                           SUM(b.PUnit * b.Cantidad) AS TotalVenta
                    FROM OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[ventas] a
                    INNER JOIN OPENDATASOURCE('SQLNCLI','Server=$serverIP;Database=$database;User ID=$username;Password=$password;').[$database].[dbo].[DetalleVentas] b 
                        ON a.idfactura = b.IDFactura
                    WHERE CAST(a.Fecha AS DATE) BETWEEN CAST('$start' AS DATE) AND CAST('$end' AS DATE)
                      AND a.cancelado = 0
                    GROUP BY CAST(a.Fecha AS DATE), DATEPART(HOUR, a.Fecha)
                ) AS SourceTable
                PIVOT (SUM(TotalVenta) FOR Hora IN ([0],[1],[2],[3],[4],[5],[6],[7],[8],[9],[10],[11],[12],[13],[14],[15],[16],[17],[18],[19],[20],[21],[22],[23])) AS PivotTable
                ORDER BY FECHA ASC
            ";
            break;
    }
    
    // ============================================================================
    // EJECUTAR Y PROCESAR RESULTADOS
    // ============================================================================
    $stmt = $connMaster->prepare($sql);
    $stmt->execute();
    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Procesar variaciones para frontend
    if ($compare && in_array($view, ['day', 'month', 'year'])) {
        foreach ($data as &$row) {
            if (isset($row['PrevTotal']) && $row['PrevTotal'] !== null) {
                $var = calculateVariance($row['TOTAL_VENTA'], $row['PrevTotal']);
                $row['VARIACION_ABS'] = $var['absolute'];
                $row['VARIACION_PCT'] = $var['percent'];
                $row['TREND'] = $var['trend'];
            }
        }
    }
    
    // ============================================================================
    // SALIDA SEGÚN FORMATO
    // ============================================================================
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => true, 'data' => $data, 'compare' => $compare], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } elseif ($format === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        // ... (código HTML similar al original, omitido por brevedad)
    } elseif ($format === 'excel') {
        header('Content-Type: application/vnd.ms-excel');
        header('Content-Disposition: attachment; filename="ventas_'.$sede.'_'.$view.'_'.date('Ymd').'.xls"');
        echo "\xEF\xBB\xBF";
        echo "<table border='1'><tr>";
        if (!empty($data)) {
            foreach (array_keys($data[0]) as $h) echo "<th>$h</th>";
            echo "</tr>";
            foreach ($data as $r) {
                echo "<tr>";
                foreach ($r as $v) echo "<td>".htmlspecialchars($v)."</td>";
                echo "</tr>";
            }
        }
        echo "</table>";
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Error DB', 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    error_log("DB Error: ".$e->getMessage());
} finally {
    $connMaster = null;
}
?>