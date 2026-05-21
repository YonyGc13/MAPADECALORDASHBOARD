<?php
// exportarpdf_.php - Mapa de Calor de Ventas por Meses
// Versión corregida: Respeta rango de fechas del frontend (máx. 4 años)

// === CONFIGURACIÓN DE CABECERAS ===
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// === MANEJO DE PREFLIGHT (CORS) ===
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// === DETERMINAR FORMATO DE SALIDA ===
$format = strtolower($_GET['format'] ?? 'json');
$formatosPermitidos = ['json', 'pdf', 'html', 'excel'];
if (!in_array($format, $formatosPermitidos)) {
    http_response_code(400);
    echo json_encode(['error' => 'Formato no soportado. Use: ' . implode(', ', $formatosPermitidos)]);
    exit;
}

// === PARÁMETROS DE ENTRADA ===
$sede = $_GET['sede'] ?? 'Sede desconocida';
$server = $_GET['Poolsip'] ?? '';
$startInput = $_GET['start'] ?? null;
$endInput = $_GET['end'] ?? null;

// Validar servidor
if (!$server) {
    http_response_code(400);
    echo json_encode(['error' => 'Parámetro "Poolsip" es obligatorio.']);
    exit;
}

// === CONFIGURACIÓN DE BASE DE DATOS ===
$database = "master";
$username = "sa";
$password = "380-420";

// === FUNCIÓN PARA VALIDAR Y PROCESAR FECHAS ===
function procesarFechas($startInput, $endInput) {
    $MAX_YEARS = 4;
    
    // Caso 1: Ambas fechas proporcionadas (frontend envía rango completo)
    if ($startInput && $endInput) {
        $d1 = DateTime::createFromFormat('Y-m-d', $startInput);
        $d2 = DateTime::createFromFormat('Y-m-d', $endInput);
        
        if (!$d1 || $d1->format('Y-m-d') !== $startInput) {
            throw new Exception("Formato inválido en 'start'. Use YYYY-MM-DD.");
        }
        if (!$d2 || $d2->format('Y-m-d') !== $endInput) {
            throw new Exception("Formato inválido en 'end'. Use YYYY-MM-DD.");
        }
        if ($d2 < $d1) {
            throw new Exception("La fecha fin no puede ser anterior a la fecha inicio.");
        }
        
        // Validar máximo 4 años
        $diffDays = ($d2->getTimestamp() - $d1->getTimestamp()) / (60 * 60 * 24);
        if ($diffDays > ($MAX_YEARS * 365.25)) {
            throw new Exception("Rango máximo permitido: {$MAX_YEARS} años ({$diffDays} días seleccionados).");
        }
        
        return [$d1->format('Y-m-d'), $d2->format('Y-m-d')];
    }
    
    // Caso 2: Solo fecha inicio → usar 1 año por defecto
    if ($startInput) {
        $d1 = DateTime::createFromFormat('Y-m-d', $startInput);
        if (!$d1 || $d1->format('Y-m-d') !== $startInput) {
            throw new Exception("Formato inválido en 'start'. Use YYYY-MM-DD.");
        }
        $d2 = clone $d1;
        $d2->modify('+1 year');
        return [$d1->format('Y-m-d'), $d2->format('Y-m-d')];
    }
    
    // Caso 3: Sin fechas → año actual
    $start = (new DateTime('first day of january this year'))->format('Y-m-d');
    $end = (new DateTime('last day of december this year'))->format('Y-m-d');
    return [$start, $end];
}

