<?php
session_start();

$apiBase = 'http://localhost/ecovolt_api';
$driverLat = 21.543300;
$driverLng = 39.172800;

function api_get(string $path, array $fallback): array
{
    global $apiBase;
    $json = @file_get_contents($apiBase . '/' . $path);
    $data = $json ? json_decode($json, true) : null;
    return is_array($data) ? $data : $fallback;
}

function api_post(string $path, array $payload, array $fallback): array
{
    global $apiBase;
    $context = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => json_encode($payload),
            'ignore_errors' => true,
        ],
    ]);
    $json = @file_get_contents($apiBase . '/' . $path, false, $context);
    $data = $json ? json_decode($json, true) : null;
    return is_array($data) ? $data : $fallback;
}

function demo_user(string $email, string $role): array
{
    return [
        'user_id' => $role === 'provider' ? 2 : 1,
        'full_name' => $role === 'provider' ? 'EcoVolt Provider' : 'EcoVolt Driver',
        'email' => $email,
        'phone' => '',
        'role' => $role,
        'user_role' => $role,
    ];
}

function demo_stats(): array
{
    return [
        'status' => 'success',
        'vehicle' => [
            'model_name' => 'MG Comet EV',
            'battery_level' => 64,
            'current_range' => 245,
            'avg_usage' => 18.2,
        ],
        'weekly_usage' => [
            ['day_name' => 'MON', 'kwh_consumed' => 14.0],
            ['day_name' => 'TUE', 'kwh_consumed' => 22.5],
            ['day_name' => 'WED', 'kwh_consumed' => 17.0],
            ['day_name' => 'THU', 'kwh_consumed' => 26.5],
            ['day_name' => 'FRI', 'kwh_consumed' => 20.0],
            ['day_name' => 'SAT', 'kwh_consumed' => 15.5],
            ['day_name' => 'SUN', 'kwh_consumed' => 11.0],
        ],
        'daily_trend' => [10, 12, 12, 14, 22, 18, 14, 17, 19, 23, 26, 21],
        'insights' => [
            'peak_day' => 'Thursday',
            'avg_daily_kwh' => 18.1,
            'eco_score' => 88,
            'charging_pattern' => 'Mostly evening charging',
        ],
    ];
}

function demo_stations(): array
{
    return [
        'status' => 'success',
        'stations' => [
            [
                'station_id' => 1,
                'name' => 'Jeddah Central Hub',
                'city' => 'Jeddah',
                'address' => 'Prince Sultan Road, Jeddah',
                'lat' => 21.543300,
                'lng' => 39.172800,
                'power_kw' => 120,
                'available_connectors' => 3,
                'total_connectors' => 8,
                'connector_types' => 'Type 1,GB/T,CCS2',
                'price_per_kwh' => 1.85,
                'distance_km' => 4.2,
                'energy_needed_kwh' => 2.0,
                'estimated_cost' => 3.70,
                'estimated_minutes' => 12,
                'reachable' => true,
                'range_after_arrival_km' => 240,
                'connectors' => ['Type 1', 'GB/T', 'CCS2'],
            ],
        ],
    ];
}

function demo_provider(): array
{
    return [
        'status' => 'success',
        'active_connectors' => 14,
        'total_connectors' => 23,
        'daily_revenue' => 438.5,
        'monthly_revenue' => 8240,
        'sessions_today' => 28,
        'revenue_trend' => [220, 280, 260, 390, 438, 410, 455],
        'stations' => demo_stations()['stations'],
        'recent_sessions' => [],
    ];
}

function demo_invoices(): array
{
    return [
        'status' => 'success',
        'invoices' => [
            ['station' => 'Jeddah Central Hub', 'amount' => 14.80, 'energy_kwh' => 8.0, 'date' => '2026-05-12', 'status' => 'Paid'],
            ['station' => 'Makkah Fast Charge', 'amount' => 39.90, 'energy_kwh' => 19.0, 'date' => '2026-05-10', 'status' => 'Paid'],
        ],
    ];
}

