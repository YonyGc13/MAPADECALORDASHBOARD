<?php
// ============================================================================
// EstadisticosGustavo.php — BACKEND FINAL (CORREGIDO)
// SQL: Respeta exactamente las 6 consultas originales del TXT
// Tema: background: linear-gradient(135deg, #667eea 0%, #764ba2 100%)
// ============================================================================

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', 'C:/logs/estadisticos_error.log');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// === PARÁMETROS ===
$format     = strtolower($_GET['format']     ?? 'json');
$reportType = $_GET['reportType']            ?? '1';
$sede       = $_GET['sede']                  ?? 'Sede desconocida';
$server     = $_GET['Poolsip']               ?? null;

error_log(sprintf("[%s] Reporte:%s | Sede:%s | Server:%s | Formato:%s\n",
    date('Y-m-d H:i:s'), $reportType, $sede, $server ?? 'NULL', $format));

// === VALIDACIONES ===
if (!in_array($format, ['json','pdf','html','excel'])) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Formato no soportado. Use: json, pdf, html o excel','timestamp'=>date('Y-m-d H:i:s')]);
    exit;
}
if (!$server || !filter_var($server, FILTER_VALIDATE_IP)) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Parámetro "Poolsip" obligatorio y debe ser IP válida.','timestamp'=>date('Y-m-d H:i:s')]);
    exit;
}
if (!in_array($reportType, ['1','2','3','4','5','6'])) {
    http_response_code(400);
    echo json_encode(['success'=>false,'error'=>'Tipo de reporte inválido. Use: 1 al 6','timestamp'=>date('Y-m-d H:i:s')]);
    exit;
}

$database    = "RM";
$username    = "sa";
$password    = "380-420";
$conn        = null;
$sql         = "";
$reportTitle = "";

