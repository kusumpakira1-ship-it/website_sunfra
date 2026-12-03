<?php
session_start();
date_default_timezone_set('Asia/Kolkata');

$current_feature = "Shead Supervisor";

if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: ../login/login.php");
    exit;
}

$username = $_SESSION['username'] ?? '';
$client_id = (int)($_SESSION['client_id'] ?? 0);

if (empty($username) || !$client_id) {
    header("Location: ../login/login.php");
    exit;
}

$mysqli = new mysqli(
    "localhost",
    "sunfra_farms",
    "sunfra_farms",
    "sunfra_farms"
);

if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

$mysqli->set_charset('utf8');

function h($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function fetchClientMeters(mysqli $mysqli, int $client_id): array
{
    $meters = [];
    $sql = "
        SELECT
            mac_address,
            MAX(mac_address_name) AS mac_address_name,
            MAX(type) AS type
        FROM sensor_macaddress_data
        WHERE client_id = ?
          AND mac_address IS NOT NULL
          AND mac_address <> ''
        GROUP BY mac_address
        ORDER BY MAX(mac_address_name) ASC, mac_address ASC
    ";

    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("i", $client_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $meters[] = $row;
    }

    $stmt->close();
    return $meters;
}

function fetchDayRows(mysqli $mysqli, string $mac_address, string $startTs, string $endTs): array
{
    $rows = [];
    $sql = "
        SELECT `timestamp`, `mac_address`, `status`, `pulsecount`
        FROM water_flow_meter_expo
        WHERE mac_address = ?
          AND `timestamp` >= ?
          AND `timestamp` < ?
        ORDER BY `timestamp` ASC
    ";

    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("sss", $mac_address, $startTs, $endTs);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }

    $stmt->close();
    return $rows;
}

function summarizeRows(array $rows): array
{
    $totalPulses = 0;
    $samples = count($rows);
    $latestStatus = null;
    $latestTimestamp = null;
    $hourlyPulses = array_fill(0, 24, 0);
    $currentHour = null;
    $hourPulseBase = null;
    $previousPulse = null;

    if ($samples > 0) {
        foreach ($rows as $row) {
            $pulse = (int)($row['pulsecount'] ?? 0);
            $timestamp = (string)($row['timestamp'] ?? '');
            $hour = (int)date('G', strtotime($timestamp));
            $status = strtolower((string)($row['status'] ?? ''));

            if ($previousPulse !== null) {
                $delta = $pulse - $previousPulse;
                if ($delta > 0) {
                    $totalPulses += $delta;
                    $hourlyPulses[$hour] += $delta;
                }
            }

            $previousPulse = $pulse;
            $currentHour = $hour;

            if ($status === 'flowing' || $status === 'idle') {
                $latestStatus = $status;
            }

            $latestTimestamp = $timestamp;
            $hourPulseBase = $pulse;
        }
    }

    if ($samples === 0) {
        $latestStatus = 'idle';
    }

    return [
        'total_pulses' => $totalPulses,
        'liters' => $totalPulses / 65,
        'hourly_pulses' => $hourlyPulses,
        'latest_status' => $latestStatus,
        'latest_timestamp' => $latestTimestamp,
        'samples' => $samples,
        'last_pulse' => $hourPulseBase,
        'last_hour' => $currentHour,
        'status_class' => $samples === 0 ? 'alert' : (($latestStatus === 'flowing' || $latestStatus === 'idle') ? $latestStatus : 'neutral'),
        'status_label' => $samples === 0 ? 'Idle' : ucfirst($latestStatus ?: 'idle'),
    ];
}

$rangeMode = $_GET['range'] ?? 'today';
$customFrom = $_GET['from'] ?? date('Y-m-d');
$customTo = $_GET['to'] ?? date('Y-m-d');

function sanitizeDateOrToday(string $value, string $fallback): string
{
    $dateObj = DateTime::createFromFormat('Y-m-d', $value);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $value) {
        return $fallback;
    }
    return $value;
}

function buildChartBuckets(string $rangeMode, string $startDate, string $endDate): array
{
    $start = new DateTime($startDate);
    $end = new DateTime($endDate);
    $daySpan = (int)$start->diff($end)->format('%a') + 1;

    if ($rangeMode === 'today' || $rangeMode === 'yesterday') {
        $buckets = [];
        for ($hour = 0; $hour < 24; $hour++) {
            $buckets[] = [
                'key' => (string)$hour,
                'label' => sprintf('%02d', $hour),
            ];
        }

        return [
            'type' => 'hour',
            'label' => 'Hourly',
            'buckets' => $buckets,
        ];
    }

    $useMonthlyBuckets = $rangeMode === 'yearly' || ($rangeMode === 'custom' && $daySpan > 31);

    if (!$useMonthlyBuckets) {
        $buckets = [];
        $period = new DatePeriod($start, new DateInterval('P1D'), (clone $end)->modify('+1 day'));

        foreach ($period as $date) {
            $label = $rangeMode === 'weekly' ? $date->format('D') : (
                $rangeMode === 'custom' ? $date->format('d M') : $date->format('j')
            );
            $buckets[] = [
                'key' => $date->format('Y-m-d'),
                'label' => $label,
            ];
        }

        return [
            'type' => 'day',
            'label' => 'Daily',
            'buckets' => $buckets,
        ];
    }

    $buckets = [];
    $monthStart = new DateTime($start->format('Y-m-01'));
    $monthEnd = new DateTime($end->format('Y-m-01'));
    $period = new DatePeriod($monthStart, new DateInterval('P1M'), (clone $monthEnd)->modify('+1 month'));

    foreach ($period as $date) {
        $buckets[] = [
            'key' => $date->format('Y-m'),
            'label' => $rangeMode === 'custom' ? $date->format('M Y') : $date->format('M'),
        ];
    }

    return [
        'type' => 'month',
        'label' => 'Monthly',
        'buckets' => $buckets,
    ];
}