function demo_rates(): array
{
    return ['status' => 'success', 'rates' => array_map(fn($i) => ['from' => max(0, $i * 10 - 9), 'to' => $i * 10, 'price' => $i * 50], range(1, 10))];
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function current_role(): string
{
    $user = current_user();
    $role = $user['role'] ?? $user['user_role'] ?? 'driver';
    return $role === 'provider' ? 'provider' : 'driver';
}

function redirect_to(string $page): void
{
    header('Location: ?page=' . urlencode($page));
    exit;
}

function h($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function json_attr($value): string
{
    return h(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

function money($value): string
{
    return number_format((float)$value, 2) . ' SAR';
}

function find_station(array $stations, int $stationId): array
{
    foreach ($stations as $station) {
        if ((int)($station['station_id'] ?? 0) === $stationId) {
            return $station;
        }
    }
    return $stations[0] ?? [];
}

function nav_items(string $role): array
{
    return $role === 'provider'
        ? [
            ['home', 'Dashboard'],
            ['stations', 'Stations'],
            ['pricing', 'Pricing'],
            ['history', 'Sessions'],
            ['stats', 'Stats'],
            ['profile', 'Profile'],
        ]
        : [
            ['home', 'Dashboard'],
            ['stations', 'Stations'],
            ['charge', 'Charge'],
            ['simulation', 'Live Charge'],
            ['invoices', 'Invoices'],
            ['profile', 'Profile'],
        ];
}

function render_nav(string $role, string $page): void
{
    foreach (nav_items($role) as [$key, $label]) {
        $active = $page === $key ? ' active' : '';
        echo '<a class="nav-link' . $active . '" href="?page=' . h($key) . '">' . h($label) . '</a>';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        $email = trim($_POST['email'] ?? 'driver@eco.test');
        $password = trim($_POST['password'] ?? '123456');
        $fallbackRole = str_contains(strtolower($email), 'provider') ? 'provider' : 'driver';
        $response = api_post('login.php', ['email' => $email, 'password' => $password], [
            'status' => 'offline',
            'user' => demo_user($email, $fallbackRole),
        ]);

        if (($response['status'] ?? '') === 'success' && isset($response['user'])) {
            $_SESSION['user'] = $response['user'];
            redirect_to('home');
        }

        if (($response['status'] ?? '') === 'offline') {
            $_SESSION['user'] = $response['user'];
            redirect_to('home');
        }

        $_SESSION['flash'] = $response['message'] ?? 'Login failed.';
        redirect_to('login');
    }

    if ($action === 'register') {
        $role = ($_POST['role'] ?? 'driver') === 'provider' ? 'provider' : 'driver';
        $payload = [
            'full_name' => trim($_POST['full_name'] ?? 'EcoVolt User'),
            'email' => trim($_POST['email'] ?? ($role . time() . '@eco.test')),
            'password' => trim($_POST['password'] ?? '123456'),
            'role' => $role,
        ];
        $response = api_post('register.php', $payload, [
            'status' => 'success',
            'user' => demo_user($payload['email'], $role),
        ]);
        if (($response['status'] ?? '') === 'success') {
            $_SESSION['user'] = $response['user'] ?? demo_user($payload['email'], $role);
            redirect_to('home');
        }
        $_SESSION['flash'] = $response['message'] ?? 'Registration failed.';
        redirect_to('register');
    }

    if ($action === 'logout') {
        session_destroy();
        redirect_to('login');
    }

    if ($action === 'profile') {
        $user = current_user() ?: demo_user('driver@eco.test', 'driver');
        $payload = [
            'user_id' => $user['user_id'],
            'full_name' => trim($_POST['full_name'] ?? $user['full_name']),
            'email' => trim($_POST['email'] ?? $user['email']),
            'phone' => trim($_POST['phone'] ?? ''),
        ];
        api_post('update_profile.php', $payload, ['status' => 'success']);
        $_SESSION['user'] = array_merge($user, $payload);
        $_SESSION['flash'] = 'Profile updated.';
        redirect_to('profile');
    }

    if ($action === 'charge') {
        $user = current_user() ?: demo_user('driver@eco.test', 'driver');
        $stationId = (int)($_POST['station_id'] ?? 1);
        $startPercent = (int)($_POST['start_percent'] ?? 64);
        $targetPercent = (int)($_POST['target_percent'] ?? 80);
        $paymentMethod = trim($_POST['payment_method'] ?? 'HyperPay Demo');
        $response = api_post('create_charging_session.php', [
            'user_id' => $user['user_id'] ?? 1,
            'station_id' => $stationId,
            'start_percent' => $startPercent,
            'target_percent' => $targetPercent,
            'payment_method' => $paymentMethod,
            'battery_capacity_kwh' => 50,
        ], ['status' => 'success', 'session' => ['energy_kwh' => 8, 'amount' => 14.8]]);

        $session = $response['session'] ?? [];
        $stationsForSession = api_get('get_stations.php', demo_stations());
        $stationForSession = find_station($stationsForSession['stations'] ?? [], $stationId);
        $sessionStart = (int)($session['start_percent'] ?? $startPercent);
        $sessionTarget = (int)($session['target_percent'] ?? $targetPercent);
        $sessionEnergy = (float)($session['energy_kwh'] ?? max(1, (($sessionTarget - $sessionStart) / 100) * 50));
        $sessionAmount = (float)($session['amount'] ?? ($sessionEnergy * (float)($stationForSession['price_per_kwh'] ?? 1.85)));
        $estimatedMinutes = (int)($session['estimated_minutes'] ?? max(8, (int)ceil(($sessionEnergy / max(1, (float)($stationForSession['power_kw'] ?? 120))) * 60)));
        $connectorPool = $stationForSession['connectors'] ?? [];
        if (!is_array($connectorPool) || count($connectorPool) === 0) {
            $connectorPool = array_values(array_filter(array_map('trim', explode(',', (string)($stationForSession['connector_types'] ?? 'CCS2')))));
        }
        $connectorLabel = $session['connector'] ?? ($connectorPool[0] ?? 'CCS2');
        $rangeAddedKm = (int)round(max(0, $sessionTarget - $sessionStart) * 3.8);
        $sessionCode = $session['session_code'] ?? ('EV-' . str_pad((string)($session['session_id'] ?? random_int(1000, 9999)), 4, '0', STR_PAD_LEFT));

        $_SESSION['last_charge'] = [
            'station_id' => $stationId,
            'station_name' => $stationForSession['name'] ?? 'Charging Station',
            'station_city' => $stationForSession['city'] ?? '',
            'power_kw' => $stationForSession['power_kw'] ?? 120,
            'price_per_kwh' => $stationForSession['price_per_kwh'] ?? 1.85,
            'start_percent' => $sessionStart,
            'target_percent' => $sessionTarget,
            'energy_kwh' => $sessionEnergy,
            'amount' => $sessionAmount,
            'currency' => $session['currency'] ?? 'SAR',
            'provider' => $session['provider'] ?? $paymentMethod,
            'payment_status' => $session['payment_status'] ?? 'Authorized',
            'estimated_minutes' => $estimatedMinutes,
            'battery_capacity_kwh' => $session['battery_capacity_kwh'] ?? 50,
            'range_added_km' => $session['range_added_km'] ?? $rangeAddedKm,
            'co2_saved_kg' => $session['co2_saved_kg'] ?? round($sessionEnergy * 0.46, 1),
            'connector' => $connectorLabel,
            'session_code' => $sessionCode,
            'steps' => $session['steps'] ?? ['Connector reserved', 'Payment authorized', 'Charger unlocked automatically', 'Energy delivered', 'Invoice generated'],
            'created_at' => date('Y-m-d H:i'),
        ];

        $_SESSION['flash'] = 'Live charging simulation started.';
        redirect_to('simulation');
    }

    if ($action === 'pricing') {
        $user = current_user() ?: demo_user('provider@eco.test', 'provider');
        api_post('add_pricing.php', [
            'user_id' => $user['user_id'] ?? 2,
            'from_percent' => (int)($_POST['from_percent'] ?? 0),
            'to_percent' => (int)($_POST['to_percent'] ?? 100),
            'price_per_kwh' => (float)($_POST['price_per_kwh'] ?? 1.85),
        ], ['status' => 'success']);
        $_SESSION['flash'] = 'Pricing tier saved.';
        redirect_to('pricing');
    }

    if ($action === 'save_station') {
        $user = current_user() ?: demo_user('provider@eco.test', 'provider');
        $response = api_post('save_station.php', [
            'user_id' => $user['user_id'] ?? 2,
            'station_id' => (int)($_POST['station_id'] ?? 0),
            'name' => trim($_POST['name'] ?? ''),
            'city' => trim($_POST['city'] ?? ''),
            'address' => trim($_POST['address'] ?? ''),
            'lat' => (float)($_POST['lat'] ?? 21.543300),
            'lng' => (float)($_POST['lng'] ?? 39.172800),
            'power_kw' => (int)($_POST['power_kw'] ?? 120),
            'total_connectors' => (int)($_POST['total_connectors'] ?? 8),
            'available_connectors' => (int)($_POST['available_connectors'] ?? 3),
            'connector_types' => trim($_POST['connector_types'] ?? 'Type 2,CCS2'),
            'price_per_kwh' => (float)($_POST['price_per_kwh'] ?? 1.85),
            'status' => trim($_POST['status'] ?? 'Available'),
            'remaining_minutes' => $_POST['remaining_minutes'] ?? '',
        ], ['status' => 'success']);

        if (($response['status'] ?? '') === 'success') {
            $_SESSION['flash'] = 'Station saved.';
        } else {
            $_SESSION['flash'] = 'Station was not saved: ' . ($response['message'] ?? 'API request failed.');
        }
        redirect_to('stations');
    }

    if ($action === 'delete_station') {
        $user = current_user() ?: demo_user('provider@eco.test', 'provider');
        api_post('delete_station.php', [
            'user_id' => $user['user_id'] ?? 2,
            'station_id' => (int)($_POST['station_id'] ?? 0),
        ], ['status' => 'success']);
        $_SESSION['flash'] = 'Station deleted.';
        redirect_to('stations');
    }
}

$page = $_GET['page'] ?? (current_user() ? 'home' : 'login');
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>EcoVolt Web</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        :root {
            --green: #34d86a;
            --green-dark: #0b6f38;
            --ink: #111827;
            --muted: #6b7280;
            --bg: #f4f6f8;
            --surface: #ffffff;
            --line: #e5e7eb;
            --blue: #2563eb;
            --orange: #f59e0b;
            --red: #dc2626;
            --shadow: 0 18px 45px rgba(17, 24, 39, .08);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg);
            color: var(--ink);
            font-family: "Segoe UI", Arial, sans-serif;
        }
        a { color: inherit; text-decoration: none; }
        button, input, select, textarea { font: inherit; }
        img { max-width: 100%; display: block; }
        .app-shell { min-height: 100vh; display: grid; grid-template-columns: 260px minmax(0, 1fr); }
        .sidebar {
            background: #fff;
            border-right: 1px solid var(--line);
            padding: 24px;
            position: sticky;
            top: 0;
            height: 100vh;
            display: flex;
            flex-direction: column;
            gap: 24px;
        }
        .brand { display: flex; align-items: center; gap: 12px; font-size: 24px; font-weight: 900; }
        .brand img { width: 58px; height: 42px; object-fit: cover; border-radius: 10px; }
        .brand small { display: block; color: var(--muted); font-size: 12px; font-weight: 700; margin-top: 2px; }
        .nav { display: grid; gap: 8px; }
        .nav-link { padding: 13px 14px; border-radius: 14px; color: var(--muted); font-weight: 800; }
        .nav-link.active, .nav-link:hover { color: var(--ink); background: rgba(52, 216, 106, .14); }
        .sidebar-footer { margin-top: auto; color: var(--muted); font-size: 13px; line-height: 1.5; }
        .main { min-width: 0; padding: 28px clamp(20px, 4vw, 48px) 40px; }
        .topbar { display: flex; justify-content: space-between; align-items: center; gap: 20px; margin-bottom: 28px; }
        .mobile-brand { display: none; }
        .page-title h1 { margin: 0; font-size: clamp(32px, 4vw, 48px); line-height: 1.05; }
        .page-title p { margin: 8px 0 0; color: var(--muted); font-size: 16px; }
        .user-chip {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 999px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 10px 24px rgba(17, 24, 39, .05);
            white-space: nowrap;
        }
        .dot { width: 10px; height: 10px; border-radius: 99px; background: var(--green); display: inline-block; }
        .grid { display: grid; gap: 18px; }
        .grid.two { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .grid.three { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid.four { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 22px;
            padding: 22px;
            box-shadow: var(--shadow);
        }
        .metric { display: flex; flex-direction: column; gap: 8px; min-height: 132px; }
        .metric span { color: var(--muted); font-weight: 800; font-size: 14px; }
        .metric strong { font-size: clamp(26px, 3vw, 38px); line-height: 1; }
        .metric small { color: var(--muted); font-size: 15px; font-weight: 800; }
        .btn {
            border: 0;
            min-height: 48px;
            padding: 0 18px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            background: var(--green);
            color: var(--ink);
            font-weight: 900;
            cursor: pointer;
            box-shadow: 0 12px 26px rgba(52, 216, 106, .25);
        }
        .btn.secondary { background: #fff; border: 1px solid var(--line); box-shadow: none; }
        .btn.danger { color: var(--red); }
        .btn.small { min-height: 36px; padding: 0 12px; border-radius: 11px; font-size: 13px; box-shadow: none; }
        .btn:disabled { opacity: .48; cursor: not-allowed; box-shadow: none; }
        .section-head { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 16px; }
        .section-head h2 { margin: 0; }
        .badge {
            display: inline-flex;
            align-items: center;
            min-height: 30px;
            padding: 0 10px;
            border-radius: 999px;
            background: rgba(52,216,106,.12);
            color: var(--green-dark);
            font-weight: 900;
            font-size: 13px;
            white-space: nowrap;
        }
        .badge.warn { background: rgba(245,158,11,.14); color: #92400e; }
        .badge.bad { background: rgba(220,38,38,.10); color: var(--red); }
        .osm-map {
            min-height: 430px;
            border-radius: 22px;
            overflow: hidden;
            border: 1px solid var(--line);
            box-shadow: var(--shadow);
            background: #e5e7eb;
        }
        .list { display: grid; gap: 12px; }
        .list-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: 16px;
            align-items: center;
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 16px;
            background: #fff;
        }
        .row-title { font-weight: 900; }
        .row-sub { color: var(--muted); font-size: 14px; margin-top: 4px; line-height: 1.45; }
        .connector {
            display: inline-flex;
            margin: 6px 6px 0 0;
            padding: 8px 11px;
            border-radius: 999px;
            background: rgba(52,216,106,.12);
            color: var(--green-dark);
            font-weight: 800;
            font-size: 13px;
        }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { text-align: left; padding: 14px 12px; border-bottom: 1px solid var(--line); vertical-align: top; }
        .table th { color: var(--muted); font-size: 13px; text-transform: uppercase; }
        .table td:last-child, .table th:last-child { text-align: right; }
        .form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .field label { display: block; margin: 0 0 8px; color: var(--muted); font-weight: 800; font-size: 14px; }
        .field input, .field select, .field textarea {
            width: 100%;
            border: 1px solid var(--line);
            border-radius: 14px;
            background: #f8fafc;
            outline: none;
        }
        .field input, .field select { min-height: 50px; padding: 0 14px; }
        .field textarea { min-height: 96px; padding: 14px; resize: vertical; }
        .bars { height: 190px; display: flex; align-items: end; gap: 12px; margin-top: 20px; }
        .bar-col { flex: 1; min-width: 30px; text-align: center; color: var(--muted); font-size: 12px; font-weight: 800; }
        .bar { width: min(42px, 80%); margin: 0 auto 9px; border-radius: 10px 10px 4px 4px; background: #e5e7eb; }
        .bar.active { background: var(--green); box-shadow: 0 14px 22px rgba(52, 216, 106, .28); }
        .sparkline { width: 100%; height: 140px; margin-top: 12px; }
        .sparkline polyline { fill: none; stroke: var(--green); stroke-width: 5; stroke-linecap: round; stroke-linejoin: round; }
        .sparkline line { stroke: #e5e7eb; stroke-width: 1; }
        .process { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; }
        .process-step { border: 1px solid var(--line); border-radius: 16px; padding: 14px; background: #f8fafc; font-weight: 800; min-height: 82px; }
        .sim-cockpit { grid-template-columns: minmax(0, 1.12fr) minmax(360px, .88fr); align-items: start; }
        .sim-cockpit .card { min-width: 0; }
        .charging-stage {
            min-height: 640px;
            display: grid;
            position: relative;
            overflow: hidden;
            border: 0;
            padding: 24px;
            color: #fff;
            background: #101827;
            isolation: isolate;
        }
        .charging-stage::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 0;
            background:
                linear-gradient(135deg, rgba(52,216,106,.24), transparent 34%),
                linear-gradient(315deg, rgba(37,99,235,.24), transparent 38%),
                repeating-linear-gradient(90deg, rgba(255,255,255,.055) 0 1px, transparent 1px 72px),
                repeating-linear-gradient(0deg, rgba(255,255,255,.04) 0 1px, transparent 1px 72px);
        }
        .charging-stage::after {
            content: "";
            position: absolute;
            left: -12%;
            right: -12%;
            bottom: -7%;
            height: 31%;
            z-index: 0;
            background: linear-gradient(180deg, rgba(52,216,106,.32), rgba(37,99,235,.10));
            transform: skewY(-4deg);
        }
        .sim-hero-grid {
            position: relative;
            z-index: 1;
            min-height: 100%;
            display: grid;
            grid-template-rows: auto minmax(260px, 1fr) auto;
            gap: 20px;
        }
        .stage-topline,
        .charge-readout,
        .sim-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
        }
        .live-chip,
        .session-code,
        .target-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 34px;
            padding: 0 12px;
            border-radius: 999px;
            background: rgba(255,255,255,.12);
            color: #fff;
            border: 1px solid rgba(255,255,255,.18);
            font-weight: 900;
            font-size: 13px;
            backdrop-filter: blur(10px);
        }
        .live-chip .dot { box-shadow: 0 0 0 8px rgba(52,216,106,.16); }
        .charge-visual {
            position: relative;
            display: grid;
            place-items: center;
            align-content: center;
            min-height: 340px;
            padding: 34px 0 18px;
        }
        .energy-grid {
            position: absolute;
            inset: 8%;
            border: 1px solid rgba(255,255,255,.10);
            border-radius: 28px;
            background:
                linear-gradient(90deg, transparent 0 48%, rgba(52,216,106,.18) 48% 52%, transparent 52% 100%),
                linear-gradient(0deg, transparent 0 48%, rgba(37,99,235,.14) 48% 52%, transparent 52% 100%);
            opacity: .65;
        }
        .ev-car-model {
            --car-fill: 0%;
            position: relative;
            z-index: 3;
            width: min(520px, 88%);
            height: clamp(170px, 25vw, 230px);
            filter: drop-shadow(0 34px 38px rgba(0,0,0,.36));
        }
        .ev-car-body {
            position: absolute;
            left: 4%;
            right: 3%;
            bottom: 42px;
            height: 54%;
            border-radius: 56% 44% 24% 22% / 70% 76% 28% 30%;
            overflow: hidden;
            background:
                linear-gradient(180deg, rgba(255,255,255,.30), transparent 42%),
                linear-gradient(90deg, #06331d, #041f16);
            border: 2px solid rgba(141,245,177,.38);
            box-shadow: inset 0 -18px 28px rgba(0,0,0,.38), inset 0 12px 22px rgba(255,255,255,.08);
        }
        .ev-car-body::before {
            content: "";
            position: absolute;
            inset: 0;
            width: var(--car-fill);
            background:
                linear-gradient(90deg, rgba(52,216,106,.98), rgba(141,245,177,.92), rgba(147,197,253,.80)),
                repeating-linear-gradient(90deg, rgba(255,255,255,.0) 0 34px, rgba(255,255,255,.24) 34px 38px);
            box-shadow: inset 0 0 26px rgba(255,255,255,.20), 0 0 40px rgba(52,216,106,.48);
            transition: width .18s linear;
        }
        .ev-car-body::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(105deg, transparent 0 38%, rgba(255,255,255,.46) 43%, transparent 49% 100%);
            transform: translateX(-125%);
            animation: carScan 2.4s ease-in-out infinite;
            opacity: .62;
        }
        .ev-car-roof {
            position: absolute;
            left: 25%;
            right: 20%;
            bottom: 105px;
            height: 58px;
            border-radius: 58% 42% 0 0 / 100% 100% 0 0;
            background: linear-gradient(180deg, rgba(6,51,29,.96), rgba(4,31,22,.98));
            border: 2px solid rgba(141,245,177,.32);
            border-bottom: 0;
            overflow: hidden;
        }
        .ev-car-roof::before,
        .ev-car-roof::after {
            content: "";
            position: absolute;
            top: 12px;
            height: 32px;
            border-radius: 14px 14px 6px 6px;
            background: linear-gradient(135deg, rgba(226,252,239,.92), rgba(147,197,253,.44));
        }
        .ev-car-roof::before { left: 17%; width: 32%; }
        .ev-car-roof::after { right: 13%; width: 28%; }
        .ev-car-battery {
            position: absolute;
            left: 26%;
            right: 22%;
            bottom: 74px;
            height: 28px;
            z-index: 5;
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 5px;
            padding: 5px;
            border-radius: 999px;
            background: rgba(0,0,0,.32);
            border: 1px solid rgba(255,255,255,.22);
        }
        .ev-car-battery span {
            border-radius: 999px;
            background: rgba(255,255,255,.16);
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.08);
            transition: background .18s ease, box-shadow .18s ease;
        }
        .ev-car-battery span.on {
            background: linear-gradient(180deg, #8df5b1, #34d86a);
            box-shadow: 0 0 18px rgba(52,216,106,.75);
        }
        .ev-wheel {
            position: absolute;
            z-index: 6;
            bottom: 20px;
            width: 72px;
            height: 72px;
            border-radius: 50%;
            background: radial-gradient(circle, #d1fae5 0 17%, #111827 18% 45%, #020617 46% 100%);
            border: 7px solid rgba(52,216,106,.95);
            box-shadow: 0 0 24px rgba(52,216,106,.48);
        }
        .ev-wheel.front { right: 16%; }
        .ev-wheel.back { left: 17%; }
        .ev-car-shadow {
            position: absolute;
            left: 9%;
            right: 7%;
            bottom: 4px;
            height: 28px;
            border-radius: 50%;
            background: rgba(0,0,0,.38);
            filter: blur(3px);
        }
        .ev-cable-port {
            position: absolute;
            z-index: 8;
            right: 8%;
            bottom: 98px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #8df5b1;
            border: 4px solid #041f16;
            box-shadow: 0 0 22px rgba(52,216,106,.95);
        }
        .charge-pulse {
            position: absolute;
            z-index: 2;
            width: 210px;
            height: 210px;
            border-radius: 999px;
            border: 2px solid rgba(52,216,106,.24);
            background: rgba(52,216,106,.10);
            animation: pulseCharge 1.8s ease-in-out infinite;
        }
        .charger-tower {
            position: absolute;
            z-index: 4;
            left: clamp(10px, 7%, 46px);
            bottom: 54px;
            width: 76px;
            height: 178px;
            border-radius: 20px 20px 14px 14px;
            border: 1px solid rgba(255,255,255,.2);
            background: linear-gradient(180deg, rgba(255,255,255,.92), rgba(226,232,240,.86));
            box-shadow: 0 28px 36px rgba(0,0,0,.28);
        }
        .charger-tower::before {
            content: "";
            position: absolute;
            left: 16px;
            right: 16px;
            top: 18px;
            height: 44px;
            border-radius: 10px;
            background: linear-gradient(135deg, #111827, #2563eb);
            box-shadow: inset 0 0 0 2px rgba(255,255,255,.12);
        }
        .charger-tower::after {
            content: "";
            position: absolute;
            left: 28px;
            bottom: -38px;
            width: 20px;
            height: 42px;
            border-radius: 0 0 12px 12px;
            background: rgba(255,255,255,.9);
        }
        .charger-tower span {
            position: absolute;
            left: 0;
            right: 0;
            top: 76px;
            color: var(--ink);
            text-align: center;
            font-size: 13px;
            font-weight: 950;
        }
        .energy-beam {
            position: absolute;
            z-index: 2;
            left: clamp(82px, 16%, 138px);
            right: 26%;
            bottom: 158px;
            height: 8px;
            border-radius: 999px;
            background: repeating-linear-gradient(90deg, rgba(52,216,106,.18) 0 14px, rgba(147,197,253,.85) 14px 28px, rgba(52,216,106,.9) 28px 42px);
            box-shadow: 0 0 22px rgba(52,216,106,.65);
            animation: streamFlow 1.1s linear infinite;
        }
        .battery-shell {
            width: min(390px, 100%);
            height: 64px;
            border-radius: 20px;
            border: 2px solid rgba(255,255,255,.72);
            padding: 6px;
            background: rgba(255,255,255,.10);
            position: relative;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,.08), 0 18px 28px rgba(0,0,0,.22);
        }
        .battery-shell::after {
            content: "";
            position: absolute;
            right: -16px;
            top: 18px;
            width: 11px;
            height: 26px;
            border-radius: 0 8px 8px 0;
            background: rgba(255,255,255,.72);
        }
        .battery-fill {
            height: 100%;
            width: 0%;
            border-radius: 13px;
            background: linear-gradient(90deg, var(--green), #8df5b1, #93c5fd);
            box-shadow: 0 0 28px rgba(52,216,106,.55);
            transition: width .18s linear;
        }
        .charge-percent {
            font-size: clamp(48px, 8vw, 82px);
            font-weight: 900;
            line-height: 1;
            letter-spacing: 0;
        }
        .charge-caption {
            display: grid;
            gap: 8px;
            min-width: min(100%, 390px);
            color: rgba(255,255,255,.78);
            font-weight: 800;
        }
        .sim-panel {
            display: grid;
            align-content: start;
            gap: 18px;
        }
        .sim-stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }
        .sim-stat {
            min-height: 112px;
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 15px;
            background: #f8fafc;
            display: grid;
            align-content: space-between;
            gap: 8px;
        }
        .sim-stat span {
            color: var(--muted);
            font-weight: 850;
            font-size: 13px;
        }
        .sim-stat strong {
            font-size: clamp(24px, 3vw, 34px);
            line-height: 1;
        }
        .sim-stat small {
            color: var(--muted);
            font-weight: 800;
        }
        .sim-progress {
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 16px;
            background: linear-gradient(180deg, #fff, #f8fafc);
        }
        .sim-track {
            height: 12px;
            border-radius: 999px;
            overflow: hidden;
            background: #e5e7eb;
            margin: 12px 0;
        }
        .sim-track-fill {
            height: 100%;
            width: 0%;
            border-radius: inherit;
            background: linear-gradient(90deg, var(--green), var(--blue));
            transition: width .18s linear;
        }
        .sim-progress-meta {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            color: var(--muted);
            font-size: 13px;
            font-weight: 850;
        }
        .curve-bars {
            height: 88px;
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            align-items: end;
            gap: 6px;
            margin-top: 12px;
        }
        .curve-bar {
            min-height: 14px;
            border-radius: 8px 8px 3px 3px;
            background: #e5e7eb;
            transition: background .18s ease, transform .18s ease, opacity .18s ease;
        }
        .curve-bar.active {
            background: linear-gradient(180deg, #93c5fd, var(--green));
            box-shadow: 0 10px 18px rgba(52,216,106,.20);
            transform: translateY(-2px);
        }
        .sim-actions { justify-content: flex-start; }
        .sim-actions .btn { min-width: 118px; }
        .btn.active { background: var(--blue); color: #fff; box-shadow: 0 12px 26px rgba(37,99,235,.24); }
        .sim-timeline {
            display: grid;
            gap: 10px;
        }
        .sim-step {
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 14px 14px 14px 46px;
            background: #f8fafc;
            font-weight: 850;
            position: relative;
            transition: border-color .25s ease, background .25s ease, color .25s ease, opacity .25s ease;
            opacity: .55;
        }
        .sim-step::before {
            content: "";
            position: absolute;
            left: 15px;
            top: 16px;
            width: 18px;
            height: 18px;
            border-radius: 999px;
            border: 2px solid #cbd5e1;
            background: #fff;
        }
        .sim-step.active, .sim-step.done {
            opacity: 1;
            border-color: rgba(52,216,106,.45);
            background: rgba(52,216,106,.12);
            color: var(--green-dark);
        }
        .sim-step.active::before {
            border-color: var(--green);
            box-shadow: 0 0 0 7px rgba(52,216,106,.14);
        }
        .sim-step.done::before {
            border-color: var(--green);
            background: var(--green);
        }
        .sim-receipt {
            display: grid;
            gap: 10px;
            border-top: 1px solid var(--line);
            padding-top: 16px;
        }
        .receipt-row {
            display: flex;
            justify-content: space-between;
            gap: 14px;
            color: var(--muted);
            font-weight: 850;
        }
        .receipt-row strong { color: var(--ink); text-align: right; }
        @keyframes pulseCharge {
            0%, 100% { transform: scale(.72); opacity: .42; }
            50% { transform: scale(1.1); opacity: .75; }
        }
        @keyframes carScan {
            0% { transform: translateX(-125%); }
            52%, 100% { transform: translateX(135%); }
        }
        @keyframes streamFlow {
            from { background-position: 0 0; }
            to { background-position: 84px 0; }
        }
        .auth-wrap { min-height: 100vh; display: grid; grid-template-columns: minmax(0, 1fr) 460px; gap: 34px; align-items: center; padding: clamp(20px, 5vw, 56px); }
        .auth-visual { min-height: 520px; border-radius: 34px; padding: 38px; background: linear-gradient(135deg, rgba(52,216,106,.18), rgba(37,99,235,.09)); display: flex; flex-direction: column; justify-content: space-between; box-shadow: var(--shadow); }
        .auth-visual img { width: min(520px, 90%); border-radius: 26px; mix-blend-mode: multiply; }
        .auth-visual h1 { font-size: clamp(42px, 6vw, 72px); margin: 0; line-height: 1; }
        .auth-card { background: #fff; border: 1px solid var(--line); border-radius: 28px; padding: 28px; box-shadow: var(--shadow); }
        .role-choice { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 12px 0 18px; }
        .role-choice label { min-height: 88px; border: 1px solid var(--line); border-radius: 16px; padding: 15px; font-weight: 900; display: grid; gap: 8px; background: #f8fafc; }
        .flash { position: fixed; right: 22px; bottom: 22px; z-index: 5000; background: var(--ink); color: #fff; border-radius: 16px; padding: 14px 18px; font-weight: 800; box-shadow: var(--shadow); }
        .bottom-nav { display: none; }
        @media (max-width: 980px) {
            .app-shell { grid-template-columns: 1fr; }
            .sidebar { display: none; }
            .main { padding: 18px 18px 100px; }
            .mobile-brand { display: flex; align-items: center; gap: 10px; font-weight: 900; }
            .mobile-brand img { width: 46px; height: 34px; object-fit: cover; border-radius: 9px; }
            .topbar { margin-bottom: 18px; }
            .user-chip { display: none; }
            .grid.four, .grid.three, .grid.two { grid-template-columns: 1fr; }
            .process { grid-template-columns: 1fr; }
            .sim-cockpit { grid-template-columns: 1fr; }
            .charging-stage { min-height: 560px; }
            .auth-wrap { grid-template-columns: 1fr; }
            .auth-visual { display: none; }
            .bottom-nav { position: fixed; left: 0; right: 0; bottom: 0; z-index: 4000; display: flex; background: #fff; border-top: 1px solid var(--line); padding: 8px 8px calc(8px + env(safe-area-inset-bottom)); box-shadow: 0 -14px 36px rgba(17,24,39,.08); }
            .bottom-nav .nav-link { flex: 1; text-align: center; padding: 10px 6px; font-size: 12px; border-radius: 12px; }
        }
        @media (max-width: 640px) {
            .main { padding: 16px 14px 96px; }
            .topbar { align-items: flex-start; flex-direction: column; gap: 12px; }
            .page-title h1 { font-size: 31px; }
            .form-grid { grid-template-columns: 1fr; }
            .table-wrap { overflow-x: auto; }
            .table { min-width: 720px; }
            .list-row { grid-template-columns: 1fr; }
            .osm-map { min-height: 360px; }
            .charging-stage { min-height: 500px; padding: 18px; }
            .charge-visual { min-height: 260px; padding-top: 18px; }
            .charger-tower { width: 58px; height: 138px; bottom: 40px; }
            .charger-tower span { top: 62px; font-size: 11px; }
            .energy-beam { left: 68px; right: 24%; bottom: 124px; }
            .charge-readout { align-items: flex-start; }
            .sim-stats { grid-template-columns: 1fr; }
            .sim-actions .btn { flex: 1; min-width: 0; }
            .auth-card { padding: 22px; border-radius: 22px; }
            .role-choice { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php if ($flash): ?>
    <div class="flash"><?= h($flash) ?></div>
<?php endif; ?>

<?php if (!current_user()): ?>
    <main class="auth-wrap">
        <section class="auth-visual">
            <div class="brand">
                <img src="car.jpeg" alt="EcoVolt">
                <div>EcoVolt<small>EV charging web platform</small></div>
            </div>
            <div>
                <h1>Driver charging and provider station control.</h1>
                <p>Consumption, kWh cost, station availability, and simulated payment in one PHP/MySQL web app.</p>
            </div>
            <img src="car.jpeg" alt="EcoVolt car">
        </section>

        <?php if ($page === 'register'): ?>
            <form class="auth-card" method="post">
                <input type="hidden" name="action" value="register">
                <h1>Create Account</h1>
                <p>Choose one role for the system.</p>
                <div class="role-choice">
                    <label><input type="radio" name="role" value="driver" checked> Driver</label>
                    <label><input type="radio" name="role" value="provider"> Provider</label>
                </div>
                <div class="field"><label>Full Name</label><input name="full_name" placeholder="Your name"></div>
                <div class="field"><label>Email Address</label><input name="email" placeholder="name@example.com"></div>
                <div class="field"><label>Password</label><input name="password" type="password" placeholder="123456"></div>
                <button class="btn" type="submit" style="width:100%;margin-top:16px">Create Account</button>
                <a class="btn secondary" style="margin-top:12px;width:100%" href="?page=login">Back to login</a>
            </form>
        <?php else: ?>
            <form class="auth-card" method="post">
                <input type="hidden" name="action" value="login">
                <h1>Login</h1>
                
                <div class="field"><label>Email Address</label><input name="email" placeholder="driver@eco.test or provider@eco.test"></div>
                <div class="field"><label>Password</label><input name="password" type="password" placeholder="123456"></div>
                <button class="btn" type="submit" style="width:100%;margin-top:16px">Login</button>
                <a class="btn secondary" style="margin-top:12px;width:100%" href="?page=register">Create account</a>
                <p style="margin-top:16px">Driver: <b>driver@eco.test</b><br>Provider: <b>provider@eco.test</b><br>Password: <b>123456</b></p>
            </form>
        <?php endif; ?>
    </main>
<?php else: ?>
    <?php
        $user = current_user();
        $role = current_role();
        $uid = (int)($user['user_id'] ?? ($role === 'provider' ? 2 : 1));
    ?>
    <div class="app-shell">
        <aside class="sidebar">
            <div class="brand">
                <img src="car.jpeg" alt="EcoVolt">
                <div>EcoVolt<small><?= h(ucfirst($role)) ?> portal</small></div>
            </div>
            <nav class="nav"><?php render_nav($role, $page); ?></nav>
            <div class="sidebar-footer">
                <form method="post" style="margin-top:14px">
                    <input type="hidden" name="action" value="logout">
                    <button class="btn secondary danger" type="submit" style="width:100%">Logout</button>
                </form>
            </div>
        </aside>

        <main class="main">
            <header class="topbar">
                <div class="mobile-brand"><img src="car.jpeg" alt="EcoVolt"><span>EcoVolt</span></div>
                <div class="page-title">
                    <h1><?= h(page_heading($page, $role)) ?></h1>
                    <p><?= h(page_subtitle($page, $role)) ?></p>
                </div>
                <div class="user-chip"><span class="dot"></span><?= h($user['full_name'] ?? 'EcoVolt User') ?></div>
            </header>

            <?php if ($role === 'provider'): ?>
                <?php
                    $provider = api_get('get_provider_dashboard.php?user_id=' . urlencode((string)$uid), demo_provider());
                    $stations = $provider['stations'] ?? [];
                    $sessions = $provider['recent_sessions'] ?? [];
                    $ratesData = api_get('get_pricing.php', demo_rates());
                    $rates = $ratesData['rates'] ?? [];
                ?>
                <?php if ($page === 'stations'): ?>
                    <?php
                        $editId = (int)($_GET['edit_station'] ?? 0);
                        $editingStation = [
                            'station_id' => 0,
                            'name' => '',
                            'city' => 'Jeddah',
                            'address' => '',
                            'lat' => 21.543300,
                            'lng' => 39.172800,
                            'power_kw' => 120,
                            'total_connectors' => 8,
                            'available_connectors' => 3,
                            'connector_types' => 'Type 2,CCS2',
                            'price_per_kwh' => 1.85,
                            'status' => 'Available',
                            'remaining_minutes' => '',
                        ];
                        foreach ($stations as $stationRow) {
                            if ((int)($stationRow['station_id'] ?? 0) === $editId) {
                                $editingStation = array_merge($editingStation, $stationRow);
                                break;
                            }
                        }
                    ?>
                    <section class="grid two">
                        <form method="post" class="card">
                            <input type="hidden" name="action" value="save_station">
                            <input type="hidden" name="station_id" value="<?= h($editingStation['station_id'] ?? 0) ?>">
                            <div class="section-head">
                                <h2><?= $editId > 0 ? 'Edit Station' : 'Add Station' ?></h2>
                                <?php if ($editId > 0): ?><a class="btn secondary small" href="?page=stations">New Station</a><?php endif; ?>
                            </div>
                            <div class="form-grid">
                                <div class="field"><label>Station Name</label><input name="name" value="<?= h($editingStation['name'] ?? '') ?>" placeholder="My charging station" required></div>
                                <div class="field"><label>City</label><input name="city" value="<?= h($editingStation['city'] ?? '') ?>" required></div>
                                <div class="field"><label>Latitude</label><input id="provider-lat" name="lat" type="number" step="0.000001" value="<?= h($editingStation['lat'] ?? 21.543300) ?>"></div>
                                <div class="field"><label>Longitude</label><input id="provider-lng" name="lng" type="number" step="0.000001" value="<?= h($editingStation['lng'] ?? 39.172800) ?>"></div>
                                <div class="field"><label>Power kW</label><input name="power_kw" type="number" value="<?= h($editingStation['power_kw'] ?? 120) ?>"></div>
                                <div class="field"><label>Price per kWh</label><input name="price_per_kwh" type="number" step="0.01" value="<?= h($editingStation['price_per_kwh'] ?? 1.85) ?>"></div>
                                <div class="field"><label>Total Connectors</label><input name="total_connectors" type="number" value="<?= h($editingStation['total_connectors'] ?? 8) ?>"></div>
                                <div class="field"><label>Available Connectors</label><input name="available_connectors" type="number" value="<?= h($editingStation['available_connectors'] ?? 3) ?>"></div>
                                <div class="field"><label>Connector Types</label><input name="connector_types" value="<?= h($editingStation['connector_types'] ?? $editingStation['connector'] ?? '') ?>"></div>
                                <div class="field"><label>Status</label><select name="status">
                                    <?php foreach (['Available', 'In Use', 'Limited', 'Maintenance', 'Offline'] as $statusOption): ?>
                                        <option value="<?= h($statusOption) ?>" <?= (string)($editingStation['status'] ?? '') === $statusOption ? 'selected' : '' ?>><?= h($statusOption) ?></option>
                                    <?php endforeach; ?>
                                </select></div>
                            </div>
                            <div class="field" style="margin-top:16px"><label>Address</label><textarea name="address"><?= h($editingStation['address'] ?? '') ?></textarea></div>
                            <button class="btn" type="submit" style="margin-top:16px">Save Station</button>
                        </form>
                        <div>
                            <div id="provider-map" class="osm-map" data-map="provider" data-stations="<?= json_attr($stations) ?>" data-lat="<?= h($editingStation['lat']) ?>" data-lng="<?= h($editingStation['lng']) ?>"></div>
                            <p class="row-sub">Click the map to set the station coordinates.</p>
                        </div>
                    </section>
                    <section class="card" style="margin-top:18px">
                        <div class="section-head"><h2>My Stations</h2><span class="badge"><?= h(count($stations)) ?> stations</span></div>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Station</th><th>Charging Data</th><th>Location</th><th>Status</th><th>Actions</th></tr></thead>
                                <tbody>
                                <?php if (count($stations) === 0): ?>
                                    <tr>
                                        <td colspan="5">
                                            <b>No stations yet.</b><br>
                                            <span class="row-sub">Add your first station from the form above and choose its OpenStreetMap location.</span>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($stations as $station): ?>
                                        <tr>
                                            <td><b><?= h($station['name'] ?? '') ?></b><br><span class="row-sub"><?= h($station['connector'] ?? $station['connector_types'] ?? '') ?></span></td>
                                            <td><?= h($station['power_kw'] ?? 0) ?> kW<br><?= h($station['available_connectors'] ?? 0) ?>/<?= h($station['total_connectors'] ?? 0) ?> connectors<br><?= h($station['price_per_kwh'] ?? 0) ?> SAR/kWh</td>
                                            <td><?= h($station['city'] ?? '') ?><br><span class="row-sub"><?= h($station['lat'] ?? '') ?>, <?= h($station['lng'] ?? '') ?></span></td>
                                            <td><span class="badge"><?= h($station['status'] ?? '') ?></span></td>
                                            <td>
                                                <a class="btn secondary small" href="?page=stations&edit_station=<?= h($station['station_id'] ?? 0) ?>">Edit</a>
                                                <form method="post" style="display:inline">
                                                    <input type="hidden" name="action" value="delete_station">
                                                    <input type="hidden" name="station_id" value="<?= h($station['station_id'] ?? 0) ?>">
                                                    <button class="btn secondary danger small" type="submit">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php elseif ($page === 'pricing'): ?>
                    <section class="grid two">
                        <form method="post" class="card">
                            <input type="hidden" name="action" value="pricing">
                            <h2>Add Dynamic Price</h2>
                            <div class="form-grid">
                                <div class="field"><label>From Percent</label><input name="from_percent" type="number" value="0"></div>
                                <div class="field"><label>To Percent</label><input name="to_percent" type="number" value="100"></div>
                                <div class="field"><label>Price / kWh</label><input name="price_per_kwh" type="number" step="0.01" value="1.85"></div>
                            </div>
                            <button class="btn" type="submit" style="margin-top:16px">Save Price</button>
                        </form>
                        <section class="card">
                            <h2>Current Rules</h2>
                            <div class="list">
                                <?php foreach (array_slice($rates, 0, 8) as $rate): ?>
                                    <div class="list-row">
                                        <div><div class="row-title"><?= h($rate['from'] ?? $rate['from_percent'] ?? 0) ?>% - <?= h($rate['to'] ?? $rate['to_percent'] ?? 0) ?>%</div></div>
                                        <span class="badge"><?= h($rate['price'] ?? $rate['price_per_kwh'] ?? 0) ?> SAR</span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                    </section>
                <?php elseif ($page === 'history'): ?>
                    <section class="card">
                        <div class="section-head"><h2>Charging Sessions</h2><span class="badge"><?= h(count($sessions)) ?> records</span></div>
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Driver</th><th>Station</th><th>Energy</th><th>Payment</th><th>Status</th><th>Amount</th></tr></thead>
                                <tbody>
                                <?php foreach ($sessions as $session): ?>
                                    <tr>
                                        <td><?= h($session['driver_name'] ?? '') ?></td>
                                        <td><?= h($session['station_name'] ?? '') ?></td>
                                        <td><?= h($session['energy_kwh'] ?? 0) ?> kWh</td>
                                        <td><?= h($session['payment_provider'] ?? 'Demo') ?><br><span class="row-sub"><?= h($session['payment_status'] ?? '') ?></span></td>
                                        <td><span class="badge"><?= h($session['status'] ?? '') ?></span></td>
                                        <td><?= money($session['amount'] ?? 0) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php elseif ($page === 'stats'): ?>
                    <?php $trend = $provider['revenue_trend'] ?? [220, 280, 260, 390, 438, 410, 455]; $maxTrend = max($trend ?: [1]); ?>
                    <section class="grid four">
                        <div class="card metric"><span>Active Connectors</span><strong><?= h($provider['active_connectors'] ?? 0) ?><small>/<?= h($provider['total_connectors'] ?? 0) ?></small></strong><small>Available now</small></div>
                        <div class="card metric"><span>Daily Revenue</span><strong><?= h($provider['daily_revenue'] ?? 0) ?> SAR</strong><small>Today</small></div>
                        <div class="card metric"><span>Monthly Revenue</span><strong><?= h($provider['monthly_revenue'] ?? 0) ?> SAR</strong><small>This month</small></div>
                        <div class="card metric"><span>Sessions Today</span><strong><?= h($provider['sessions_today'] ?? 0) ?></strong><small>Live activity</small></div>
                    </section>
                    <section class="card" style="margin-top:18px">
                        <h2>Revenue Trend</h2>
                        <div class="bars">
                            <?php foreach ($trend as $i => $value): ?>
                                <div class="bar-col"><div class="bar <?= $i === 4 ? 'active' : '' ?>" style="height:<?= 38 + ($value / $maxTrend) * 120 ?>px"></div><?= h(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'][$i] ?? '') ?></div>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php elseif ($page === 'profile'): ?>
                    <?= profile_form($user, 'provider'); ?>
                <?php else: ?>
                    <section class="grid four">
                        <div class="card metric"><span>Stations</span><strong><?= h(count($stations)) ?></strong><small>Owned by provider</small></div>
                        <div class="card metric"><span>Active Connectors</span><strong><?= h($provider['active_connectors'] ?? 0) ?><small>/<?= h($provider['total_connectors'] ?? 0) ?></small></strong><small>Available now</small></div>
                        <div class="card metric"><span>Daily Revenue</span><strong><?= h($provider['daily_revenue'] ?? 0) ?> SAR</strong><small>Payments captured</small></div>
                        <div class="card metric"><span>Sessions Today</span><strong><?= h($provider['sessions_today'] ?? 0) ?></strong><small>Charging activity</small></div>
                    </section>
                    <section class="grid two" style="margin-top:18px">
                        <a class="card" href="?page=stations"><h2>Manage Stations</h2><p>Add station location, set coordinates on OpenStreetMap, update connectors and kWh price.</p></a>
                        <a class="card" href="?page=pricing"><h2>Update Prices</h2><p>Configure battery-level pricing tiers and price per kWh.</p></a>
                    </section>
                    <section class="card" style="margin-top:18px">
                        <div class="section-head"><h2>Station Status</h2><a class="btn secondary small" href="?page=stations">Open</a></div>
                        <div class="list">
                            <?php if (count($stations) === 0): ?>
                                <div class="list-row">
                                    <div>
                                        <div class="row-title">No stations yet</div>
                                        <div class="row-sub">Open Station Management to add your first charging location.</div>
                                    </div>
                                    <a class="btn secondary small" href="?page=stations">Add Station</a>
                                </div>
                            <?php else: ?>
                                <?php foreach (array_slice($stations, 0, 5) as $station): ?>
                                    <div class="list-row">
                                        <div>
                                            <div class="row-title"><?= h($station['name'] ?? '') ?></div>
                                            <div class="row-sub"><?= h($station['power_kw'] ?? 0) ?> kW - <?= h($station['available_connectors'] ?? 0) ?>/<?= h($station['total_connectors'] ?? 0) ?> connectors - <?= h($station['price_per_kwh'] ?? 0) ?> SAR/kWh</div>
                                        </div>
                                        <span class="badge"><?= h($station['status'] ?? '') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>
            <?php else: ?>
                <?php
                    $stats = api_get('get_driver_stats.php?user_id=' . urlencode((string)$uid), demo_stats());
                    $vehicle = $stats['vehicle'] ?? demo_stats()['vehicle'];
                    $weekly = $stats['weekly_usage'] ?? demo_stats()['weekly_usage'];
                    $insights = $stats['insights'] ?? demo_stats()['insights'];
                    $stationsData = api_get('get_stations.php?current_lat=' . $driverLat . '&current_lng=' . $driverLng . '&current_range=' . urlencode((string)($vehicle['current_range'] ?? 320)), demo_stations());
                    $stations = $stationsData['stations'] ?? [];
                    $selectedId = (int)($_GET['station_id'] ?? ($stations[0]['station_id'] ?? 0));
                    $selectedStation = find_station($stations, $selectedId);
                    $invoicesData = api_get('get_invoices.php?user_id=' . urlencode((string)$uid), demo_invoices());
                    $invoices = $invoicesData['invoices'] ?? [];
                ?>
                <?php if ($page === 'stations'): ?>
                    <section class="grid two">
                        <div id="driver-map" class="osm-map" data-map="driver" data-stations="<?= json_attr($stations) ?>" data-current="<?= json_attr(['lat' => $driverLat, 'lng' => $driverLng]) ?>"></div>
                        <div class="card">
                            <div class="section-head">
                                <h2><?= h($selectedStation['name'] ?? 'Nearest station') ?></h2>
                                <span class="badge <?= !empty($selectedStation['reachable']) ? '' : 'bad' ?>"><?= !empty($selectedStation['reachable']) ? 'Reachable' : 'Not enough charge' ?></span>
                            </div>
                            <p><?= h($selectedStation['address'] ?? '') ?></p>
                            <div class="grid three">
                                <div class="card metric"><span>Distance</span><strong><?= h($selectedStation['distance_km'] ?? 0) ?> km</strong><small>From current location</small></div>
                                <div class="card metric"><span>Needed Energy</span><strong><?= h($selectedStation['energy_needed_kwh'] ?? 0) ?> kWh</strong><small>Drive to station</small></div>
                                <div class="card metric"><span>Estimated Cost</span><strong><?= money($selectedStation['estimated_cost'] ?? 0) ?></strong><small>At station rate</small></div>
                            </div>
                            <p style="margin-top:16px"><?= h($selectedStation['available_connectors'] ?? 0) ?> of <?= h($selectedStation['total_connectors'] ?? 0) ?> connectors available. Price: <?= h($selectedStation['price_per_kwh'] ?? 0) ?> SAR/kWh.</p>
                            <?php foreach (($selectedStation['connectors'] ?? []) as $connector): ?>
                                <span class="connector"><?= h($connector) ?></span>
                            <?php endforeach; ?>
                            <form method="get" style="margin-top:18px">
                                <input type="hidden" name="page" value="charge">
                                <input type="hidden" name="station_id" value="<?= h($selectedStation['station_id'] ?? 0) ?>">
                                <button class="btn" type="submit">Start Charging</button>
                            </form>
                        </div>
                    </section>
                    <section class="card" style="margin-top:18px">
                        <div class="section-head"><h2>Nearby Stations</h2><span class="badge">OpenStreetMap</span></div>
                        <div class="list">
                            <?php foreach ($stations as $station): ?>
                                <a class="list-row" href="?page=stations&station_id=<?= h($station['station_id'] ?? 0) ?>">
                                    <div>
                                        <div class="row-title"><?= h($station['name'] ?? '') ?></div>
                                        <div class="row-sub"><?= h($station['distance_km'] ?? 0) ?> km - <?= h($station['power_kw'] ?? 0) ?> kW - <?= h($station['price_per_kwh'] ?? 0) ?> SAR/kWh - <?= h($station['available_connectors'] ?? 0) ?>/<?= h($station['total_connectors'] ?? 0) ?> connectors</div>
                                    </div>
                                    <span class="badge <?= !empty($station['reachable']) ? '' : 'bad' ?>"><?= !empty($station['reachable']) ? 'Enough charge' : 'Low range' ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                <?php elseif ($page === 'charge'): ?>
                    <?php
                        $startPercent = (int)($vehicle['battery_level'] ?? 64);
                        $targetPercent = min(100, max(80, $startPercent + 20));
                        $energyToCharge = max(1, (($targetPercent - $startPercent) / 100) * 50);
                        $chargeCost = $energyToCharge * (float)($selectedStation['price_per_kwh'] ?? 1.85);
                    ?>
                    <section class="grid two">
                        <form method="post" class="card">
                            <input type="hidden" name="action" value="charge">
                            <input type="hidden" name="station_id" value="<?= h($selectedStation['station_id'] ?? 1) ?>">
                            <h2>Charging Payment</h2>
                            <p><?= h($selectedStation['name'] ?? '') ?> - <?= h($selectedStation['price_per_kwh'] ?? 0) ?> SAR/kWh</p>
                            <div class="form-grid">
                                <div class="field"><label>Current Battery</label><input name="start_percent" type="number" value="<?= h($startPercent) ?>"></div>
                                <div class="field"><label>Target Battery</label><input name="target_percent" type="number" value="<?= h($targetPercent) ?>"></div>
                                <div class="field"><label>Payment Gateway</label><select name="payment_method">
                                    <option>HyperPay Demo</option>
                                    <option>Moyasar Demo</option>
                                    <option>Checkout Demo</option>
                                    <option>PayPal Demo</option>
                                </select></div>
                            </div>
                            <button class="btn" type="submit" style="margin-top:16px">Authorize and Start</button>
                        </form>
                        <section class="card">
                            <h2>Cost Preview</h2>
                            <div class="grid two">
                                <div class="metric"><span>Energy Added</span><strong><?= h(round($energyToCharge, 2)) ?> kWh</strong><small>Battery capacity simulation</small></div>
                                <div class="metric"><span>Amount</span><strong><?= money($chargeCost) ?></strong><small>kWh x station rate</small></div>
                            </div>
                            <div class="process" style="margin-top:18px">
                                <div class="process-step">1. Reserve connector</div>
                                <div class="process-step">2. Authorize payment</div>
                                <div class="process-step">3. Unlock charger</div>
                                <div class="process-step">4. Deliver kWh</div>
                                <div class="process-step">5. Generate invoice</div>
                            </div>
                        </section>
                    </section>
                <?php elseif ($page === 'simulation'): ?>
                    <?php
                        $demoStartPercent = min(70, max(18, (int)($vehicle['battery_level'] ?? 64)));
                        $demoTargetPercent = min(100, max(84, $demoStartPercent + 20));
                        $demoEnergyKwh = max(8, (($demoTargetPercent - $demoStartPercent) / 100) * 50);
                        $chargeSimulation = $_SESSION['last_charge'] ?? [
                            'station_name' => $selectedStation['name'] ?? 'Jeddah Central Hub',
                            'station_city' => $selectedStation['city'] ?? 'Jeddah',
                            'power_kw' => $selectedStation['power_kw'] ?? 120,
                            'price_per_kwh' => $selectedStation['price_per_kwh'] ?? 1.85,
                            'start_percent' => $demoStartPercent,
                            'target_percent' => $demoTargetPercent,
                            'energy_kwh' => $demoEnergyKwh,
                            'amount' => $demoEnergyKwh * (float)($selectedStation['price_per_kwh'] ?? 1.85),
                            'currency' => 'SAR',
                            'provider' => 'HyperPay Demo',
                            'payment_status' => 'Authorized',
                            'estimated_minutes' => 8,
                            'battery_capacity_kwh' => 50,
                            'range_added_km' => (int)round(($demoTargetPercent - $demoStartPercent) * 3.8),
                            'co2_saved_kg' => round($demoEnergyKwh * 0.46, 1),
                            'connector' => 'CCS2',
                            'session_code' => 'EV-DEMO',
                            'steps' => ['Connector reserved', 'Payment authorized', 'Charger unlocked automatically', 'Energy delivered', 'Invoice generated'],
                            'created_at' => date('Y-m-d H:i'),
                        ];
                        $chargeSimulation['start_percent'] = (int)($chargeSimulation['start_percent'] ?? 0);
                        $chargeSimulation['target_percent'] = (int)($chargeSimulation['target_percent'] ?? 80);
                        $chargeSimulation['energy_kwh'] = (float)($chargeSimulation['energy_kwh'] ?? 0);
                        $chargeSimulation['amount'] = (float)($chargeSimulation['amount'] ?? 0);
                        $chargeSimulation['estimated_minutes'] = (int)($chargeSimulation['estimated_minutes'] ?? 8);
                        $chargeSimulation['range_added_km'] = (int)($chargeSimulation['range_added_km'] ?? round(max(0, $chargeSimulation['target_percent'] - $chargeSimulation['start_percent']) * 3.8));
                        $chargeSimulation['co2_saved_kg'] = (float)($chargeSimulation['co2_saved_kg'] ?? round($chargeSimulation['energy_kwh'] * 0.46, 1));
                        $chargeSimulation['connector'] = $chargeSimulation['connector'] ?? 'CCS2';
                        $chargeSimulation['session_code'] = $chargeSimulation['session_code'] ?? 'EV-DEMO';
                        $curveBars = [52, 66, 82, 94, 100, 96, 88, 78, 66, 56, 47, 40];
                    ?>
                    <section class="grid two sim-cockpit">
                        <section class="card charging-stage" id="charge-simulation" data-simulation="<?= json_attr($chargeSimulation) ?>">
                            <div class="sim-hero-grid">
                                <div class="stage-topline">
                                    <span class="live-chip"><span class="dot"></span> High power session</span>
                                    <span class="session-code"><?= h($chargeSimulation['session_code']) ?></span>
                                </div>
                                <div class="charge-visual">
                                    <div class="energy-grid"></div>
                                    <div class="charger-tower"><span><?= h($chargeSimulation['connector']) ?></span></div>
                                    <div class="energy-beam"></div>
                                    <div class="charge-pulse"></div>
                                    <div class="ev-car-model" id="simCarModel" aria-label="Charging vehicle visualization">
                                        <div class="ev-car-shadow"></div>
                                        <div class="ev-car-roof"></div>
                                        <div class="ev-car-body"></div>
                                        <div class="ev-car-battery" id="simCarCells">
                                            <?php for ($cell = 0; $cell < 8; $cell++): ?>
                                                <span></span>
                                            <?php endfor; ?>
                                        </div>
                                        <div class="ev-cable-port"></div>
                                        <div class="ev-wheel back"></div>
                                        <div class="ev-wheel front"></div>
                                    </div>
                                </div>
                                <div class="charge-readout">
                                    <div class="charge-percent"><span id="simPercent"><?= h($chargeSimulation['start_percent']) ?></span>%</div>
                                    <div class="charge-caption">
                                        <div class="battery-shell"><div class="battery-fill" id="simBatteryFill"></div></div>
                                        <div class="sim-progress-meta">
                                            <span>Start <?= h($chargeSimulation['start_percent']) ?>%</span>
                                            <span>Target <?= h($chargeSimulation['target_percent']) ?>%</span>
                                        </div>
                                    </div>
                                    <span class="target-pill">+<?= h($chargeSimulation['range_added_km']) ?> km range</span>
                                </div>
                            </div>
                        </section>
                        <section class="card sim-panel">
                            <div class="section-head">
                                <h2>Live Charging</h2>
                                <span class="badge" id="simStatus">Initializing</span>
                            </div>
                            <p><b><?= h($chargeSimulation['station_name']) ?></b><?= !empty($chargeSimulation['station_city']) ? ' - ' . h($chargeSimulation['station_city']) : '' ?></p>
                            <div class="sim-stats">
                                <div class="sim-stat"><span>Energy Delivered</span><strong><span id="simKwh">0.00</span> kWh</strong><small id="simPower"><?= h($chargeSimulation['power_kw']) ?> kW charger</small></div>
                                <div class="sim-stat"><span>Cost</span><strong><span id="simCost">0.00</span> SAR</strong><small><?= h($chargeSimulation['price_per_kwh']) ?> SAR/kWh</small></div>
                                <div class="sim-stat"><span>Range Added</span><strong><span id="simRange">0</span> km</strong><small>Estimated usable range</small></div>
                                <div class="sim-stat"><span>Time Remaining</span><strong><span id="simEta"><?= h($chargeSimulation['estimated_minutes']) ?></span> min</strong><small id="simElectrical">Voltage syncing</small></div>
                            </div>
                            <div class="sim-progress">
                                <div class="section-head" style="margin-bottom:0">
                                    <h2>Charging Curve</h2>
                                    <span class="badge warn" id="simThermal">Pre-check</span>
                                </div>
                                <div class="sim-track"><div class="sim-track-fill" id="simTrackFill"></div></div>
                                <div class="sim-progress-meta">
                                    <span id="simElapsed">0 min elapsed</span>
                                    <span><?= h($chargeSimulation['provider']) ?> - <?= h($chargeSimulation['payment_status']) ?></span>
                                </div>
                                <div class="curve-bars">
                                    <?php foreach ($curveBars as $barHeight): ?>
                                        <div class="curve-bar" style="height:<?= h($barHeight) ?>%"></div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <div class="sim-timeline">
                                <?php foreach (($chargeSimulation['steps'] ?? []) as $i => $step): ?>
                                    <div class="sim-step" data-step="<?= h($i) ?>"><?= h($i + 1) ?>. <?= h($step) ?></div>
                                <?php endforeach; ?>
                            </div>
                            <div class="sim-actions">
                                <button class="btn secondary" type="button" id="simPause">Pause</button>
                                <button class="btn secondary" type="button" id="simBoost">Boost</button>
                                <button class="btn secondary" type="button" id="simFinish">Complete</button>
                            </div>
                            <div class="sim-receipt">
                                <div class="receipt-row"><span>Connector</span><strong><?= h($chargeSimulation['connector']) ?></strong></div>
                                <div class="receipt-row"><span>CO2 avoided</span><strong><span id="simCo2">0.0</span> kg</strong></div>
                                <div class="receipt-row"><span>Receipt</span><strong><?= h($chargeSimulation['session_code']) ?></strong></div>
                            </div>
                            <div class="sim-actions">
                                <a class="btn" href="?page=invoices">View Invoice</a>
                                <a class="btn secondary" href="?page=charge&station_id=<?= h($chargeSimulation['station_id'] ?? ($selectedStation['station_id'] ?? 1)) ?>">Run Again</a>
                            </div>
                        </section>
                    </section>
                <?php elseif ($page === 'invoices'): ?>
                    <?php $total = array_sum(array_map(fn($i) => (float)$i['amount'], $invoices)); $energy = array_sum(array_map(fn($i) => (float)($i['energy_kwh'] ?? 0), $invoices)); ?>
                    <section class="grid three">
                        <div class="card metric"><span>Total Paid</span><strong><?= money($total) ?></strong><small>Charging cost</small></div>
                        <div class="card metric"><span>Total Energy</span><strong><?= h(round($energy, 2)) ?> kWh</strong><small>Consumed from stations</small></div>
                        <div class="card metric"><span>Average Cost</span><strong><?= money($energy > 0 ? $total / $energy : 0) ?></strong><small>Per kWh</small></div>
                    </section>
                    <section class="card" style="margin-top:18px">
                        <div class="table-wrap">
                            <table class="table">
                                <thead><tr><th>Station</th><th>Date</th><th>Energy</th><th>Status</th><th>Amount</th></tr></thead>
                                <tbody>
                                <?php foreach ($invoices as $invoice): ?>
                                    <tr>
                                        <td><?= h($invoice['station'] ?? '') ?></td>
                                        <td><?= h($invoice['date'] ?? '') ?></td>
                                        <td><?= h($invoice['energy_kwh'] ?? 0) ?> kWh</td>
                                        <td><span class="badge"><?= h($invoice['status'] ?? 'Paid') ?></span></td>
                                        <td><?= money($invoice['amount'] ?? 0) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>
                <?php elseif ($page === 'profile'): ?>
                    <?= profile_form($user, 'driver'); ?>
                <?php else: ?>
                    <?php $maxUsage = max(array_map(fn($row) => (float)$row['kwh_consumed'], $weekly) ?: [1]); $nearest = $stations[0] ?? []; ?>
                    <section class="grid four">
                        <div class="card metric"><span>Battery</span><strong><?= h($vehicle['battery_level'] ?? 0) ?>%</strong><small><?= h($vehicle['model_name'] ?? 'MG Comet EV') ?></small></div>
                        <div class="card metric"><span>Range</span><strong><?= h($vehicle['current_range'] ?? 0) ?> km</strong><small>Current estimate</small></div>
                        <div class="card metric"><span>Nearest Station</span><strong><?= h($nearest['distance_km'] ?? 0) ?> km</strong><small><?= h($nearest['name'] ?? '') ?></small></div>
                        <div class="card metric"><span>Trip Energy</span><strong><?= h($nearest['energy_needed_kwh'] ?? 0) ?> kWh</strong><small><?= money($nearest['estimated_cost'] ?? 0) ?></small></div>
                    </section>
                    <section class="grid two" style="margin-top:18px">
                        <section class="card">
                            <div class="section-head"><h2>Charging Readiness</h2><span class="badge <?= !empty($nearest['reachable']) ? '' : 'bad' ?>"><?= !empty($nearest['reachable']) ? 'Can reach nearest station' : 'Needs closer station' ?></span></div>
                            <p>Nearest: <?= h($nearest['name'] ?? '') ?>. Remaining range after arrival: <?= h($nearest['range_after_arrival_km'] ?? 0) ?> km. Price: <?= h($nearest['price_per_kwh'] ?? 0) ?> SAR/kWh.</p>
                            <a class="btn" href="?page=stations">Find Station</a>
                        </section>
                        <section class="card">
                            <h2>Automated Charging Flow</h2>
                            <div class="process">
                                <div class="process-step">Reserve connector</div>
                                <div class="process-step">Authorize payment</div>
                                <div class="process-step">Unlock charger</div>
                                <div class="process-step">Measure kWh</div>
                                <div class="process-step">Issue invoice</div>
                            </div>
                        </section>
                    </section>
                    <section class="grid two" style="margin-top:18px">
                        <section class="card">
                            <div class="section-head"><h2>Weekly Consumption</h2><span class="badge"><?= h($insights['charging_pattern'] ?? '') ?></span></div>
                            <div class="bars">
                                <?php foreach ($weekly as $row): ?>
                                    <div class="bar-col">
                                        <div class="bar <?= $row['day_name'] === 'FRI' ? 'active' : '' ?>" style="height:<?= 38 + ((float)$row['kwh_consumed'] / $maxUsage) * 120 ?>px"></div>
                                        <?= h($row['day_name']) ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <section class="card">
                            <h2>Daily Trend</h2>
                            <?= sparkline($stats['daily_trend'] ?? []) ?>
                            <div class="grid three" style="margin-top:12px">
                                <div class="metric"><span>Average</span><strong><?= h($insights['avg_daily_kwh'] ?? 0) ?> kWh</strong><small>Daily</small></div>
                                <div class="metric"><span>Peak Day</span><strong><?= h($insights['peak_day'] ?? '') ?></strong><small>Highest usage</small></div>
                                <div class="metric"><span>Eco Score</span><strong><?= h($insights['eco_score'] ?? 0) ?></strong><small>Driving pattern</small></div>
                            </div>
                        </section>
                    </section>
                <?php endif; ?>
            <?php endif; ?>
        </main>
    </div>
    <nav class="bottom-nav"><?php render_nav($role, $page); ?></nav>
<?php endif; ?>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
function readJsonAttribute(el, name, fallback) {
    try { return JSON.parse(el.getAttribute(name) || ''); } catch (error) { return fallback; }
}

function initStationMap(el) {
    if (!window.L || !el) return;
    const stations = readJsonAttribute(el, 'data-stations', []);
    const current = readJsonAttribute(el, 'data-current', null);
    const lat = parseFloat(el.getAttribute('data-lat') || (current ? current.lat : 21.5433));
    const lng = parseFloat(el.getAttribute('data-lng') || (current ? current.lng : 39.1728));
    const map = L.map(el).setView([lat || 21.5433, lng || 39.1728], 11);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    const bounds = [];
    if (current) {
        L.circleMarker([current.lat, current.lng], {
            radius: 9,
            color: '#2563eb',
            fillColor: '#2563eb',
            fillOpacity: .8
        }).addTo(map).bindPopup('Current driver location');
        bounds.push([current.lat, current.lng]);
    }

    stations.forEach((station) => {
        const sLat = parseFloat(station.lat);
        const sLng = parseFloat(station.lng);
        if (!Number.isFinite(sLat) || !Number.isFinite(sLng)) return;
        const marker = L.marker([sLat, sLng]).addTo(map);
        const status = station.reachable === false ? 'Not enough charge' : 'Reachable';
        marker.bindPopup(`<b>${station.name || 'Station'}</b><br>${station.power_kw || 0} kW - ${station.price_per_kwh || 0} SAR/kWh<br>${station.available_connectors || 0}/${station.total_connectors || 0} connectors<br>${status}`);
        bounds.push([sLat, sLng]);
    });

    if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [30, 30] });
    }

    if (el.getAttribute('data-map') === 'provider') {
        let marker = L.marker([lat || 21.5433, lng || 39.1728], { draggable: true }).addTo(map);
        const latInput = document.getElementById('provider-lat');
        const lngInput = document.getElementById('provider-lng');
        function setInputs(point) {
            if (latInput) latInput.value = point.lat.toFixed(6);
            if (lngInput) lngInput.value = point.lng.toFixed(6);
        }
        marker.on('dragend', () => setInputs(marker.getLatLng()));
        map.on('click', (event) => {
            marker.setLatLng(event.latlng);
            setInputs(event.latlng);
        });
    }
}

document.querySelectorAll('.osm-map').forEach(initStationMap);

function initChargingSimulation() {
    const root = document.getElementById('charge-simulation');
    if (!root) return;
    const data = readJsonAttribute(root, 'data-simulation', {});
    const clamp = (value, min, max) => Math.min(max, Math.max(min, value));
    const start = clamp(Number(data.start_percent || 0), 0, 100);
    const target = clamp(Number(data.target_percent || 80), start, 100);
    const totalKwh = Math.max(0, Number(data.energy_kwh || 0));
    const totalCost = Math.max(0, Number(data.amount || 0));
    const totalMinutes = Math.max(1, Number(data.estimated_minutes || 1));
    const totalRange = Math.max(0, Number(data.range_added_km || ((target - start) * 3.8)));
    const totalCo2 = Math.max(0, Number(data.co2_saved_kg || (totalKwh * .46)));
    const chargerPower = Math.max(1, Number(data.power_kw || 120));
    const duration = Math.max(7600, Math.min(16000, 6200 + ((target - start) * 150)));
    const fill = document.getElementById('simBatteryFill');
    const carModel = document.getElementById('simCarModel');
    const carCells = Array.from(document.querySelectorAll('#simCarCells span'));
    const percent = document.getElementById('simPercent');
    const kwh = document.getElementById('simKwh');
    const cost = document.getElementById('simCost');
    const eta = document.getElementById('simEta');
    const range = document.getElementById('simRange');
    const co2 = document.getElementById('simCo2');
    const power = document.getElementById('simPower');
    const electrical = document.getElementById('simElectrical');
    const elapsed = document.getElementById('simElapsed');
    const thermal = document.getElementById('simThermal');
    const trackFill = document.getElementById('simTrackFill');
    const status = document.getElementById('simStatus');
    const steps = Array.from(document.querySelectorAll('.sim-step'));
    const curveBars = Array.from(document.querySelectorAll('.curve-bar'));
    const pauseButton = document.getElementById('simPause');
    const boostButton = document.getElementById('simBoost');
    const finishButton = document.getElementById('simFinish');
    let progress = 0;
    let speed = 1;
    let paused = false;
    let complete = false;
    let lastFrame = null;

    function chargeCurve(value) {
        return 1 - Math.pow(1 - value, 1.55);
    }

    function livePower(value, currentPercent) {
        const warmup = clamp(.42 + (value * 2.4), .42, 1);
        const taper = currentPercent > 82 ? clamp(1 - ((currentPercent - 82) / 30), .38, 1) : 1;
        const ripple = .9 + (.08 * Math.sin(value * Math.PI * 4));
        return Math.max(5, chargerPower * warmup * taper * ripple);
    }

    function updateStep(value) {
        if (steps.length === 0) return;
        const activeIndex = Math.min(steps.length - 1, Math.floor(value * steps.length));
        steps.forEach((step, index) => {
            step.classList.toggle('done', index < activeIndex);
            step.classList.toggle('active', index === activeIndex && value < 1);
        });
        if (status) {
            status.textContent = value >= 1 ? 'Charging Complete' : (steps[activeIndex]?.textContent.replace(/^\d+\.\s*/, '') || 'Charging');
        }
    }

    function render() {
        const curved = chargeCurve(progress);
        const currentPercent = Math.round(start + ((target - start) * curved));
        const deliveredKwh = totalKwh * curved;
        const deliveredCost = totalCost * curved;
        const deliveredRange = totalRange * curved;
        const currentPower = livePower(progress, currentPercent);
        const voltage = Math.round(388 + (progress * 34));
        const amps = Math.round((currentPower * 1000) / voltage);
        if (fill) fill.style.width = currentPercent + '%';
        if (carModel) carModel.style.setProperty('--car-fill', currentPercent + '%');
        if (carCells.length) {
            const activeCells = Math.ceil((currentPercent / 100) * carCells.length);
            carCells.forEach((cell, index) => cell.classList.toggle('on', index < activeCells));
        }
        if (percent) percent.textContent = currentPercent;
        if (kwh) kwh.textContent = deliveredKwh.toFixed(2);
        if (cost) cost.textContent = deliveredCost.toFixed(2);
        if (eta) eta.textContent = Math.max(0, Math.ceil(totalMinutes * (1 - progress)));
        if (range) range.textContent = Math.round(deliveredRange);
        if (co2) co2.textContent = (totalCo2 * curved).toFixed(1);
        if (power) power.textContent = `${currentPower.toFixed(0)} kW now - ${chargerPower.toFixed(0)} kW max`;
        if (electrical) electrical.textContent = `${voltage} V / ${amps} A`;
        if (elapsed) elapsed.textContent = `${Math.ceil(totalMinutes * progress)} min elapsed`;
        if (trackFill) trackFill.style.width = (progress * 100).toFixed(1) + '%';
        if (thermal) {
            thermal.textContent = progress >= 1 ? 'Balanced' : progress > .82 ? 'Smart taper' : progress > .22 ? 'Peak power' : 'Handshake';
            thermal.classList.toggle('warn', progress < 1);
        }
        curveBars.forEach((bar, index) => {
            bar.classList.toggle('active', index < Math.ceil(progress * curveBars.length));
        });
        updateStep(progress);
        if (complete || progress >= 1) {
            steps.forEach((step) => {
                step.classList.add('done');
                step.classList.remove('active');
            });
            if (status) status.textContent = 'Charging Complete';
            if (pauseButton) pauseButton.disabled = true;
            if (boostButton) boostButton.disabled = true;
            if (finishButton) finishButton.disabled = true;
        }
    }

    function tick(now) {
        if (lastFrame === null) lastFrame = now;
        const delta = now - lastFrame;
        lastFrame = now;
        if (!paused && !complete) {
            progress = Math.min(1, progress + ((delta * speed) / duration));
            if (progress >= 1) complete = true;
            render();
        }
        if (!complete) requestAnimationFrame(tick);
    }

    if (pauseButton) {
        pauseButton.addEventListener('click', () => {
            paused = !paused;
            pauseButton.textContent = paused ? 'Resume' : 'Pause';
            pauseButton.classList.toggle('active', paused);
            if (status && paused) status.textContent = 'Paused';
        });
    }

    if (boostButton) {
        boostButton.addEventListener('click', () => {
            speed = 2.15;
            boostButton.classList.add('active');
            boostButton.textContent = 'Boosting';
            window.setTimeout(() => {
                speed = 1;
                boostButton.classList.remove('active');
                boostButton.textContent = 'Boost';
            }, 3000);
        });
    }

    if (finishButton) {
        finishButton.addEventListener('click', () => {
            progress = 1;
            complete = true;
            render();
        });
    }

    render();
    requestAnimationFrame(tick);
}

initChargingSimulation();
</script>
</body>
</html>

<?php
function page_heading(string $page, string $role): string
{
    if ($role === 'provider') {
        return match ($page) {
            'stations' => 'Station Management',
            'pricing' => 'Pricing Control',
            'history' => 'Charging Sessions',
            'stats' => 'Provider Stats',
            'profile' => 'Profile',
            default => 'Provider Dashboard',
        };
    }

    return match ($page) {
        'stations' => 'Nearby Stations',
        'charge' => 'Start Charging',
        'simulation' => 'Live Charging Simulation',
        'invoices' => 'Consumption and Payments',
        'profile' => 'Profile',
        default => 'Driver Dashboard',
    };
}

function page_subtitle(string $page, string $role): string
{
    if ($role === 'provider') {
        return match ($page) {
            'stations' => 'Add locations on OpenStreetMap and update station charging data.',
            'pricing' => 'Set battery-based pricing and SAR per kWh.',
            'history' => 'Track sessions, kWh delivered, and payment status.',
            'stats' => 'Revenue, connectors, and station utilization.',
            'profile' => 'Update provider account information.',
            default => 'Control stations, locations, prices, connectors, and revenue.',
        };
    }

    return match ($page) {
        'stations' => 'Choose the nearest reachable station using OpenStreetMap.',
        'charge' => 'Authorize a simulated payment and calculate kWh to SAR.',
        'simulation' => 'Watch battery percent, kWh delivered, and SAR cost move in real time.',
        'invoices' => 'Review energy consumed and total charging cost.',
        'profile' => 'Update driver account information.',
        default => 'Battery, consumption trend, nearest station, and estimated charging cost.',
    };
}

function sparkline(array $values): string
{
    if (count($values) === 0) {
        return '<svg class="sparkline" viewBox="0 0 360 140"></svg>';
    }
    $max = max($values) ?: 1;
    $min = min($values);
    $range = max(1, $max - $min);
    $points = [];
    $count = count($values);
    foreach ($values as $i => $value) {
        $x = $count === 1 ? 0 : ($i / ($count - 1)) * 340 + 10;
        $y = 120 - ((($value - $min) / $range) * 95);
        $points[] = round($x, 2) . ',' . round($y, 2);
    }
    return '<svg class="sparkline" viewBox="0 0 360 140" role="img" aria-label="Daily kWh trend"><line x1="10" y1="120" x2="350" y2="120"></line><line x1="10" y1="70" x2="350" y2="70"></line><polyline points="' . h(implode(' ', $points)) . '"></polyline></svg>';
}

function profile_form(array $user, string $role): string
{
    ob_start();
    ?>
    <form method="post" class="card" style="max-width:760px">
        <input type="hidden" name="action" value="profile">
        <div class="grid two">
            <div class="field"><label>Full Name</label><input name="full_name" value="<?= h($user['full_name'] ?? '') ?>"></div>
            <div class="field"><label>Email</label><input name="email" value="<?= h($user['email'] ?? '') ?>"></div>
            <div class="field"><label>Phone</label><input name="phone" value="<?= h($user['phone'] ?? '') ?>"></div>
            <div class="field"><label>Role</label><input value="<?= h($role) ?>" disabled></div>
        </div>
        <button class="btn" type="submit" style="margin-top:16px">Save Changes</button>
    </form>
    <form method="post" style="margin-top:16px;max-width:760px">
        <input type="hidden" name="action" value="logout">
        <button class="btn secondary danger" type="submit" style="width:100%">Logout</button>
    </form>
    <?php
    return ob_get_clean();
}
?>