try {
    // === FECHAS ===
    $startInput = $_GET['start'] ?? null;
    $endInput   = $_GET['end']   ?? null;

    if ($startInput) {
        $d1 = DateTime::createFromFormat('Y-m-d', $startInput);
        if (!$d1 || $d1->format('Y-m-d') !== $startInput)
            throw new Exception("Formato de fecha inválido en 'start'. Use YYYY-MM-DD.");
        $start = $d1->format('Y-m-d');
    } else {
        $start = (new DateTime('first day of this month'))->format('Y-m-d');
    }

    if ($endInput) {
        $d2 = DateTime::createFromFormat('Y-m-d', $endInput);
        if (!$d2 || $d2->format('Y-m-d') !== $endInput)
            throw new Exception("Formato de fecha inválido en 'end'. Use YYYY-MM-DD.");
        $end = $d2->format('Y-m-d');
    } else {
        $end = (new DateTime('last day of this month'))->format('Y-m-d');
    }

    if ($start > $end)
        throw new Exception("La fecha inicio no puede ser mayor que la fecha fin.");

    // === CONEXIÓN ===
    $connStr = "sqlsrv:server=$server;database=$database;ConnectionPooling=0";
    $conn = new PDO($connStr, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    try {
        $conn->exec("sp_configure 'show advanced options', 1");
        $conn->exec("RECONFIGURE");
        $conn->exec("sp_configure 'Ad Hoc Distributed Queries', 1");
        $conn->exec("RECONFIGURE");
    } catch (PDOException $e) {
        error_log("Warning AdHoc: " . $e->getMessage());
    }

    // OPENDATASOURCE con el server dinámico
    $DS = "OPENDATASOURCE('SQLNCLI','Server=$server;Database=$database;User ID=$username;Password=$password;')";

    // =========================================================================
    // SQL EXACTO DEL TXT — Solo se reemplaza la IP fija por $server dinámico
    // Y SE CORREGIRAN LOS ALIAS DE COLUMNAS SEGÚN SOLICITUD
    // =========================================================================
    switch ($reportType) {

        // ---------------------------------------------------------------------
        // 1. Reporte de Ventas por Método de Pago (SIN CAMBIOS)
        // ---------------------------------------------------------------------
        case '1':
            $reportTitle = "Ventas por Método de Pago";
            $sql = "
SELECT 
    CAST(A.Fecha AS DATE) AS Fecha,
    COUNT(A.IDFactura) AS Conteo,
    SUM(ISNULL(A.Total, 0)) - SUM(ISNULL(A.Descuento, 0)) AS Total, 
    SUM(A.Descuento) AS Descuento,
    SUM(A.Efectivo) AS Efectivo,
    SUM(A.Visa) AS Visa,
    SUM(A.Mastercard) AS Mastercard,
    SUM(A.OtrosPagos) AS Otros,
    SUM(A.Glovo) AS PedidosYa,
    SUM(A.Rappi) AS Rappi,
    SUM(A.Propina) AS Propina,
    SUM(
        ISNULL(A.Efectivo,0) + 
        ISNULL(A.Visa,0) + 
        ISNULL(A.Mastercard,0) + 
        ISNULL(A.OtrosPagos,0) + 
        ISNULL(A.Glovo,0) + 
        ISNULL(A.Rappi,0) + 
        ISNULL(A.Propina,0) +
	ISNULL(A.Descuento,0)
    ) AS Total_descuento
FROM $DS.[RM].[dbo].[Ventas] A
WHERE 
    CAST(A.Fecha AS DATE) BETWEEN ? AND ?
    AND A.Cancelado = 0
GROUP BY CAST(A.Fecha AS DATE)
ORDER BY Fecha DESC;";
            break;

        // ---------------------------------------------------------------------
        // 2. Reporte de Rendimiento por Vendedor / Cajero ✅ CORREGIDO
        // ---------------------------------------------------------------------
        case '2':
            $reportTitle = "Rendimiento por Vendedor/Cajero";
            $sql = "
SELECT 
    A.Usuario AS [USUARIO],
    ISNULL(F.DesVendedor, A.Usuario) AS [NOMBRES],
    COUNT(A.IDFactura) AS [CONTEO-C.P],
    SUM(ISNULL(A.Total, 0)) - SUM(ISNULL(A.Descuento, 0)) AS [TOTAL-VENDIDO]
FROM $DS.[RM].[dbo].[Ventas] A
LEFT JOIN $DS.[RM].[dbo].[Vendedores] F ON A.IDVendedor = F.IDVendedor
WHERE CAST(A.Fecha AS DATE) BETWEEN ? AND ?
AND A.Cancelado = 0
GROUP BY A.Usuario, F.DesVendedor
ORDER BY [CONTEO-C.P] DESC;";
            break;

        // ---------------------------------------------------------------------
        // 3. Reporte Consolidado por Todos los Canales ✅ CORREGIDO
        // ---------------------------------------------------------------------
        case '3':
            $reportTitle = "Consolidado por Canales de Venta";
            $sql = "
SELECT 
    CASE 
         WHEN A.canaldeventa = 'M' THEN 'MESA'
         WHEN A.canaldeventa = 'D' THEN 'DELIVERY'
         WHEN A.canaldeventa = 'L' THEN 'LLEVAR'
         WHEN A.canaldeventa = 'G' THEN 'PEDIDOS YA'
         WHEN A.canaldeventa = 'R' THEN 'RAPPI' 
        ELSE 'OTROS'
    END AS [Canal],
    COUNT(A.IDFactura) AS [CONTEO-C.P],
    SUM(ISNULL(A.Total, 0)) - SUM(ISNULL(A.Descuento, 0)) AS [Venta-TOTAL],
    SUM(A.efectivo) AS [Efectivo],
    SUM(A.visa + A.mastercard) AS [Tarjetas],
    SUM(A.propina) AS [Propinas]
FROM $DS.[RM].[dbo].[Ventas] A
WHERE CAST(A.Fecha AS DATE) BETWEEN ? AND ?
AND A.Cancelado = 0
GROUP BY 
    CASE 
         WHEN A.canaldeventa = 'M' THEN 'MESA'
         WHEN A.canaldeventa = 'D' THEN 'DELIVERY'
         WHEN A.canaldeventa = 'L' THEN 'LLEVAR'
         WHEN A.canaldeventa = 'G' THEN 'PEDIDOS YA'
         WHEN A.canaldeventa = 'R' THEN 'RAPPI' 
        ELSE 'OTROS'
    END
ORDER BY [Venta-TOTAL] DESC;";
            break;

        // ---------------------------------------------------------------------
        // 4. TOP 15 Productos Más Vendidos (por cantidad) ✅ CORREGIDO
        // ---------------------------------------------------------------------
        case '4':
            $reportTitle = "TOP 15 Productos Más Vendidos";
            $sql = "
SELECT TOP 15
    D.idprod AS [CODIGO],
    D.desprod AS [DESCRIPCION],
    SUM(A.cantidad) AS [CANTIDAD-VENDIDA],
    SUM(A.cantidad * A.punit) AS [MONTO-TOTAL],
    COUNT(DISTINCT B.idfactura) AS [CONTEO-C.P]
FROM $DS.[RM].[dbo].[detalleventas] A 
INNER JOIN $DS.[RM].[dbo].[ventas] B ON A.idfactura = B.idfactura
INNER JOIN $DS.[RM].[dbo].[productos] D ON A.idexamen = D.idprod
WHERE CAST(B.Fecha AS DATE) BETWEEN ? AND ?
  AND B.Cancelado = 0
GROUP BY D.idprod, D.desprod
ORDER BY [CANTIDAD-VENDIDA] DESC;";
            break;

        // ---------------------------------------------------------------------
        // 5. TOP 10 Productos Menos Vendidos (con al menos 1 venta) ✅ CORREGIDO
        // ---------------------------------------------------------------------
        case '5':
            $reportTitle = "TOP 10 Productos Menos Vendidos";
            $sql = "
SELECT TOP 10
    D.idprod AS [CODIGO],
    D.desprod AS [DESCRIPCION],
    SUM(A.cantidad) AS [CANTIDAD-VENDIDA],
    SUM(A.cantidad * A.punit) AS [Total-Ventas]
FROM $DS.[RM].[dbo].[detalleventas] A 
INNER JOIN $DS.[RM].[dbo].[ventas] B ON A.idfactura = B.idfactura
INNER JOIN $DS.[RM].[dbo].[productos] D ON A.idexamen = D.idprod
WHERE CAST(B.Fecha AS DATE) BETWEEN ? AND ?
  AND B.Cancelado = 0
GROUP BY D.idprod, D.desprod
HAVING SUM(A.cantidad) > 0
ORDER BY [CANTIDAD-VENDIDA] ASC;";
            break;

        // ---------------------------------------------------------------------
        // 6. Ventas por canal y tipo comprobante ✅ CORREGIDO
        // ---------------------------------------------------------------------
        case '6':
            $reportTitle = "Ventas por Canal y Tipo Comprobante";
            $sql = "
-- 1. DEFINICIÓN DE PARÁMETROS (Reemplaza los '?' de tu app por estas variables si es necesario)
DECLARE @FechaInicio DATE = ?;
DECLARE @FechaFin DATE = ?;

-- 2. VARIABLES DE CONTROL DE TURNO (Para no repetir el cálculo en el WHERE)
DECLARE @Desde DATETIME = DATEADD(HOUR, 10, CAST(@FechaInicio AS DATETIME));
DECLARE @Hasta DATETIME = DATEADD(SECOND, 3599, DATEADD(DAY, 1, CAST(@FechaFin AS DATETIME)));

SELECT 
    -- Para mostrar la fecha comercial del reporte, usamos la fecha de inicio seleccionada
  FORMAT(CAST(B.fecha AS DATETIME), 'yy/MM/dd HH:mm:ss') AS [Fecha-Venta],
    A.idfactura AS [ID-FACTURA],                -- <-- Agregado
    D.idprod AS [CODIGO],
    D.desprod AS [DESCRIPCION],
    A.DesGrupoD AS [GRUPO],                     -- <-- Agregado
    A.DesSubgrupoD AS [SUBGRUPO],               -- <-- Agregado
    SUM(A.cantidad) AS [CANTIDAD-VENDIDA],
    CAST(ROUND(AVG(A.punit), 2) AS DECIMAL(10,2)) AS [PRECIO-UNITARIO],
    CAST(ROUND(SUM(A.cantidad * A.punit), 2) AS DECIMAL(10,2)) AS [MONTO-TOTAL],
    CASE 
        WHEN B.canaldeventa = 'M' THEN 'MESA'
        WHEN B.canaldeventa = 'D' THEN 'DELIVERY'
        WHEN B.canaldeventa = 'L' THEN 'LLEVAR'
        WHEN B.canaldeventa = 'G' THEN 'PEDIDOS YA'
        WHEN B.canaldeventa = 'R' THEN 'RAPPI' 
        ELSE 'OTROS'
    END AS [Canal-Venta],
    B.Tiposerv AS [TIPO-COMPROBANTE],
    B.SerieFB + '-' + CAST(B.NroDocFB AS VARCHAR(20)) AS [COMPROBANTE] -- Cambiado el nombre para reflejar que es uno solo por fila
FROM [RM].[dbo].[detalleventas] A 
INNER JOIN [RM].[dbo].[ventas] B ON A.idfactura = B.idfactura
INNER JOIN [RM].[dbo].[productos] D ON A.idexamen = D.idprod
WHERE B.Fecha >= @Desde  
  AND B.Fecha <= @Hasta
  AND B.Cancelado = 0
GROUP BY 
    A.idfactura,                                -- <-- Agregado al GROUP BY
    D.idprod,
    D.desprod,
    A.DetDesProd,                               -- <-- Agregado al GROUP BY
    A.DesGrupoD,                                -- <-- Agregado al GROUP BY
    A.DesSubgrupoD,                             -- <-- Agregado al GROUP BY
    CASE 
        WHEN B.canaldeventa = 'M' THEN 'MESA'
        WHEN B.canaldeventa = 'D' THEN 'DELIVERY'
        WHEN B.canaldeventa = 'L' THEN 'LLEVAR'
        WHEN B.canaldeventa = 'G' THEN 'PEDIDOS YA'
        WHEN B.canaldeventa = 'R' THEN 'RAPPI' 
        ELSE 'OTROS'
    END,
    B.Tiposerv,
    B.SerieFB, 
    B.NroDocFB
ORDER BY [CANTIDAD-VENDIDA] DESC;";
            break;
    }

    error_log("SQL: " . str_replace($password, '***', $sql));

    $stmt = $conn->prepare($sql);
    $stmt->execute([$start, $end]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalRecords = count($rows);
    error_log("Registros: $totalRecords");

    // =========================================================================
    // MAPA DE CALOR — escala blanco → #667eea → #764ba2
    // =========================================================================
    function getHeatColor($value, $min, $max) {
        if (!$value || $value == 0) return '#ffffff';
        $range = $max - $min;
        if ($range == 0) return '#667eea';
        $t = ($value - $min) / $range;
        if ($t < 0.5) {
            $r = round(255 + (102 - 255) * ($t / 0.5));
            $g = round(255 + (126 - 255) * ($t / 0.5));
            $b = round(255 + (234 - 255) * ($t / 0.5));
        } else {
            $r = round(102 + (118 - 102) * (($t - 0.5) / 0.5));
            $g = round(126 + (75  - 126) * (($t - 0.5) / 0.5));
            $b = round(234 + (162 - 234) * (($t - 0.5) / 0.5));
        }
        return sprintf('#%02x%02x%02x',
            max(0,min(255,$r)), max(0,min(255,$g)), max(0,min(255,$b)));
    }

    // =========================================================================
    // FORMATO HTML
    // =========================================================================
    if ($format === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        $nums = [];
        foreach ($rows as $row)
            foreach ($row as $v)
                if (is_numeric($v) && floatval($v) > 0) $nums[] = floatval($v);
        $mn = !empty($nums) ? min($nums) : 0;
        $mx = !empty($nums) ? max($nums) : 1;
        ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title><?= htmlspecialchars($reportTitle) ?></title>
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;padding:24px}
.wrap{background:#fff;border-radius:18px;box-shadow:0 20px 60px rgba(0,0,0,.35);overflow:hidden;max-width:100%}
.hdr{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#fff;padding:36px;text-align:center}
.hdr h1{font-size:26px;font-weight:700;margin-bottom:8px}
.hdr p{opacity:.85;font-size:13px}
.info{background:linear-gradient(135deg,rgba(102,126,234,.08) 0%,rgba(118,75,162,.08) 100%);padding:16px 24px;text-align:center;font-size:13px;color:#4a4070;border-bottom:3px solid #667eea}
.info strong{color:#764ba2}
.tbl-wrap{overflow-x:auto;padding:28px}
table{border-collapse:separate;border-spacing:0;width:100%;font-size:12px}
th,td{padding:11px 10px;text-align:center;border:1px solid #e0dcf0}
th{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:#fff;font-weight:600;position:sticky;top:0;z-index:1}
.hc{font-weight:600;transition:transform .2s,box-shadow .2s;cursor:default}
.hc:hover{transform:scale(1.04);box-shadow:0 4px 14px rgba(102,126,234,.4);z-index:2;position:relative}
.foot{background:linear-gradient(135deg,rgba(102,126,234,.06) 0%,rgba(118,75,162,.06) 100%);padding:16px;text-align:center;font-size:11px;color:#8b82aa}
</style>
</head>
<body>
<div class="wrap">
  <div class="hdr">
    <h1>📊 <?= htmlspecialchars($reportTitle) ?></h1>
    <p>Sistema de Reportes Avanzados</p>
  </div>
  <div class="info">
    <strong>Sede:</strong> <?= htmlspecialchars($sede) ?> &nbsp;|&nbsp;
    <strong>Periodo:</strong> <?= htmlspecialchars($start) ?> al <?= htmlspecialchars($end) ?> &nbsp;|&nbsp;
    <strong>Registros:</strong> <?= $totalRecords ?>
  </div>
  <div class="tbl-wrap">
    <table>
      <thead><tr>
        <?php if(!empty($rows)) foreach(array_keys($rows[0]) as $col): ?>
          <th><?= htmlspecialchars($col) ?></th>
        <?php endforeach; ?>
      </tr></thead>
      <tbody>
        <?php foreach($rows as $r): ?>
          <tr>
          <?php foreach($r as $k=>$v):
            $n = floatval($v); $isN = is_numeric($v) && $n > 0;
            $bg  = $isN ? getHeatColor($n,$mn,$mx) : '#ffffff';
            $txt = ($isN && $n > $mx*0.6) ? '#ffffff' : '#2d1e4e';
          ?>
            <td class="hc" style="background:<?=$bg?>;color:<?=$txt?>" title="<?=htmlspecialchars($k)?>: <?=htmlspecialchars($v)?>">
              <?= htmlspecialchars($v) ?>
            </td>
          <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="foot">Generado el <?= date('d/m/Y H:i:s') ?> · Sistema de Reportes de Ventas</div>
</div>
</body>
</html>
        <?php
        exit;
    }
    echo json_encode([
        'success'      => true,
        'reportType'   => $reportType,
        'reportTitle'  => $reportTitle,
        'sede'         => $sede,
        'period'       => ['start'=>$start,'end'=>$end],
        'totalRecords' => $totalRecords,
        'data'         => $rows,
        'timestamp'    => date('Y-m-d H:i:s')
    ], JSON_NUMERIC_CHECK|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT);

} catch (PDOException $e) {
    error_log("PDO: ".$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>'BD: '.$e->getMessage(),'code'=>$e->getCode(),
        'sql'=>str_replace($password,'***',$sql??''),'timestamp'=>date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    error_log("EX: ".$e->getMessage());
    http_response_code(500);
    echo json_encode(['success'=>false,'error'=>$e->getMessage(),'timestamp'=>date('Y-m-d H:i:s')], JSON_UNESCAPED_UNICODE);
} finally {
    $conn = null;
}
?>