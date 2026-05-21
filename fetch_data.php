<?php
// === DETERMINAR FORMATO DE SALIDA ===
$format = strtolower($_GET['format'] ?? 'json');

// === VALIDAR FORMATO ===
if (!in_array($format, ['json', 'pdf', 'html', 'excel'])) {
    http_response_code(400);
    exit('Formato no soportado. Use: json, pdf, html o excel');
}


$sede = $_GET['sede'] ?? 'Sede desconocida';

$server = $_GET['Poolsip'];
$database = "master";
$username = "sa";
$password = "380-420";

try {
    $conn = new PDO("sqlsrv:server=$server;database=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Configuraciones SQL Server
    $conn->exec("sp_configure 'show advanced options', 1");
    $conn->exec("RECONFIGURE");
    $conn->exec("sp_configure 'Ad Hoc Distributed Queries', 1");
    $conn->exec("RECONFIGURE");

    // Fechas dinámicas
    $start = $_GET['start'] ?? '2025-11-01';
    $end = $_GET['end'] ?? '2025-11-25';

    $d1 = DateTime::createFromFormat('Y-m-d', $start);
    $d2 = DateTime::createFromFormat('Y-m-d', $end);
    if (!$d1 || !$d2 || $d1->format('Y-m-d') !== $start || $d2->format('Y-m-d') !== $end) {
        throw new Exception("Formato de fecha inválido. Use YYYY-MM-DD.");
    }

    // Consulta SQL
    $sql = "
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
    FROM OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[ventas] a  
    INNER JOIN 
        OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[DetalleVentas] b 
        ON a.idfactura = b.IDFactura 
    LEFT JOIN 
        OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[Productos] p 
        ON b.IDExamen = p.IDProd
    WHERE CAST(a.Fecha AS DATE) BETWEEN ? AND ?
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

    $stmt = $conn->prepare($sql);
    $stmt->execute([$start, $end]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // === CALCULAR MIN Y MAX PARA MAPA DE CALOR ===
    $allValues = [];
    foreach ($rows as $r) {
        for ($h = 0; $h <= 23; $h++) {
            $col = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
            if ($r[$col] > 0) {
                $allValues[] = $r[$col];
            }
        }
    }
    $minVal = !empty($allValues) ? min($allValues) : 0;
    $maxVal = !empty($allValues) ? max($allValues) : 100;

    // === FUNCIÓN PARA OBTENER COLOR DEL MAPA DE CALOR ===
    function getHeatColor($value, $min, $max) {
        if ($value == 0)
            return '#f8f9fa'; // Gris claro para ceros




            
// Normalizar entre 0 y 1
        $normalized = ($value - $min) / ($max - $min);

        // Verde -> Amarillo -> Naranja -> Rojo
        if ($normalized < 0.25) {
            // Verde a Amarillo-Verde
            $r = intval(76 + (139 - 76) * ($normalized / 0.25));
            $g = intval(175 + (195 - 175) * ($normalized / 0.25));
            $b = intval(80 + (64 - 80) * ($normalized / 0.25));
        } elseif ($normalized < 0.5) {
            // Amarillo-Verde a Amarillo
            $r = intval(139 + (255 - 139) * (($normalized - 0.25) / 0.25));
            $g = intval(195 + (215 - 195) * (($normalized - 0.25) / 0.25));
            $b = intval(64 + (0 - 64) * (($normalized - 0.25) / 0.25));
        } elseif ($normalized < 0.75) {
            // Amarillo a Naranja
            $r = intval(255);
            $g = intval(215 + (140 - 215) * (($normalized - 0.5) / 0.25));
            $b = intval(0);
        } else {
            // Naranja a Rojo
            $r = intval(255);
            $g = intval(140 + (69 - 140) * (($normalized - 0.75) / 0.25));
            $b = intval(0 + (0 - 0) * (($normalized - 0.75) / 0.25));
        }

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    // === MANEJO POR FORMATO ===
    switch ($format) {

        // === HTML CON MAPA DE CALOR ===
        case 'html':
            header('Content-Type: text/html; charset=utf-8');
            ?>
            <!DOCTYPE html>
            <html lang="es">
                <head>
                    <meta charset="utf-8">
                    <meta name="viewport" content="width=device-width, initial-scale=1.0">
                    <title>Ventas por Hora - Mapa de Calor</title>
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
                            max-width: 100%;
                            margin: 0 auto;
                            background: white;
                            border-radius: 15px;
                            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                            overflow: hidden;
                        }

                        .header {
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                            padding: 30px;
                            text-align: center;
                        }

                        .header h1 {
                            font-size: 28px;
                            margin-bottom: 10px;
                            font-weight: 600;
                        }

                        .header p {
                            font-size: 16px;
                            opacity: 0.9;
                        }

                        .legend {
                            display: flex;
                            justify-content: center;
                            align-items: center;
                            padding: 20px;
                            background: #f8f9fa;
                            border-bottom: 1px solid #e9ecef;
                            gap: 15px;
                        }

                        .legend-label {
                            font-weight: 600;
                            color: #495057;
                        }

                        .legend-gradient {
                            display: flex;
                            align-items: center;
                            gap: 5px;
                        }

                        .legend-color {
                            width: 40px;
                            height: 25px;
                            border-radius: 5px;
                            border: 1px solid rgba(0,0,0,0.1);
                        }

                        .legend-text {
                            font-size: 12px;
                            color: #6c757d;
                        }

                        .table-wrapper {
                            overflow-x: auto;
                            padding: 20px;
                        }

                        table {
                            border-collapse: separate;
                            border-spacing: 0;
                            width: 100%;
                            font-size: 11px;
                        }

                        th, td {
                            padding: 10px 8px;
                            text-align: center;
                            border: 1px solid #dee2e6;
                        }

                        th {
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                            font-weight: 600;
                            position: sticky;
                            top: 0;
                            z-index: 10;
                            text-transform: uppercase;
                            font-size: 10px;
                            letter-spacing: 0.5px;
                        }

                        th:first-child {
                            border-top-left-radius: 10px;
                        }

                        th:last-child {
                            border-top-right-radius: 10px;
                        }

                        td {
                            transition: all 0.3s ease;
                            font-weight: 500;
                        }

                        td:first-child {
                            background: #f8f9fa;
                            font-weight: 600;
                            color: #495057;
                            position: sticky;
                            left: 0;
                            z-index: 5;
                        }

                        td:last-child {
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                            font-weight: 700;
                            font-size: 12px;
                        }

                        .heatmap-cell {
                            color: #212529;
                            font-weight: 600;
                            position: relative;
                        }

                        .heatmap-cell:hover {
                            transform: scale(1.1);
                            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
                            z-index: 20;
                            cursor: pointer;
                        }

                        .heatmap-cell:hover::after {
                            content: attr(data-value);
                            position: absolute;
                            top: -35px;
                            left: 50%;
                            transform: translateX(-50%);
                            background: rgba(0,0,0,0.9);
                            color: white;
                            padding: 5px 10px;
                            border-radius: 5px;
                            font-size: 11px;
                            white-space: nowrap;
                            z-index: 30;
                        }

                        @media (max-width: 768px) {
                            body {
                                padding: 10px;
                            }

                            .header h1 {
                                font-size: 20px;
                            }

                            .header p {
                                font-size: 14px;
                            }

                            table {
                                font-size: 9px;
                            }

                            th, td {
                                padding: 6px 4px;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h1>📊 REPORTE DE VENTAS POR HORA</h1>
                            <p>Periodo: <?= htmlspecialchars($start) ?> a <?= htmlspecialchars($end) ?></p>
                        </div>

                        <div class="legend">
                            <span class="legend-label">Mapa de Calor:</span>
                            <div class="legend-gradient">
                                <div class="legend-color" style="background: #4CAF50;"></div>
                                <span class="legend-text">Bajo</span>
                            </div>
                            <div class="legend-gradient">
                                <div class="legend-color" style="background: #FFEB3B;"></div>
                                <span class="legend-text">Medio</span>
                            </div>
                            <div class="legend-gradient">
                                <div class="legend-color" style="background: #FF9800;"></div>
                                <span class="legend-text">Alto</span>
                            </div>
                            <div class="legend-gradient">
                                <div class="legend-color" style="background: #F44336;"></div>
                                <span class="legend-text">Muy Alto</span>
                            </div>
                        </div>

                        <div class="table-wrapper">
                            <table>
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <?php for ($h = 0; $h <= 23; $h++): ?>
                                            <th><?= str_pad($h, 2, '0', STR_PAD_LEFT) ?>:00</th>
            <?php endfor; ?>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
            <?php foreach ($rows as $r): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($r['Fecha']) ?></td>
                                            <?php
                                            for ($h = 0; $h <= 23; $h++):
                                                $col = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                                                $val = $r[$col];
                                                $color = getHeatColor($val, $minVal, $maxVal);
                                                ?>
                                                <td class="heatmap-cell" 
                                                    style="background-color: <?= $color ?>;" 
                                                    data-value="S/ <?= number_format($val, 2) ?>">
                                                <?= number_format($val, 2) ?>
                                                </td>
                <?php endfor; ?>
                                            <td><?= number_format($r['TOTAL'], 2) ?></td>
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

        // === PDF con TCPDF Y MAPA DE CALOR ===
        case 'pdf':
            require_once('TCPDF/tcpdf.php');
            date_default_timezone_set('America/Lima');

            function sanitizePDF($s) {
                return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
            }

            // Función para convertir hex a RGB
            function hexToRgb($hex) {
                $hex = str_replace('#', '', $hex);
                return [
                    hexdec(substr($hex, 0, 2)),
                    hexdec(substr($hex, 2, 2)),
                    hexdec(substr($hex, 4, 2))
                ];
            }

            $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
            $pdf->SetCreator('Reporte de Ventas por Hora');
            $pdf->SetAuthor('Sistema Interno');
            $pdf->SetTitle('Ventas por Hora - ' . $start . ' a ' . $end);
            $pdf->SetMargins(10, 15, 10);
            $pdf->SetAutoPageBreak(true, 15);
            $pdf->AddPage();

            // Título
            $pdf->SetFont('helvetica', 'B', 14);
            $pdf->SetTextColor(102, 126, 234);
            $pdf->Cell(0, 10, 'REPORTE DE VENTAS POR HORA - MAPA DE CALOR', 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 10);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(0, 8, 'Sede: ' . sanitizePDF($sede), 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 10);
            $pdf->Cell(0, 6, "Periodo: " . $start . " a " . $end, 0, 1, 'C');
            $pdf->Ln(3);

            // Leyenda de colores
            $pdf->SetFont('helvetica', 'B', 8);
            $pdf->Cell(35, 5, 'LEYENDA:', 0, 0, 'L');
            $pdf->SetFont('helvetica', '', 7);

            // Verde
            $pdf->SetFillColor(76, 175, 80);
            $pdf->Cell(15, 5, 'Bajo', 1, 0, 'C', true);

            // Amarillo
            $pdf->SetFillColor(255, 235, 59);
            $pdf->Cell(15, 5, 'Medio', 1, 0, 'C', true);

            // Naranja
            $pdf->SetFillColor(255, 152, 0);
            $pdf->Cell(15, 5, 'Alto', 1, 0, 'C', true);

            // Rojo
            $pdf->SetFillColor(244, 67, 54);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(18, 5, 'Muy Alto', 1, 0, 'C', true);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Ln(8);

            // Encabezados de tabla
            $pdf->SetFont('helvetica', 'B', 6);
            $pdf->SetFillColor(102, 126, 234);
            $pdf->SetTextColor(255, 255, 255);
            
            

            $header = ['Fecha', '00:00', '01:00', '02:00', '03:00', '04:00', '05:00', '06:00', '07:00', '08:00', '09:00',
                '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00',
                '20:00', '21:00', '22:00', '23:00', 'TOTAL'];
            $w = array(20, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 10, 12);

            for ($i = 0; $i < count($header); $i++) {
                $pdf->Cell($w[$i], 5, $header[$i], 1, 0, 'C', true);
            }
            $pdf->Ln();

            // Datos con mapa de calor
            $pdf->SetFont('helvetica', '', 6);
            $pdf->SetTextColor(0, 0, 0);

            foreach ($rows as $row) {
                // Fecha (sin color de fondo)
                $pdf->SetFillColor(248, 249, 250);
                $pdf->Cell(20, 5, sanitizePDF($row['Fecha']), 1, 0, 'C', true);

                // Celdas con mapa de calor
                for ($h = 0; $h <= 23; $h++) {
                    $col = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                    $val = $row[$col];

                    // Obtener color del mapa de calor
                    $hexColor = getHeatColor($val, $minVal, $maxVal);
                    $rgb = hexToRgb($hexColor);

                    // Aplicar color de fondo
                    $pdf->SetFillColor($rgb[0], $rgb[1], $rgb[2]);

                    // Ajustar color de texto para mejor contraste
                    if ($val > ($maxVal * 0.6)) {
                        $pdf->SetTextColor(255, 255, 255); // Texto blanco en colores oscuros
                    } else {
                        $pdf->SetTextColor(0, 0, 0); // Texto negro en colores claros
                    }

                    $pdf->Cell(10, 5, number_format($val, 2), 1, 0, 'R', true);
                }

                // Total (con color morado)
                $pdf->SetFillColor(102, 126, 234);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetFont('helvetica', 'B', 6);
                $pdf->Cell(12, 5, number_format($row['TOTAL'], 2), 1, 1, 'R', true);
                $pdf->SetFont('helvetica', '', 6);
                $pdf->SetTextColor(0, 0, 0);
            }

            $filename = 'ventas_hora_heatmap_' . date('Ymd') . '.pdf';
            $pdf->Output($filename, 'I');
            exit;

        // === EXCEL (CSV) ===
        case 'excel':
            header('Content-Type: text/csv');
            header('Content-Disposition: attachment; filename="ventas_por_hora_' . date('Ymd') . '.csv"');

            $output = fopen('php://output', 'w');
            fputcsv($output, ['Fecha', '00:00', '01:00', '02:00', '03:00', '04:00', '05:00', '06:00', '07:00', '08:00', '09:00',
                '10:00', '11:00', '12:00', '13:00', '14:00', '15:00', '16:00', '17:00', '18:00', '19:00',
                '20:00', '21:00', '22:00', '23:00', 'TOTAL']);

            foreach ($rows as $r) {
                $line = [$r['Fecha']];
                for ($h = 0; $h <= 23; $h++) {
                    $col = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                    $line[] = $r[$col];
                }
                $line[] = $r['TOTAL'];
                fputcsv($output, $line);
            }
            fclose($output);
            exit;

        // === JSON ===
        default:
            header('Content-Type: application/json');
            echo json_encode($rows);
            exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    if ($format === 'json') {
        echo json_encode(['error' => $e->getMessage()]);
    } else {
        echo "Error: " . htmlspecialchars($e->getMessage());
    }
}
?>