function getChartBucketKey(string $timestamp, string $bucketType): string
{
    $date = new DateTime($timestamp);

    switch ($bucketType) {
        case 'hour':
            return $date->format('G');
        case 'day':
            return $date->format('Y-m-d');
        case 'month':
            return $date->format('Y-m');
        default:
            return $date->format('Y-m-d');
    }
}

function buildSeriesFromRows(array $rows, array $chartConfig): array
{
    $bucketKeys = [];
    foreach ($chartConfig['buckets'] as $bucket) {
        $bucketKeys[] = $bucket['key'];
    }

    $series = array_fill_keys($bucketKeys, 0);
    $previousPulse = null;

    foreach ($rows as $row) {
        $pulse = (int)($row['pulsecount'] ?? 0);
        $timestamp = (string)($row['timestamp'] ?? '');

        if ($previousPulse !== null) {
            $delta = $pulse - $previousPulse;
            if ($delta > 0) {
                $bucketKey = getChartBucketKey($timestamp, $chartConfig['type']);
                if (array_key_exists($bucketKey, $series)) {
                    $series[$bucketKey] += $delta;
                }
            }
        }

        $previousPulse = $pulse;
    }

    return $series;
}

$today = date('Y-m-d');
$rangeLabel = 'Today';
$startDate = $today;
$endDate = $today;
$showCustomInputs = false;

switch ($rangeMode) {
    case 'yesterday':
        $startDate = (new DateTime($today))->modify('-1 day')->format('Y-m-d');
        $endDate = $startDate;
        $rangeLabel = 'Yesterday';
        break;
    case 'weekly':
        $startDate = (new DateTime($today))->modify('-6 days')->format('Y-m-d');
        $endDate = $today;
        $rangeLabel = 'Last 7 days';
        break;
    case 'monthly':
        $startDate = (new DateTime('first day of this month'))->format('Y-m-d');
        $endDate = (new DateTime('last day of this month'))->format('Y-m-d');
        $rangeLabel = 'This month';
        break;
    case 'yearly':
        $startDate = (new DateTime(date('Y-01-01')))->format('Y-m-d');
        $endDate = (new DateTime(date('Y-12-31')))->format('Y-m-d');
        $rangeLabel = 'This year';
        break;
    case 'custom':
        $showCustomInputs = true;
        $customFrom = sanitizeDateOrToday($customFrom, $today);
        $customTo = sanitizeDateOrToday($customTo, $customFrom);
        if ($customFrom > $customTo) {
            [$customFrom, $customTo] = [$customTo, $customFrom];
        }
        $startDate = $customFrom;
        $endDate = $customTo;
        $rangeLabel = 'Custom range';
        break;
    case 'today':
    default:
        $rangeMode = 'today';
        $rangeLabel = 'Today';
        break;
}

$startTs = $startDate . ' 00:00:00';
$endTs = ($rangeMode === 'today')
    ? date('Y-m-d H:i:s')
    : (new DateTime($endDate . ' 00:00:00'))->modify('+1 day')->format('Y-m-d H:i:s');

$meters = fetchClientMeters($mysqli, $client_id);

$metersByMac = [];
foreach ($meters as $meter) {
    $metersByMac[$meter['mac_address']] = $meter;
}

$selectedDevice = $_GET['device'] ?? 'all';
if ($selectedDevice !== 'all' && !isset($metersByMac[$selectedDevice])) {
    $selectedDevice = 'all';
}

$selectedDeviceLabel = $selectedDevice === 'all'
    ? 'All devices'
    : ($metersByMac[$selectedDevice]['mac_address_name'] ?: $selectedDevice);

$chartConfig = buildChartBuckets($rangeMode, $startDate, $endDate);
$deviceSummaries = [];
$visibleDevices = [];

foreach ($meters as $meter) {
    $rows = fetchDayRows($mysqli, $meter['mac_address'], $startTs, $endTs);
    $summary = summarizeRows($rows);
    $summary['mac_address'] = $meter['mac_address'];
    $summary['mac_address_name'] = $meter['mac_address_name'] ?: $meter['mac_address'];
    $summary['type'] = $meter['type'] ?: 'Water meter';
    $summary['series'] = buildSeriesFromRows($rows, $chartConfig);
    $deviceSummaries[] = $summary;

    if ($selectedDevice === 'all' || $selectedDevice === $meter['mac_address']) {
        $visibleDevices[] = $summary;
    }
}

