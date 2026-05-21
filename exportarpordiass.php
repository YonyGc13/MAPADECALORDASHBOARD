<?php
date_default_timezone_set('America/Lima');

$format = strtolower($_GET['format'] ?? 'json');
if (!in_array($format, ['json', 'html', 'excel', 'pdf'])) {
    http_response_code(400);
    exit('Formato no soportado. Use: json, html, excel o pdf');
}

$sede = $_GET['sede'] ?? 'Sede desconocida';
$server = $_GET['Poolsip'] ?? '';
if (!$server) {
    http_response_code(400);
    exit('Parámetro "Poolsip" es obligatorio.');
}

$database = "master";
$username = "sa";
$password = "380-420";

$startInput = $_GET['start'] ?? null;
$endInput = $_GET['end'] ?? null;
if (!$startInput || !$endInput) {
    http_response_code(400);
    exit('Fechas de inicio y fin son obligatorias.');
}

$d1 = DateTime::createFromFormat('Y-m-d', $startInput);
$d2 = DateTime::createFromFormat('Y-m-d', $endInput);
if (!$d1 || $d1->format('Y-m-d') !== $startInput || !$d2 || $d2->format('Y-m-d') !== $endInput) {
    http_response_code(400);
    exit("Formato de fecha inválido. Use YYYY-MM-DD.");
}
if ($d1 > $d2) {
    http_response_code(400);
    exit("La fecha de inicio no puede ser mayor que la fecha de fin.");
}
$start = $startInput;
$end = $endInput;