try {
    // === PROCESAR FECHAS ===
    [$start, $end] = procesarFechas($startInput, $endInput);

    // === CONEXIÓN A SQL SERVER ===
    $conn = new PDO("sqlsrv:server=$server;database=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Habilitar consultas distribuidas (si es necesario)
    $conn->exec("sp_configure 'show advanced options', 1");
    $conn->exec("RECONFIGURE");
    $conn->exec("sp_configure 'Ad Hoc Distributed Queries', 1");
    $conn->exec("RECONFIGURE");

    // === CONSULTA SQL OPTIMIZADA ===
    $sql = "
    WITH FacturasNetas AS (
        SELECT 
            MONTH(a.Fecha) AS Mes,
            SUM(b.PUnit * b.Cantidad) - ISNULL(a.Descuento, 0) AS Neto
        FROM OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[ventas] a
        INNER JOIN OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[DetalleVentas] b 
            ON a.idfactura = b.IDFactura
        WHERE CAST(a.Fecha AS DATE) BETWEEN ? AND ?
          AND a.cancelado = 0
        GROUP BY MONTH(a.Fecha), a.idfactura, a.Descuento
    )
    SELECT 
        'TOTAL GENERAL' AS Fecha,
        ROUND(ISNULL([1], 0), 2) AS ENERO,
        ROUND(ISNULL([2], 0), 2) AS FEBRERO,
        ROUND(ISNULL([3], 0), 2) AS MARZO,
        ROUND(ISNULL([4], 0), 2) AS ABRIL,
        ROUND(ISNULL([5], 0), 2) AS MAYO,
        ROUND(ISNULL([6], 0), 2) AS JUNIO,
        ROUND(ISNULL([7], 0), 2) AS JULIO,
        ROUND(ISNULL([8], 0), 2) AS AGOSTO,
        ROUND(ISNULL([9], 0), 2) AS SEPTIEMBRE,
        ROUND(ISNULL([10], 0), 2) AS OCTUBRE,
        ROUND(ISNULL([11], 0), 2) AS NOVIEMBRE,
        ROUND(ISNULL([12], 0), 2) AS DICIEMBRE,
        ROUND(
            ISNULL([1],0)+ISNULL([2],0)+ISNULL([3],0)+ISNULL([4],0)+
            ISNULL([5],0)+ISNULL([6],0)+ISNULL([7],0)+ISNULL([8],0)+
            ISNULL([9],0)+ISNULL([10],0)+ISNULL([11],0)+ISNULL([12],0),
        2) AS TOTAL
    FROM FacturasNetas
    PIVOT (SUM(Neto) FOR Mes IN ([1],[2],[3],[4],[5],[6],[7],[8],[9],[10],[11],[12])) AS pvt;
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$start, $end]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // === COLUMNAS DE MESES PARA PROCESAMIENTO ===
    $monthCols = ['ENERO','FEBRERO','MARZO','ABRIL','MAYO','JUNIO','JULIO','AGOSTO','SEPTIEMBRE','OCTUBRE','NOVIEMBRE','DICIEMBRE'];

    // === CALCULAR MIN/MAX PARA MAPA DE CALOR ===
    $allValues = [];
    foreach ($rows as $r) {
        foreach ($monthCols as $col) {
            $val = (float) ($r[$col] ?? 0);
            if ($val > 0) $allValues[] = $val;
        }
    }
    $minVal = !empty($allValues) ? min($allValues) : 0;
    $maxVal = !empty($allValues) ? max($allValues) : 1;

    // === FUNCIÓN DE COLOR PARA HEATMAP ===
    function getHeatColor($value, $min, $max) {
        if ($value <= 0) return '#f8f9fa';
        $range = $max - $min;
        if ($range == 0) $range = 1;
        $normalized = ($value - $min) / $range;
        $normalized = max(0, min(1, $normalized));
        
        $colors = [
            [76, 175, 80],    // Verde #4CAF50
            [139, 195, 74],   // Verde claro #8BC34A
            [255, 235, 59],   // Amarillo #FFEB3B
            [255, 193, 7],    // Ámbar #FFC107
            [255, 152, 0],    // Naranja #FF9800
            [255, 87, 34],    // Naranja rojizo #FF5722
            [244, 67, 54]     // Rojo #F44336
        ];
        
        $segment = min(floor($normalized * (count($colors) - 1)), count($colors) - 2);
        $localRatio = ($normalized * (count($colors) - 1)) - $segment;
        
        $r = round($colors[$segment][0] + ($colors[$segment+1][0] - $colors[$segment][0]) * $localRatio);
        $g = round($colors[$segment][1] + ($colors[$segment+1][1] - $colors[$segment][1]) * $localRatio);
        $b = round($colors[$segment][2] + ($colors[$segment+1][2] - $colors[$segment][2]) * $localRatio);
        
        return sprintf('#%02x%02x%02x', max(0,min(255,$r)), max(0,min(255,$g)), max(0,min(255,$b)));
    }

    // === EXPORTACIÓN SEGÚN FORMATO ===
    switch ($format) {
        
        // ████████████████████████████████████████████████████████████
        // FORMATO: HTML
        // ████████████████████████████████████████████████████████████
        case 'html':
            header('Content-Type: text/html; charset=utf-8');
            ?>
            <!DOCTYPE html>
            <html lang="es">
            <head>
                <meta charset="utf-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Ventas por Mes - <?= htmlspecialchars($sede) ?></title>
                <style>
                    *{margin:0;padding:0;box-sizing:border-box}
                    body{font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;background:linear-gradient(135deg,#667eea,#764ba2);padding:20px;min-height:100vh}
                    .container{max-width:100%;margin:0 auto;background:white;border-radius:15px;box-shadow:0 20px 60px rgba(0,0,0,0.3);overflow:hidden}
                    .header{background:linear-gradient(135deg,#667eea,#764ba2);color:white;padding:30px;text-align:center}
                    .header h1{font-size:28px;margin-bottom:10px;font-weight:600}
                    .header p{font-size:16px;opacity:0.9}
                    .legend{display:flex;justify-content:center;align-items:center;padding:20px;background:#f8f9fa;border-bottom:1px solid #e9ecef;gap:15px;flex-wrap:wrap}
                    .legend-label{font-weight:600;color:#495057}
                    .legend-color{width:40px;height:25px;border-radius:5px;border:1px solid rgba(0,0,0,0.1)}
                    .legend-text{font-size:12px;color:#6c757d}
                    .table-wrapper{overflow-x:auto;padding:20px}
                    table{border-collapse:separate;border-spacing:0;width:100%;font-size:11px}
                    th,td{padding:10px 8px;text-align:center;border:1px solid #dee2e6}
                    th{background:linear-gradient(135deg,#667eea,#764ba2);color:white;font-weight:600;position:sticky;top:0;z-index:10}
                    td:first-child{background:#f8f9fa;font-weight:600;color:#495057;position:sticky;left:0;z-index:5}
                    td:last-child{background:linear-gradient(135deg,#667eea,#764ba2);color:white;font-weight:700}
                    .heatmap-cell{color:#212529;font-weight:600;position:relative;transition:transform 0.2s}
                    .heatmap-cell:hover{transform:scale(1.05);box-shadow:0 5px 15px rgba(0,0,0,0.2);cursor:pointer;z-index:20}
                    @media print{.legend{page-break-inside:avoid}table{font-size:9px}}
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>📊 REPORTE DE VENTAS POR MES</h1>
                        <p>Sede: <?= htmlspecialchars($sede) ?> | Periodo: <?= htmlspecialchars($start) ?> a <?= htmlspecialchars($end) ?></p>
                    </div>
                    <div class="legend">
                        <span class="legend-label">Mapa de Calor:</span>
                        <div><div class="legend-color" style="background:#4CAF50;"></div><span class="legend-text">Bajo</span></div>
                        <div><div class="legend-color" style="background:#FFEB3B;"></div><span class="legend-text">Medio</span></div>
                        <div><div class="legend-color" style="background:#FF9800;"></div><span class="legend-text">Alto</span></div>
                        <div><div class="legend-color" style="background:#F44336;"></div><span class="legend-text">Muy Alto</span></div>
                    </div>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <?php foreach($monthCols as $m): ?><th><?= $m ?></th><?php endforeach; ?>
                                    <th>Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($rows as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['Fecha']) ?></td>
                                    <?php foreach($monthCols as $m): 
                                        $val = (float)($r[$m] ?? 0);
                                        $color = getHeatColor($val, $minVal, $maxVal);
                                    ?>
                                    <td class="heatmap-cell" style="background-color:<?= $color ?>;" title="<?= number_format($val,2) ?>">
                                        <?= $val > 0 ? number_format($val,2) : '-' ?>
                                    </td>
                                    <?php endforeach; ?>
                                    <td><?= number_format((float)($r['TOTAL'] ?? 0), 2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit;

        // ████████████████████████████████████████████████████████████
        // FORMATO: PDF (TCPDF)
        // ████████████████████████████████████████████████████████████
        case 'pdf':
            // Verificar si TCPDF está disponible
            if (!file_exists('TCPDF/tcpdf.php')) {
                if ($format === 'json') {
                    echo json_encode(['error' => 'Librería TCPDF no encontrada. Instale en carpeta TCPDF/']);
                } else {
                    echo "Error: Librería TCPDF no encontrada.";
                }
                exit;
            }
            require_once('TCPDF/tcpdf.php');
            date_default_timezone_set('America/Lima');
            
            $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
            $pdf->SetCreator('Mapa de Calor de Ventas');
            $pdf->SetAuthor('Sistema Interno');
            $pdf->SetTitle("Ventas por Mes - {$sede}");
            $pdf->SetMargins(8, 12, 8);
            $pdf->SetAutoPageBreak(true, 10);
            $pdf->AddPage();

            // Título
            $pdf->SetFont('helvetica', 'B', 13);
            $pdf->SetTextColor(102, 126, 234);
            $pdf->Cell(0, 8, 'REPORTE DE VENTAS POR MES - MAPA DE CALOR', 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 9);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(0, 5, 'Sede: ' . $sede, 0, 1, 'C');
            $pdf->Cell(0, 5, "Periodo: {$start} a {$end}", 0, 1, 'C');
            $pdf->Ln(3);

            // Leyenda centrada
            $pdf->SetFont('helvetica', 'B', 7);
            $pageWidth = 297; // A4 landscape
            $marginLeft = 8;
            $usableWidth = $pageWidth - 2*$marginLeft;
            
            // Calcular posición X para centrar leyenda
            $legendBlocks = [
                ['color'=>[76,175,80], 'label'=>'Bajo', 'w'=>14],
                ['color'=>[255,235,59], 'label'=>'Medio', 'w'=>16],
                ['color'=>[255,152,0], 'label'=>'Alto', 'w'=>15],
                ['color'=>[244,67,54], 'label'=>'Muy Alto', 'w'=>20]
            ];
            $totalLegendWidth = 40; // "LEYENDA: "
            foreach($legendBlocks as $b) $totalLegendWidth += $b['w'] + 2;
            $startX = $marginLeft + ($usableWidth - $totalLegendWidth)/2;
            $pdf->SetX($startX);
            
            $pdf->Cell(40, 4, 'LEYENDA: ', 0, 0, 'L');
            foreach($legendBlocks as $b) {
                $pdf->SetFillColor($b['color'][0], $b['color'][1], $b['color'][2]);
                $textColor = ($b['color'][0] + $b['color'][1] + $b['color'][2] > 400) ? [0,0,0] : [255,255,255];
                $pdf->SetTextColor($textColor[0], $textColor[1], $textColor[2]);
                $pdf->Cell($b['w'], 4, $b['label'], 1, 0, 'C', true);
            }
            $pdf->SetTextColor(0,0,0);
            $pdf->Ln(5);

            // Encabezados de tabla
            $monthAbbr = ['Ene','Feb','Mar','Abr','May','Jun','Jul','Ago','Sep','Oct','Nov','Dic'];
            $header = array_merge(['Periodo'], $monthAbbr, ['TOTAL']);
            $colWidths = [18]; // Periodo
            for($i=0;$i<12;$i++) $colWidths[] = 14; // Meses
            $colWidths[] = 18; // TOTAL
            
            $pdf->SetFont('helvetica', 'B', 6);
            $pdf->SetFillColor(102, 126, 234);
            $pdf->SetTextColor(255, 255, 255);
            foreach($header as $i => $h) {
                $pdf->Cell($colWidths[$i], 5, $h, 1, 0, 'C', true);
            }
            $pdf->Ln();

            // Datos
            $pdf->SetFont('helvetica', '', 6);
            foreach($rows as $r) {
                // Columna Periodo
                $pdf->SetFillColor(248, 249, 250);
                $pdf->SetTextColor(0,0,0);
                $pdf->Cell(18, 5, $r['Fecha'], 1, 0, 'C', true);
                
                // Meses con heatmap
                foreach($monthCols as $m) {
                    $val = (float)($r[$m] ?? 0);
                    $hex = getHeatColor($val, $minVal, $maxVal);
                    $rgb = sscanf($hex, "#%02x%02x%02x");
                    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);
                    $isDark = ($rgb[0]*0.299 + $rgb[1]*0.587 + $rgb[2]*0.114) < 150;
                    $pdf->SetTextColor($isDark ? 255 : 0, $isDark ? 255 : 0, $isDark ? 255 : 0);
                    $pdf->Cell(14, 5, $val > 0 ? number_format($val,2) : '-', 1, 0, 'R', true);
                }
                
                // TOTAL
                $total = (float)($r['TOTAL'] ?? 0);
                $pdf->SetFillColor(102, 126, 234);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('helvetica', 'B', 6);
                $pdf->Cell(18, 5, number_format($total,2), 1, 1, 'R', true);
                $pdf->SetFont('helvetica', '', 6);
                $pdf->SetTextColor(0,0,0);
            }
            
            $pdf->Output("ventas_mensual_".date('Ymd').".pdf", 'I');
            exit;

        // ████████████████████████████████████████████████████████████
        // FORMATO: EXCEL (CSV)
        // ████████████████████████████████████████████████████████████
        case 'excel':
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="ventas_mensual_'.date('Ymd').'.csv"');
            header('Pragma: no-cache');
            header('Expires: 0');
            
            $output = fopen('php://output', 'w');
            // BOM para Excel UTF-8
            fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
            
            // Encabezados
            fputcsv($output, array_merge(['Fecha'], $monthCols, ['TOTAL']), ';');
            
            // Datos
            foreach($rows as $r) {
                $line = [$r['Fecha'] ?? 'TOTAL GENERAL'];
                foreach($monthCols as $m) {
                    $line[] = (float)($r[$m] ?? 0);
                }
                $line[] = (float)($r['TOTAL'] ?? 0);
                fputcsv($output, $line, ';');
            }
            fclose($output);
            exit;

        // ████████████████████████████████████████████████████████████
        // FORMATO: JSON (DEFAULT - para frontend)
        // ████████████████████████████████████████████████████████████
        default:
            header('Content-Type: application/json; charset=utf-8');
            // Validar que hay datos
            if (empty($rows)) {
                echo json_encode(['error' => 'No se encontraron registros para el rango seleccionado'], JSON_UNESCAPED_UNICODE);
            } else {
                echo json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
            }
            exit;
    }

} catch (PDOException $e) {
    // Error de conexión/consulta a BD
    http_response_code(500);
    $errorMsg = "Error de base de datos: " . $e->getMessage();
    if ($format === 'json') {
        echo json_encode(['error' => $errorMsg], JSON_UNESCAPED_UNICODE);
    } else {
        echo "Error: " . htmlspecialchars($errorMsg);
    }
    error_log("DB Error [$server]: " . $e->getMessage());
    
} catch (Exception $e) {
    // Error de lógica/validación
    http_response_code($e->getCode() ?: 400);
    $errorMsg = $e->getMessage();
    if ($format === 'json') {
        echo json_encode(['error' => $errorMsg], JSON_UNESCAPED_UNICODE);
    } else {
        echo "Error: " . htmlspecialchars($errorMsg);
    }
    error_log("App Error: " . $errorMsg);
}
?>