usort($visibleDevices, function ($a, $b) {
    return $b['total_pulses'] <=> $a['total_pulses'];
});

$overallPulses = 0;
$overallLiters = 0.0;
$overallSamples = 0;
$chartSeriesList = [];
$combinedSeries = [];
foreach ($chartConfig['buckets'] as $bucket) {
    $combinedSeries[$bucket['key']] = 0;
}

$seriesPalette = ['#4ed0ff', '#63f1b4', '#ffd46b', '#ff7f8d', '#b991ff', '#76a9ff'];
$chartMax = 0;
foreach ($visibleDevices as $index => $device) {
    $overallPulses += $device['total_pulses'];
    $overallLiters += $device['liters'];
    $overallSamples += $device['samples'];

    $series = $device['series'] ?? [];
    $seriesMax = $series ? max($series) : 0;
    if ($seriesMax > $chartMax) {
        $chartMax = $seriesMax;
    }
    foreach ($series as $bucketKey => $value) {
        $combinedSeries[$bucketKey] = ($combinedSeries[$bucketKey] ?? 0) + $value;
    }
    $chartSeriesList[] = [
        'key' => $device['mac_address'],
        'name' => $device['mac_address_name'],
        'color' => $seriesPalette[$index % count($seriesPalette)],
        'series' => $series,
        'total_liters' => $device['liters'],
        'total_pulses' => $device['total_pulses'],
        'samples' => $device['samples'],
    ];
}

$devices = $visibleDevices;

$displayStart = DateTime::createFromFormat('Y-m-d', $startDate)->format('d M Y');
$displayEnd = DateTime::createFromFormat('Y-m-d', $endDate)->format('d M Y');
$isLive = $rangeMode === 'today';
$chartValues = array_values($combinedSeries);
$chartCount = max(1, count($chartValues));
$chartSum = array_sum($chartValues);
$chartAvg = $chartCount > 0 ? $chartSum / $chartCount : 0;
$chartMin = $chartCount > 0 ? min($chartValues) : 0;
$activeBuckets = count(array_filter($chartValues, function ($value) {
    return $value > 0;
}));
$trendDelta = $chartCount > 1 ? end($chartValues) - reset($chartValues) : 0;
$trendLabel = $trendDelta > 0 ? 'Rising' : ($trendDelta < 0 ? 'Falling' : 'Flat');
$trendClass = $trendDelta > 0 ? 'flowing' : ($trendDelta < 0 ? 'alert' : 'idle');
$chartWidth = max(980, $chartCount * 72);
$chartHeight = 360;
$chartPadLeft = 56;
$chartPadRight = 22;
$chartPadTop = 24;
$chartPadBottom = 72;
$chartPlotWidth = $chartWidth - $chartPadLeft - $chartPadRight;
$chartPlotHeight = $chartHeight - $chartPadTop - $chartPadBottom;
$chartBaselineY = $chartPadTop + $chartPlotHeight;
$chartPoints = [];
$chartLinePath = '';
$chartAreaPath = '';
$chartDotMarkup = '';
foreach ($chartConfig['buckets'] as $index => $bucket) {
    $x = $chartCount > 1 ? $chartPadLeft + ($index * $chartPlotWidth / ($chartCount - 1)) : $chartPadLeft + ($chartPlotWidth / 2);
    $chartPoints[] = [
        'x' => $x,
        'label' => $bucket['label'],
        'key' => $bucket['key'],
    ];
}

$chartSeriesVisuals = [];
foreach ($chartSeriesList as $seriesIndex => $seriesData) {
    $points = [];
    $linePath = '';
    $areaPath = '';
    foreach ($chartPoints as $pointIndex => $pointBase) {
        $value = $seriesData['series'][$pointBase['key']] ?? 0;
        $normalized = $chartMax > 0 ? $value / $chartMax : 0;
        $y = $chartPadTop + ($chartPlotHeight - ($normalized * $chartPlotHeight));
        $points[] = [
            'x' => $pointBase['x'],
            'y' => $y,
            'value' => $value,
            'label' => $pointBase['label'],
            'key' => $pointBase['key'],
        ];
        $linePath .= ($pointIndex === 0 ? 'M' : ' L') . ' ' . round($pointBase['x'], 2) . ' ' . round($y, 2);
    }

    if ($points) {
        $firstPoint = $points[0];
        $lastPoint = $points[count($points) - 1];
        $areaPath = $linePath . ' L ' . round($lastPoint['x'], 2) . ' ' . round($chartBaselineY, 2) . ' L ' . round($firstPoint['x'], 2) . ' ' . round($chartBaselineY, 2) . ' Z';
    }

    $chartSeriesVisuals[] = [
        'key' => $seriesData['key'],
        'name' => $seriesData['name'],
        'color' => $seriesData['color'],
        'points' => $points,
        'linePath' => $linePath,
        'areaPath' => $areaPath,
        'total_liters' => $seriesData['total_liters'],
        'total_pulses' => $seriesData['total_pulses'],
        'samples' => $seriesData['samples'],
    ];
}