try {
    $conn = new PDO("sqlsrv:server=$server;database=$database", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $sql = "
     WITH FacturasNetas AS (
    SELECT 
        CAST(a.Fecha AS DATE) AS Fecha,
        a.idfactura,
        SUM(b.PUnit * b.Cantidad) - ISNULL(a.Descuento, 0) AS NetoPorFactura
    FROM OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[ventas] a  
    INNER JOIN OPENDATASOURCE('SQLNCLI','Server=$server;Database=RM;User ID=sa;Password=380-420;').[RM].[dbo].[DetalleVentas] b 
        ON a.idfactura = b.IDFactura 
    WHERE CAST(a.Fecha AS DATE) BETWEEN ? AND ?
      AND a.cancelado = 0
    GROUP BY CAST(a.Fecha AS DATE), a.idfactura, a.Descuento
)
SELECT 
    Fecha,
    ROUND(SUM(NetoPorFactura), 2) AS TotalVenta
FROM FacturasNetas
GROUP BY Fecha
ORDER BY Fecha ASC;
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$start, $end]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // === ✅ Generar array COMPLETO de todas las fechas en el rango ===
    $allDatesInRange = [];
    $currentDate = new DateTime($start);
    $endDate = new DateTime($end);
    while ($currentDate <= $endDate) {
        $allDatesInRange[] = $currentDate->format('Y-m-d');
        $currentDate->modify('+1 day');
    }

    // Rellenar con valores reales o 0.00
    $dailyData = array_fill_keys($allDatesInRange, 0.0);
    foreach ($rows as $r) {
        if (isset($dailyData[$r['Fecha']])) {
            $dailyData[$r['Fecha']] = (float) $r['TotalVenta'];
        }
    }

    // === Agrupar por semana para JSON/HTML ===
    $weeklyData = [];
    foreach ($dailyData as $dateStr => $value) {
        $date = new DateTime($dateStr);
        $yearWeek = $date->format('o-\WW');
        if (!isset($weeklyData[$yearWeek])) {
            $weekStart = (clone $date)->modify('monday this week');
            $weekEnd = (clone $date)->modify('sunday this week');
            $weeklyData[$yearWeek] = [
                'year' => $date->format('Y'),
                'weekNumber' => (int) $date->format('W'),
                'weekStart' => $weekStart->format('Y-m-d'),
                'weekEnd' => $weekEnd->format('Y-m-d'),
                'days' => [],
                'total' => 0.0
            ];
        }
        $weeklyData[$yearWeek]['days'][$dateStr] = $value;
        $weeklyData[$yearWeek]['total'] += $value;
    }

    // === Funciones auxiliares ===
    function hexToRgb($hex) {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6)
            return null;
        return ['r' => hexdec(substr($hex, 0, 2)), 'g' => hexdec(substr($hex, 2, 2)), 'b' => hexdec(substr($hex, 4, 2))];
    }

    function getTextColor($hexColor) {
        if (!$hexColor || $hexColor === '#f7fafc')
            return '#000';
        $rgb = hexToRgb($hexColor);
        if (!$rgb)
            return '#000';
        $luminance = (0.299 * $rgb['r'] + 0.587 * $rgb['g'] + 0.114 * $rgb['b']) / 255;
        return $luminance > 0.5 ? '#000' : '#fff';
    }

    function getColor($value, $min, $max) {
        if ($value === 0)
            return '#f7fafc';
        if ($min === $max)
            return '#FFEB3B';
        $range = $max - $min;
        $ratio = ($value - $min) / $range;
        $colors = ['#4CAF50', '#FFEB3B', '#FF9800', '#F44336'];
        $segment = min(3, intval(floor($ratio * 4)));
        $segmentStart = $segment / 4.0;
        $segmentEnd = ($segment + 1) / 4.0;
        $localRatio = ($ratio - $segmentStart) / ($segmentEnd - $segmentStart ?: 1);
        if ($segment >= 3)
            return $colors[3];
        $startRgb = hexToRgb($colors[$segment]);
        $endRgb = hexToRgb($colors[$segment + 1]);
        if (!$startRgb || !$endRgb)
            return '#f7fafc';
        $r = round($startRgb['r'] + ($endRgb['r'] - $startRgb['r']) * $localRatio);
        $g = round($startRgb['g'] + ($endRgb['g'] - $startRgb['g']) * $localRatio);
        $b = round($startRgb['b'] + ($endRgb['b'] - $startRgb['b']) * $localRatio);
        return sprintf('#%02X%02X%02X', $r, $g, $b);
    }

    function formatCurrency($value) {
        return number_format($value, 2, ',', '.');
    }

    // === Salida JSON ===
    if ($format === 'json') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array_values($weeklyData), JSON_NUMERIC_CHECK | JSON_UNESCAPED_UNICODE);
        exit;
    }

    // === ✅ Agrupar por mes USANDO $dailyData (clave de la corrección) ===
    $monthsData = [];
    foreach ($dailyData as $dateStr => $value) {
        $date = new DateTime($dateStr);
        $monthKey = $date->format('Y-m');
        if (!isset($monthsData[$monthKey])) {
            $monthsData[$monthKey] = [
                'year' => (int) $date->format('Y'),
                'month' => (int) $date->format('n'),
                'days' => [],
                'total' => 0.0
            ];
        }
        $monthsData[$monthKey]['days'][$dateStr] = $value;
        $monthsData[$monthKey]['total'] += $value;
    }

    // Filtrar meses en rango
    $startParts = explode('-', $start);
    $endParts = explode('-', $end);
    $startYear = (int) $startParts[0];
    $startMonth = (int) $startParts[1];
    $endYear = (int) $endParts[0];
    $endMonth = (int) $endParts[1];

    $filteredMonths = [];
    foreach ($monthsData as $monthKey => $monthData) {
        $y = (int) $monthData['year'];
        $m = (int) $monthData['month'];
        if (
                ($y > $startYear || ($y === $startYear && $m >= $startMonth)) &&
                ($y < $endYear || ($y === $endYear && $m <= $endMonth))
        ) {
            $filteredMonths[$monthKey] = $monthData;
        }
    }
    ksort($filteredMonths);

    // === HTML HORIZONTAL ELEGANTE ===
    ob_start();
    ?>
    <!DOCTYPE html>
    <html lang="es">
        <head>
            <meta charset="utf-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Mapa de Calor - Ventas <?= htmlspecialchars($sede) ?></title>
            <style>
                @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap');

                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }

                body {
                    font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    min-height: 100vh;
                    padding: 30px 20px;
                    color: #1a202c;
                }

                .main-container {
                    max-width: 1600px;
                    margin: 0 auto;
                    background: rgba(255, 255, 255, 0.98);
                    border-radius: 24px;
                    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
                    padding: 40px;
                    backdrop-filter: blur(10px);
                }

                .page-header {
                    text-align: center;
                    margin-bottom: 40px;
                    padding-bottom: 30px;
                    border-bottom: 3px solid #e2e8f0;
                }

                .page-title {
                    font-size: 2.5em;
                    font-weight: 800;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    -webkit-background-clip: text;
                    -webkit-text-fill-color: transparent;
                    background-clip: text;
                    margin-bottom: 12px;
                    letter-spacing: -1px;
                }

                .page-subtitle {
                    font-size: 1.1em;
                    color: #64748b;
                    font-weight: 600;
                }

                .month-section {
                    margin-bottom: 50px;
                    page-break-inside: avoid;
                }

                .month-header {
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    padding: 20px 30px;
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    border-radius: 16px;
                    margin-bottom: 25px;
                    box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
                }

                .month-title {
                    font-size: 1.8em;
                    font-weight: 800;
                    color: white;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                }

                .month-total {
                    font-size: 1.3em;
                    font-weight: 700;
                    color: white;
                    background: rgba(255, 255, 255, 0.2);
                    padding: 12px 24px;
                    border-radius: 12px;
                    backdrop-filter: blur(10px);
                }

                /* CALENDARIO HORIZONTAL */
                .horizontal-calendar {
                    overflow-x: auto;
                    padding: 20px 0;
                }

                .calendar-wrapper {
                    display: inline-flex;
                    flex-direction: column;
                    min-width: 100%;
                }

                .calendar-header-row {
                    display: flex;
                    gap: 3px;
                    margin-bottom: 8px;
                }

                .day-header {
                    min-width: 90px;
                    height: 45px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                    border-radius: 12px;
                    font-weight: 800;
                    font-size: 0.85em;
                    color: #475569;
                    text-transform: uppercase;
                    letter-spacing: 1px;
                    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
                }

                .weeks-container {
                    display: flex;
                    flex-direction: column;
                    gap: 6px;
                }

                .week-row {
                    display: flex;
                    gap: 3px;
                }

                .day-cell {
                    min-width: 90px;
                    height: 110px;
                    border-radius: 14px;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    padding: 12px 8px;
                    transition: all 0.3s ease;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
                    border: 2px solid transparent;
                }

                .day-cell:hover {
                    transform: translateY(-4px);
                    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
                    border-color: rgba(102, 126, 234, 0.4);
                }

                .day-cell.empty {
                    background: transparent;
                    box-shadow: none;
                    border: 2px dashed #e2e8f0;
                }

                .day-cell.empty:hover {
                    transform: none;
                    box-shadow: none;
                }

                .day-number {
                    font-size: 1.5em;
                    font-weight: 800;
                    margin-bottom: 8px;
                    line-height: 1;
                }

                .day-value {
                    font-size: 0.95em;
                    font-weight: 700;
                    text-align: center;
                    line-height: 1.2;
                }

                .day-pct {
                    font-size: 0.8em;
                    font-weight: 600;
                    margin-top: 6px;
                    opacity: 0.9;
                    padding: 3px 8px;
                    background: rgba(0, 0, 0, 0.1);
                    border-radius: 6px;
                }

                /* LEYENDA */
                .legend {
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    gap: 20px;
                    margin-top: 40px;
                    padding: 25px;
                    background: #f8fafc;
                    border-radius: 16px;
                    box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.05);
                }

                .legend-title {
                    font-weight: 800;
                    font-size: 1em;
                    color: #1e293b;
                    margin-right: 10px;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }

                .legend-item {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    padding: 8px 16px;
                    background: white;
                    border-radius: 10px;
                    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
                }

                .legend-color {
                    width: 28px;
                    height: 28px;
                    border-radius: 6px;
                    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
                }

                .legend-label {
                    font-weight: 600;
                    font-size: 0.9em;
                    color: #475569;
                }

                /* SCROLL SUAVE */
                .horizontal-calendar::-webkit-scrollbar {
                    height: 10px;
                }

                .horizontal-calendar::-webkit-scrollbar-track {
                    background: #f1f5f9;
                    border-radius: 10px;
                }

                .horizontal-calendar::-webkit-scrollbar-thumb {
                    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                    border-radius: 10px;
                }

                @media print {
                    body {
                        background: white;
                        padding: 0;
                    }
                    .main-container {
                        box-shadow: none;
                        border-radius: 0;
                    }
                    .day-cell:hover {
                        transform: none;
                    }
                }

                @media (max-width: 768px) {
                    .month-header {
                        flex-direction: column;
                        gap: 15px;
                        text-align: center;
                    }
                    .day-cell {
                        min-width: 75px;
                        height: 95px;
                    }
                }
            </style>
            <?php if ($format === 'pdf'): ?>
                <script>
                    window.onload = function () {
                        setTimeout(() => window.print(), 1000);
                    };
                </script>
            <?php endif; ?>
        </head>
        <body>
            <div class="main-container">
                <div class="page-header">
                    <h1 class="page-title">MAPA DE CALOR DE VENTAS</h1>
                    <div class="page-subtitle"><?= htmlspecialchars($sede) ?> • <?= $start ?> a <?= $end ?></div>
                </div>

                <?php
                foreach ($filteredMonths as $monthKey => $monthData):
                    $firstDay = new DateTime("{$monthKey}-01");
                    $lastDay = new DateTime("{$monthKey}-" . $firstDay->format('t'));
                    $monthName = $firstDay->format('F Y');
                    $dayValues = array_filter(array_values($monthData['days']), fn($v) => $v > 0);
                    $minVal = count($dayValues) ? min($dayValues) : 0;
                    $maxVal = count($dayValues) ? max($dayValues) : 1;

                    // Organizar días por semanas
                    $weeks = [];
                    $currentWeek = -1;

                    // Agregar días vacíos al inicio
                    $firstDayOfWeek = $firstDay->format('w');
                    $firstDayOfWeek = $firstDayOfWeek == 0 ? 6 : $firstDayOfWeek - 1;

                    $currentWeek = 0;
                    $weeks[0] = array_fill(0, $firstDayOfWeek, null);

                    // Agregar todos los días del mes
                    for ($day = 1; $day <= $lastDay->format('j'); $day++) {
                        $currentDate = new DateTime("{$monthKey}-{$day}");
                        $dateStr = $currentDate->format('Y-m-d');
                        $dayOfWeek = $currentDate->format('w');
                        $dayOfWeek = $dayOfWeek == 0 ? 6 : $dayOfWeek - 1;

                        if ($dayOfWeek == 0 && $day > 1) {
                            $currentWeek++;
                            $weeks[$currentWeek] = [];
                        }

                        $weeks[$currentWeek][] = [
                            'day' => $day,
                            'date' => $dateStr,
                            'value' => $monthData['days'][$dateStr] ?? 0
                        ];
                    }

                    // Rellenar última semana si es necesario
                    $lastWeekCount = count($weeks[$currentWeek]);
                    if ($lastWeekCount < 7) {
                        $weeks[$currentWeek] = array_merge(
                                $weeks[$currentWeek],
                                array_fill(0, 7 - $lastWeekCount, null)
                        );
                    }
                    ?>
                    <div class="month-section">
                        <div class="month-header">
                            <div class="month-title"><?= strtoupper($monthName) ?></div>
                            <div class="month-total">Total: S/ <?= formatCurrency($monthData['total']) ?></div>
                        </div>

                        <div class="horizontal-calendar">
                            <div class="calendar-wrapper">
                                <div class="calendar-header-row">
                                    <?php
                                    $dayHeaders = ['LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB', 'DOM'];
                                    foreach ($dayHeaders as $dh):
                                        ?>
                                        <div class="day-header"><?= $dh ?></div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="weeks-container">
                                    <?php foreach ($weeks as $week): ?>
                                        <div class="week-row">
                                            <?php foreach ($week as $dayData): ?>
                                                <?php if ($dayData === null): ?>
                                                    <div class="day-cell empty"></div>
                                                    <?php
                                                else:
                                                    $value = $dayData['value'];
                                                    $pct = $monthData['total'] > 0 ? ($value / $monthData['total']) * 100 : 0;
                                                    $color = $value > 0 ? getColor($value, $minVal, $maxVal) : '#f7fafc';
                                                    $textColor = getTextColor($color);
                                                    ?>
                                                    <div class="day-cell" style="background-color: <?= $color ?>; color: <?= $textColor ?>;">
                                                        <div class="day-number"><?= $dayData['day'] ?></div>
                                                        <div class="day-value">
                                                            <?= $value > 0 ? 'S/ ' . formatCurrency($value) : '-' ?>
                                                        </div>
                                                        <?php if ($value > 0): ?>
                                                            <div class="day-pct"><?= number_format($pct, 1) ?>%</div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="legend">
                    <span class="legend-title">LEYENDA:</span>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #4CAF50;"></div>
                        <span class="legend-label">Bajo</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #FFEB3B;"></div>
                        <span class="legend-label">Medio</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #FF9800;"></div>
                        <span class="legend-label">Alto</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #F44336;"></div>
                        <span class="legend-label">Muy Alto</span>
                    </div>
                    <div class="legend-item">
                        <div class="legend-color" style="background-color: #f7fafc; border: 2px dashed #cbd5e0;"></div>
                        <span class="legend-label">Sin datos</span>
                    </div>
                </div>
            </div>
        </body>
    </html>
    <?php
    $htmlOutput = ob_get_clean();

    switch ($format) {
        case 'pdf':
            require_once('TCPDF/tcpdf.php');
            $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);// L HORIZONTAL
            $pdf->SetCreator('Sistema de Ventas');
            $pdf->SetAuthor('Interno');
            $pdf->SetTitle("Mapa de Calor - Ventas {$sede}");
            $pdf->SetMargins(10, 15, 10);
            $pdf->SetAutoPageBreak(true, 15);
            $pdf->SetFont('helvetica', '', 9);
            $pdf->AddPage();

            $pdf->SetFont('helvetica', 'B', 16);
            $pdf->SetTextColor(102, 126, 234);
            $pdf->Cell(0, 12, 'MAPA DE CALOR MENSUAL DE VENTAS', 0, 1, 'C');
            $pdf->SetFont('helvetica', '', 11);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(0, 8, "Sede: {$sede}", 0, 1, 'C');
            $pdf->Cell(0, 6, "Periodo: {$start} a {$end}", 0, 1, 'C');
            $pdf->Ln(8);

            $pdf->SetFont('helvetica', 'B', 10);
            $pdf->SetX(60);
            $pdf->Cell(20, 6, 'LEYENDA:', 0, 0, 'L');
            $pdf->SetFillColor(76, 175, 80);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(15, 6, 'Bajo', 1, 0, 'C', true);
            $pdf->SetFillColor(255, 235, 59);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(18, 6, 'Medio', 1, 0, 'C', true);
            $pdf->SetFillColor(255, 152, 0);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->Cell(16, 6, 'Alto', 1, 0, 'C', true);
            $pdf->SetFillColor(244, 67, 54);
            $pdf->Cell(22, 6, 'Muy Alto', 1, 0, 'C', true);
            $pdf->SetFillColor(247, 250, 252);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->Cell(25, 6, 'Sin datos', 1, 1, 'C', true);
            $pdf->Ln(10);

            $dayNames = ['LUN', 'MAR', 'MIÉ', 'JUE', 'VIE', 'SÁB', 'DOM'];
            $cellSize = 24;
            $xStart = 15;

            foreach ($filteredMonths as $monthKey => $monthData) {
                $firstDay = new DateTime("{$monthKey}-01");
                $lastDay = new DateTime("{$monthKey}-" . $firstDay->format('t'));
                $monthName = $firstDay->format('F Y');

                if ($pdf->GetY() > 180) {
                    $pdf->AddPage();
                }

                $pdf->SetFont('helvetica', 'B', 13);
                $pdf->SetTextColor(102, 126, 234);
                $pdf->Cell(0, 10, strtoupper($monthName), 0, 1, 'C');
                $pdf->SetFont('helvetica', '', 10);
                $pdf->SetTextColor(0, 0, 0);
                $pdf->Cell(0, 6, "Total del mes: S/ " . number_format($monthData['total'], 2, ',', '.'), 0, 1, 'C');
                $pdf->Ln(4);

                $y = $pdf->GetY();
                $x = $xStart;
                $pdf->SetFont('helvetica', 'B', 9);
                foreach ($dayNames as $d) {
                    $pdf->SetFillColor(240, 245, 255);
                    $pdf->SetTextColor(50, 60, 80);
                    $pdf->SetXY($x, $y);
                    $pdf->Cell($cellSize, 8, $d, 1, 0, 'C', true);
                    $x += $cellSize;
                }
                $pdf->Ln(8);

                $dayValues = array_filter(array_values($monthData['days']), fn($v) => $v > 0);
                $minVal = count($dayValues) ? min($dayValues) : 0;
                $maxVal = count($dayValues) ? max($dayValues) : 1;

                $firstDayOfWeek = (int) $firstDay->format('w');
                $offset = $firstDayOfWeek === 0 ? 6 : $firstDayOfWeek - 1;

                $y = $pdf->GetY();
                $x = $xStart;

                for ($i = 0; $i < $offset; $i++) {
                    $pdf->SetFillColor(247, 250, 252);
                    $pdf->SetDrawColor(203, 213, 224);
                    $pdf->SetXY($x, $y);
                    $pdf->Cell($cellSize, $cellSize, '', 1, 0, 'C', true);
                    $pdf->SetLineStyle(['width' => 0.5, 'dash' => '2,2']);
                    $pdf->Rect($x, $y, $cellSize, $cellSize, 'D');
                    $x += $cellSize;
                }

                for ($day = 1; $day <= $lastDay->format('j'); $day++) {
                    $currentDate = new DateTime("{$monthKey}-{$day}");
                    $dateStr = $currentDate->format('Y-m-d');
                    $value = $monthData['days'][$dateStr] ?? 0;
                    $pct = $monthData['total'] > 0 ? ($value / $monthData['total']) * 100 : 0;

                    // Determinar color
                    if ($value == 0) {
                        $pdf->SetFillColor(247, 250, 252);
                        $pdf->SetDrawColor(203, 213, 224);
                        $textColor = [100, 116, 139];
                    } else {
                        $colorHex = getColor($value, $minVal, $maxVal);
                        $rgb = hexToRgb($colorHex);
                        $pdf->SetFillColor($rgb['r'], $rgb['g'], $rgb['b']);
                        $textColor = getTextColor($colorHex) === '#fff' ? [255, 255, 255] : [0, 0, 0];
                    }

                    // Dibujar celda
                    $pdf->SetXY($x, $y);
                    $pdf->Cell($cellSize, $cellSize, '', 1, 0, 'C', true);

                    // Si hay valor, escribir contenido
                    if ($value > 0) {
                        $pdf->SetTextColor($textColor[0], $textColor[1], $textColor[2]);
                        $pdf->SetFont('helvetica', 'B', 8);
                        $pdf->SetXY($x, $y + 2);
                        $pdf->Cell($cellSize, 6, $day, 0, 0, 'C');
                        $pdf->SetFont('helvetica', '', 7);
                        $pdf->SetXY($x, $y + 8);
                        $pdf->Cell($cellSize, 6, 'S/ ' . number_format($value, 2, ',', '.'), 0, 0, 'C');
                        $pdf->SetXY($x, $y + 14);
                        $pdf->Cell($cellSize, 6, number_format($pct, 1) . '%', 0, 0, 'C');
                    } else {
                        // Dibujar línea punteada para días sin datos
                        $pdf->SetLineStyle(['width' => 0.5, 'dash' => '2,2']);
                        $pdf->SetDrawColor(203, 213, 224);
                        $pdf->Rect($x, $y, $cellSize, $cellSize, 'D');
                    }

                    $x += $cellSize;

                    // Salto de semana
                    if ((int) $currentDate->format('w') === 0 || $day === (int) $lastDay->format('j')) {
                        $y += $cellSize;
                        $x = $xStart;
                        $pdf->SetY($y);
                    }
                }

                $pdf->Ln($cellSize * 6);
            }

            $pdf->Output("MapaCalor_Ventas_{$sede}_" . date('Ymd') . ".pdf", 'I');
            exit;

        case 'excel':
            // Usar $allDatesInRange (ya completo)
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="ventas_diarias_' . date('Ymd') . '.csv"');
            $output = fopen('php://output', 'w');
            fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM
            fputcsv($output, ['Fecha', 'Ventas (S/)', '% del Mes']);

            foreach ($allDatesInRange as $dateStr) {
                $date = new DateTime($dateStr);
                $monthKey = $date->format('Y-m');
                $value = 0;
                $pct = 0;
                if (isset($filteredMonths[$monthKey])) {
                    $value = $filteredMonths[$monthKey]['days'][$dateStr] ?? 0;
                    $totalMes = $filteredMonths[$monthKey]['total'];
                    if ($totalMes > 0 && $value > 0) {
                        $pct = ($value / $totalMes) * 100;
                    }
                }
                fputcsv($output, [
                    $dateStr,
                    $value > 0 ? number_format($value, 2, '.', '') : '0.00',
                    $value > 0 ? number_format($pct, 2, '.', '') : '0.00'
                ]);
            }
            fclose($output);
            exit;

        default:
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(array_values($weeklyData), JSON_NUMERIC_CHECK | JSON_UNESCAPED_UNICODE);
            exit;
    }
} catch (Exception $e) {
    http_response_code(500);
    if ($format === 'json') {
        echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    } else {
        echo "Error: " . htmlspecialchars($e->getMessage());
    }
}
?>