$graphSelectionName = $selectedDeviceLabel;
$graphSelectionPoint = 'Tap a point to inspect the device';
$graphSelectionMeta = 'The chart keeps the selected device visible here.';

foreach ($chartSeriesVisuals as $seriesVisual) {
    if (!$seriesVisual['points']) {
        continue;
    }
    $chartDotMarkup .= '<path d="' . h($seriesVisual['areaPath']) . '" fill="' . h($seriesVisual['color']) . '" fill-opacity="0.10" stroke="none"></path>';
    $chartDotMarkup .= '<path class="chart-line" data-device-name="' . h($seriesVisual['name']) . '" d="' . h($seriesVisual['linePath']) . '" fill="none" stroke="' . h($seriesVisual['color']) . '" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" filter="url(#chartGlow)"></path>';
    foreach ($seriesVisual['points'] as $point) {
        $chartDotMarkup .= '<circle class="chart-point-hit" tabindex="0" role="button" data-device-name="' . h($seriesVisual['name']) . '" data-bucket-label="' . h($point['label']) . '" data-pulses="' . h((string) $point['value']) . '" data-liters="' . h(number_format($point['value'] / 65, 2, '.', '')) . '" cx="' . round($point['x'], 2) . '" cy="' . round($point['y'], 2) . '" r="13" fill="transparent" stroke="transparent" stroke-width="0"><title>' . h($seriesVisual['name']) . ' � ' . h($point['label']) . ' | ' . number_format($point['value']) . ' pulses | ' . number_format($point['value'] / 65, 2) . ' L</title></circle>';
        $chartDotMarkup .= '<circle class="chart-point" cx="' . round($point['x'], 2) . '" cy="' . round($point['y'], 2) . '" r="4.8" fill="#07111d" stroke="' . h($seriesVisual['color']) . '" stroke-width="3" pointer-events="none"></circle>';
    }
}

$yTicks = [];
if ($chartMax > 0) {
    for ($i = 4; $i >= 0; $i--) {
        $ratio = $i / 4;
        $yTicks[] = [
            'value' => (int)round($chartMax * $ratio),
            'y' => $chartPadTop + ($chartPlotHeight * (1 - $ratio)),
        ];
    }
}

$peakBucketLabel = '';
$peakBucketValue = 0;
foreach ($chartConfig['buckets'] as $bucket) {
    $value = $combinedSeries[$bucket['key']] ?? 0;
    if ($value > $peakBucketValue) {
        $peakBucketValue = $value;
        $peakBucketLabel = $bucket['label'];
    }
}

$graphTitle = $selectedDevice === 'all'
    ? $chartConfig['label'] . ' device comparison'
    : $selectedDeviceLabel . ' usage graph';
$graphSubtitle = $selectedDevice === 'all'
    ? 'Each device gets its own colored line so differences are easy to spot.'
    : 'Focused line chart for the selected device.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Water Usage Dashboard</title>
    <style>
        :root {
            --bg: #07111d;
            --panel: rgba(10, 24, 40, 0.92);
            --panel-2: rgba(14, 33, 54, 0.96);
            --line: rgba(255, 255, 255, 0.12);
            --text: #eef6ff;
            --muted: #96afcb;
            --accent: #4ed0ff;
            --accent-2: #5cff9d;
            --accent-3: #ffd46b;
            --danger: #ff7f8d;
            --shadow: 0 18px 44px rgba(0, 0, 0, 0.28);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Segoe UI", Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(78, 208, 255, 0.16), transparent 24%),
                radial-gradient(circle at top right, rgba(92, 255, 157, 0.10), transparent 24%),
                linear-gradient(180deg, #08111d 0%, #0b1726 100%);
        }

        .wrap {
            max-width: 1400px;
            margin: 0 auto;
            padding: 24px;
        }

        .hero, .card {
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 22px;
            box-shadow: var(--shadow);
        }

        .hero {
            padding: 24px;
            margin-bottom: 16px;
        }

        .top-row {
            display: flex;
            justify-content: space-between;
            gap: 18px;
            align-items: flex-start;
            flex-wrap: wrap;
        }

        h1 {
            margin: 0 0 10px;
            font-size: clamp(28px, 4vw, 42px);
            line-height: 1.1;
        }

        .subtitle {
            margin: 0;
            max-width: 820px;
            line-height: 1.65;
            color: var(--muted);
        }

        .controls {
            min-width: 320px;
            padding: 14px;
            border-radius: 16px;
            border: 1px solid var(--line);
            background: rgba(255,255,255,0.05);
            backdrop-filter: blur(10px);
        }

        .controls label {
            display: block;
            margin-bottom: 8px;
            color: var(--muted);
            font-size: 13px;
        }

        .control-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .control-grid .full {
            grid-column: 1 / -1;
        }

        select, input[type="date"] {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 12px;
            background: #08111e;
            color: var(--text);
            padding: 12px 14px;
            outline: none;
        }

        .btn-row {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        button, .ghost-btn {
            border: 0;
            border-radius: 12px;
            padding: 12px 16px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        button {
            background: linear-gradient(135deg, var(--accent), #72d8ff);
            color: #07111c;
            flex: 1;
        }

        .ghost-btn {
            background: rgba(255,255,255,0.08);
            color: var(--text);
            border: 1px solid var(--line);
        }

        .meta {
            margin-top: 14px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.6;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(12, 1fr);
            gap: 16px;
        }

        .stat {
            grid-column: span 3;
            padding: 18px;
            background: rgba(255,255,255,0.05);
        }

        .label {
            color: var(--muted);
            font-size: 13px;
            margin-bottom: 8px;
        }

        .value {
            font-size: clamp(26px, 3.7vw, 38px);
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 6px;
        }

        .small {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .chip {
            display: inline-flex;
            margin-top: 10px;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(255,255,255,0.08);
            font-size: 12px;
        }

        .panel {
            grid-column: span 12;
            padding: 18px;
            background: var(--panel-2);
        }

        .section-head {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
            margin-bottom: 16px;
        }

        .section-head h2 {
            margin: 0;
            font-size: 22px;
        }

        .section-head .note {
            color: var(--muted);
            font-size: 13px;
        }

        .graph-wrap {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 16px;
            align-items: start;
        }

        .graph {
            padding: 18px;
            border-radius: 18px;
            border: 1px solid var(--line);
            background:
                radial-gradient(circle at top left, rgba(78, 208, 255, 0.12), transparent 26%),
                linear-gradient(to bottom, rgba(255,255,255,0.05), rgba(255,255,255,0.02)),
                rgba(4, 13, 24, 0.35);
            overflow-x: auto;
        }

        .side-card {
            padding: 18px;
            border-radius: 18px;
            border: 1px solid var(--line);
            background:
                radial-gradient(circle at top right, rgba(92, 255, 157, 0.10), transparent 28%),
                rgba(255,255,255,0.05);
        }

        .chart-shell {
            display: grid;
            gap: 12px;
        }

        .graph-focus {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            padding: 14px 16px;
            border-radius: 16px;
            border: 1px solid rgba(255,255,255,0.10);
            background: rgba(255,255,255,0.04);
        }

        .graph-focus strong {
            display: block;
            font-size: 16px;
            line-height: 1.3;
        }

        .graph-focus span {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.4;
        }

        .chart-scroll {
            overflow-x: auto;
            padding-bottom: 6px;
        }

        .chart-svg {
            display: block;
            width: 100%;
            min-height: 320px;
        }
        .chart-point-hit {
            cursor: pointer;
            outline: none;
        }

        .chart-point-hit:hover + .chart-point,
        .chart-point-hit:focus + .chart-point {
            stroke-width: 4;
            filter: drop-shadow(0 0 8px rgba(78, 208, 255, 0.45));
        }

        .chart-line {
            cursor: pointer;
        }


        .chart-labels {
            display: grid;
            gap: 10px;
            align-items: start;
        }

        .chart-label {
            text-align: center;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.25;
            padding: 2px 4px;
        }

        .chart-kpis {
            display: grid;
            gap: 12px;
        }

        .kpi-card {
            border-radius: 16px;
            padding: 14px;
            border: 1px solid rgba(255,255,255,0.10);
            background: rgba(255,255,255,0.05);
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.03);
        }

        .kpi-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .kpi-value {
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -0.03em;
            margin-bottom: 6px;
        }

        .kpi-sub {
            color: var(--muted);
            font-size: 13px;
            line-height: 1.45;
        }

        .kpi-accent-blue { background: linear-gradient(135deg, rgba(78,208,255,0.18), rgba(255,255,255,0.04)); }
        .kpi-accent-green { background: linear-gradient(135deg, rgba(92,255,157,0.18), rgba(255,255,255,0.04)); }
        .kpi-accent-gold { background: linear-gradient(135deg, rgba(255,212,107,0.18), rgba(255,255,255,0.04)); }
        .kpi-accent-rose { background: linear-gradient(135deg, rgba(255,127,141,0.18), rgba(255,255,255,0.04)); }

        .chart-note {
            color: var(--muted);
            font-size: 12px;
            margin-top: 4px;
        }

        .series-list {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 10px;
        }

        .series-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 999px;
            border: 1px solid rgba(255,255,255,0.10);
            background: rgba(255,255,255,0.05);
        }

        .series-swatch {
            width: 12px;
            height: 12px;
            border-radius: 999px;
            flex: none;
            box-shadow: 0 0 0 4px rgba(255,255,255,0.04);
        }

        .series-copy {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }

        .series-title {
            font-weight: 700;
            font-size: 12px;
            margin: 0;
        }

        .series-sub {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.25;
            white-space: nowrap;
        }

        .axis-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            color: var(--muted);
            font-size: 12px;
            margin-top: 4px;
        }
        .axis-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            color: var(--muted);
            font-size: 12px;
            margin-top: 4px;
        }

        .table-wrap {
            overflow: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 920px;
        }

        th, td {
            text-align: left;
            padding: 14px 12px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
            vertical-align: top;
        }

        th {
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.08em;
            font-size: 12px;
        }

        tbody tr:hover {
            background: rgba(255,255,255,0.03);
        }

        .device-name {
            font-weight: 700;
            margin-bottom: 4px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: capitalize;
        }

        .badge.flowing {
            background: rgba(92, 255, 157, 0.16);
            color: #8dffbb;
        }

        .badge.idle {
            background: rgba(255, 212, 107, 0.16);
            color: #ffe3a1;
        }

        .badge.alert {
            background: rgba(255, 122, 122, 0.18);
            color: #ffb3b3;
        }

        .badge.neutral {
            background: rgba(255,255,255,0.08);
        }

        .empty {
            color: var(--muted);
            text-align: center;
            padding: 28px 12px;
        }

        .hidden {
            display: none;
        }

        @media (max-width: 1200px) {
            .stat { grid-column: span 6; }
            .graph-wrap { grid-template-columns: 1fr; }
        }

        @media (max-width: 720px) {
            .wrap { padding: 14px; }
            .hero { padding: 18px; }
            .stat { grid-column: span 12; }
            .control-grid { grid-template-columns: 1fr; }
            .btn-row { flex-direction: column; }
            button, .ghost-btn { width: 100%; }
        }
    </style>
</head>
<body>
<div class="wrap">
    <section class="hero">
        <div class="top-row">
            <div>
                <h1>Water usage dashboard</h1>
            </div>

            <div class="controls">
                <form method="get" id="filterForm">
                    <div class="control-grid">
                        <div class="full">
                            <label for="device">Device / Shed</label>
                            <select id="device" name="device">
                                <option value="all" <?= $selectedDevice === 'all' ? 'selected' : '' ?>>All devices</option>
                                <?php foreach ($meters as $meter): ?>
                                    <option value="<?= h($meter['mac_address']) ?>" <?= $selectedDevice === $meter['mac_address'] ? 'selected' : '' ?>>
                                        <?= h($meter['mac_address_name'] ?: $meter['mac_address']) ?> (<?= h($meter['mac_address']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="full">
                            <select id="range" name="range">
                                <option value="today" <?= $rangeMode === 'today' ? 'selected' : '' ?>>Today</option>
                                <option value="yesterday" <?= $rangeMode === 'yesterday' ? 'selected' : '' ?>>Yesterday</option>
                                <option value="weekly" <?= $rangeMode === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                                <option value="monthly" <?= $rangeMode === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                                <option value="yearly" <?= $rangeMode === 'yearly' ? 'selected' : '' ?>>Yearly</option>
                                <option value="custom" <?= $rangeMode === 'custom' ? 'selected' : '' ?>>Custom</option>
                            </select>
                        </div>
                        <div class="full <?= $showCustomInputs ? '' : 'hidden' ?>" id="custom-from-wrap">
                            <label for="from">From date</label>
                            <input type="date" id="from" name="from" value="<?= h($customFrom) ?>">
                        </div>
                        <div class="full <?= $showCustomInputs ? '' : 'hidden' ?>" id="custom-to-wrap">
                            <label for="to">To date</label>
                            <input type="date" id="to" name="to" value="<?= h($customTo) ?>">

                        </div>
                    </div>
                </form>
            </div>
        </div>

    </section>

    <div class="grid">
        <div class="card stat">
            <div class="label">Total water used</div>
            <div class="value"><?= number_format($overallLiters, 2) ?> L</div>
            <div class="small"><?= number_format($overallPulses) ?> pulses</div>
            <div class="chip">1 liter = 65 pulses</div>
        </div>

        <div class="card stat">
            <div class="label">Meters found</div>
            <div class="value"><?= number_format(count($devices)) ?></div>
            <div class="small">Devices mapped to this client.</div>
            <div class="chip">Client specific</div>
        </div>

        <div class="card stat">
            <div class="label">Readings used</div>
            <div class="value"><?= number_format($overallSamples) ?></div>
            <div class="small">Rows collected for the selected view.</div>
            <div class="chip">Date based</div>
        </div>

        <div class="card panel">
            <div class="section-head">
                <div>
                    <h2><?= h($graphTitle) ?></h2>
                    <div class="note"><?= h($graphSubtitle) ?></div>
                </div>
                <div class="note">Peak: <?= h($peakBucketLabel ?: '-') ?> &middot; <?= number_format($peakBucketValue) ?> pulses</div>
            </div>

            <div class="graph-focus">
                <div>
                    <strong id="graph-selected-device"><?= h($graphSelectionName) ?></strong>
                    <span id="graph-selected-point"><?= h($graphSelectionPoint) ?></span>
                </div>
                <span id="graph-selected-meta"><?= h($graphSelectionMeta) ?></span>
            </div>

            <div class="series-list" style="margin-top: 0;">
                <?php if ($selectedDevice === 'all'): ?>
                    <?php foreach ($chartSeriesVisuals as $seriesVisual): ?>
                        <div class="series-item">
                            <span class="series-swatch" style="background: <?= h($seriesVisual['color']) ?>;"></span>
                            <div class="series-copy">
                                <div class="series-title"><?= h($seriesVisual['name']) ?></div>
                                <div class="series-sub"><?= number_format($seriesVisual['total_liters'], 2) ?> L � <?= number_format($seriesVisual['total_pulses']) ?> pulses</div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="series-item">
                        <span class="series-swatch" style="background: #4ed0ff;"></span>
                        <div class="series-copy">
                            <div class="series-title"><?= h($selectedDeviceLabel) ?></div>
                            <div class="series-sub">Focused device view with <?= number_format($overallPulses) ?> pulses and <?= number_format($overallLiters, 2) ?> L.</div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="graph-wrap">
                <div class="graph">
                    <?php if ($chartMax > 0): ?>
                        <div class="chart-shell">
                            <div class="chart-scroll">
                                <svg
                                    class="chart-svg"
                                    viewBox="0 0 <?= (int)$chartWidth ?> <?= (int)$chartHeight ?>"
                                    width="<?= (int)$chartWidth ?>"
                                    height="<?= (int)$chartHeight ?>"
                                    role="img"
                                    aria-label="<?= h($chartConfig['label']) ?> line chart"
                                >
                                    <defs>
                                        <linearGradient id="lineGradient" x1="0" y1="0" x2="1" y2="0">
                                            <stop offset="0%" stop-color="#4ed0ff" />
                                            <stop offset="55%" stop-color="#63f1b4" />
                                            <stop offset="100%" stop-color="#ffd46b" />
                                        </linearGradient>
                                        <linearGradient id="areaGradient" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#4ed0ff" stop-opacity="0.34" />
                                            <stop offset="100%" stop-color="#4ed0ff" stop-opacity="0.03" />
                                        </linearGradient>
                                        <linearGradient id="pointStroke" x1="0" y1="0" x2="1" y2="1">
                                            <stop offset="0%" stop-color="#4ed0ff" />
                                            <stop offset="100%" stop-color="#5cff9d" />
                                        </linearGradient>
                                        <filter id="chartGlow" x="-20%" y="-20%" width="140%" height="140%">
                                            <feDropShadow dx="0" dy="10" stdDeviation="12" flood-color="#4ed0ff" flood-opacity="0.26" />
                                        </filter>
                                    </defs>

                                    <?php foreach ($yTicks as $tick): ?>
                                        <line x1="<?= (int)$chartPadLeft ?>" y1="<?= round($tick['y'], 2) ?>" x2="<?= (int)($chartWidth - $chartPadRight) ?>" y2="<?= round($tick['y'], 2) ?>" stroke="#ffffff" stroke-opacity="0.09" stroke-width="1" />
                                        <text x="14" y="<?= round($tick['y'] + 4, 2) ?>" fill="#96afcb" font-size="12"><?= number_format($tick['value']) ?></text>
                                    <?php endforeach; ?>
                                    <?= $chartDotMarkup ?>
                                </svg>
                            </div>
                            <div class="chart-labels" style="grid-template-columns: repeat(<?= (int)$chartCount ?>, minmax(72px, 1fr)); min-width: <?= max(100, $chartCount * 72) ?>px;">
                                <?php foreach ($chartPoints as $point): ?>
                                    <div class="chart-label" title="<?= h($point['label']) ?> | <?= number_format($point['value']) ?> pulses">
                                        <?= h($point['label']) ?><br><strong><?= number_format($point['value']) ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="axis-row">
                                <span><?= h($displayStart) ?></span>
                                <span><?= h($chartConfig['label']) ?></span>
                                <span><?= h($displayEnd) ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="empty">No pulse activity found for this selection.</div>
                    <?php endif; ?>
                </div>

                <aside class="side-card">
                    <div class="section-head" style="margin-bottom:10px;">
                        <div>
                            <h2 style="font-size:18px;">KPI view</h2>
                            <div class="note">A quick visual read of the selected range and device.</div>
                        </div>
                    </div>
                    <div class="chart-kpis">
                        <div class="kpi-card kpi-accent-blue">
                            <div class="kpi-title">Total water</div>
                            <div class="kpi-value"><?= number_format($overallLiters, 2) ?> L</div>
                            <div class="kpi-sub"><?= number_format($overallPulses) ?> pulses captured across <?= count($devices) ?> devices.</div>
                        </div>
                        <div class="kpi-card kpi-accent-green">
                            <div class="kpi-title">Peak bucket</div>
                            <div class="kpi-value"><?= h($peakBucketLabel ?: '-') ?></div>
                            <div class="kpi-sub"><?= number_format($peakBucketValue) ?> pulses at the busiest point.</div>
                        </div>
                        <div class="kpi-card kpi-accent-gold">
                            <div class="kpi-title">Average bucket</div>
                            <div class="kpi-value"><?= number_format($chartAvg, 0) ?></div>
                            <div class="kpi-sub">Average pulses per chart bucket.</div>
                        </div>
                        <div class="kpi-card kpi-accent-rose">
                            <div class="kpi-title">Trend</div>
                            <div class="kpi-value"><?= h($trendLabel) ?></div>
                            <div class="kpi-sub"><?= number_format(abs($trendDelta)) ?> pulses change from start to end.</div>
                        </div>
                    </div>

                </aside>
            </div>
        </div>

        <div class="card panel">
            <div class="section-head">
                <div>
                    <h2>Device summary</h2>
                </div>
                <div class="note"><?= count($devices) ?> device(s) found</div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Device</th>
                            <th>MAC Address</th>
                            <th>Selected Range Usage</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($devices): ?>
                        <?php foreach ($devices as $device): ?>
                            <tr>
                                <td>
                                    <div class="device-name"><?= h($device['mac_address_name']) ?></div>
                                    <div class="small"><?= h($device['type']) ?></div>
                                </td>
                                <td>
                                    <div class="small" style="font-family: Consolas, monospace; font-size: 14px;"><?= h($device['mac_address']) ?></div>
                                </td>
                                <td>
                                    <div class="device-name"><?= number_format($device['liters'], 2) ?> L</div>
                                    <div class="small"><?= number_format($device['total_pulses']) ?> pulses</div>
                                </td>
                                <td>
                                    <?php $statusClass = $device['status_class'] ?? 'neutral'; ?>
                                    <?php $statusLabel = $device['status_label'] ?? ($device['latest_status'] ?: 'unknown'); ?>
                                    <div class="badge <?= h($statusClass) ?>">
                                        <?= $statusClass === 'alert' ? '&#128167;&#9888; ' : '' ?><?= h($statusLabel) ?>
                                    </div>
                                    <div class="small" style="margin-top:8px;"><?= h($device['latest_timestamp'] ?: 'No timestamp') ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty">No water meter mapped to this client.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>
<script>
    (function () {
        const form = document.getElementById('filterForm');
        const device = document.getElementById('device');
        const range = document.getElementById('range');
        const fromInput = document.getElementById('from');
        const toInput = document.getElementById('to');
        const fromWrap = document.getElementById('custom-from-wrap');
        const toWrap = document.getElementById('custom-to-wrap');

        const graphSelectedDevice = document.getElementById("graph-selected-device");
        const graphSelectedPoint = document.getElementById("graph-selected-point");
        const graphSelectedMeta = document.getElementById("graph-selected-meta");
        const chartPoints = Array.from(document.querySelectorAll(".chart-point-hit"));
        const chartLines = Array.from(document.querySelectorAll(".chart-line"));

        function setGraphSelection(deviceName, pointLabel, metaText) {
            if (graphSelectedDevice && deviceName) graphSelectedDevice.textContent = deviceName;
            if (graphSelectedPoint && pointLabel) graphSelectedPoint.textContent = pointLabel;
            if (graphSelectedMeta && metaText) graphSelectedMeta.textContent = metaText;
        }

        chartPoints.forEach((point) => {
            const activate = () => {
                const deviceName = point.dataset.deviceName || "Device";
                const bucketLabel = point.dataset.bucketLabel || "Selected point";
                const pulses = point.dataset.pulses || "0";
                const liters = point.dataset.liters || "0.00";
                setGraphSelection(deviceName, bucketLabel, `${pulses} pulses | ${liters} L`);
            };

            point.addEventListener("click", activate);
            point.addEventListener("keydown", (event) => {
                if (event.key === "Enter" || event.key === " ") {
                    event.preventDefault();
                    activate();
                }
            });
        });

        chartLines.forEach((line) => {
            line.addEventListener("click", () => {
                const deviceName = line.dataset.deviceName || "Device";
                setGraphSelection(deviceName, "Series selected", "Click a point for bucket details");
            });
        });

        function submitForm() {
            if (!form) return;
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }

        function toggleCustomFields() {
            const isCustom = range && range.value === 'custom';
            if (fromWrap) fromWrap.classList.toggle('hidden', !isCustom);
            if (toWrap) toWrap.classList.toggle('hidden', !isCustom);
        }

        if (range) {
            range.addEventListener('change', () => {
                toggleCustomFields();
                if (range.value !== 'custom') {
                    submitForm();
                }
            });
        }

        if (device) {
            device.addEventListener('change', () => {
                submitForm();
            });
        }

        if (fromInput) {
            fromInput.addEventListener('change', () => {
                if (range && range.value === 'custom' && fromInput.value && toInput && toInput.value) {
                    submitForm();
                }
            });
        }

        if (toInput) {
            toInput.addEventListener('change', () => {
                if (range && range.value === 'custom' && fromInput && fromInput.value && toInput.value) {
                    submitForm();
                }
            });
        }

        if (range) {
            toggleCustomFields();
        }
    })();
</script>
</body>
</html>
