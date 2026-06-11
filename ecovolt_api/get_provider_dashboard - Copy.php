<?php
require_once __DIR__ . "/db_config.php";

$userId = isset($_GET["user_id"]) ? (int)$_GET["user_id"] : 0;

try {
    if ($userId <= 0) {
        $providerStmt = $conn->query("SELECT user_id FROM Users WHERE user_role = 'provider' ORDER BY user_id ASC LIMIT 1");
        $userId = (int)$providerStmt->fetchColumn();
    }

    if ($userId <= 0) {
        respond_json(["status" => "error", "message" => "Provider user not found"], 404);
    }

    seed_provider_stations_if_empty($conn, $userId);

    $stmt = $conn->prepare("
        SELECT
            station_id,
            name,
            connector_types AS connector,
            connector_types,
            city,
            address,
            power_kw,
            status,
            available_connectors,
            total_connectors,
            power_kw AS available_kw,
            price_per_kwh,
            remaining_minutes,
            lat,
            lng
        FROM Stations
        WHERE provider_id = ?
        ORDER BY station_id ASC
    ");
    $stmt->execute([$userId]);
    $stations = $stmt->fetchAll();

    $active = array_sum(array_map(fn($station) => (int)$station["available_connectors"], $stations));
    $total = array_sum(array_map(fn($station) => (int)$station["total_connectors"], $stations));

    $revenueStmt = $conn->prepare("
        SELECT COALESCE(SUM(amount), 0)
        FROM Charging_Sessions
        WHERE station_id IN (SELECT station_id FROM Stations WHERE provider_id = ?)
          AND DATE(created_at) = CURRENT_DATE()
    ");
    $revenueStmt->execute([$userId]);
    $dailyRevenue = (float)$revenueStmt->fetchColumn();
    if ($dailyRevenue <= 0) {
        $dailyRevenue = 438.5;
    }

    $sessionsStmt = $conn->prepare("
        SELECT
            cs.session_id,
            cs.energy_kwh,
            cs.amount,
            cs.payment_provider,
            cs.payment_status,
            cs.status,
            cs.created_at,
            COALESCE(u.full_name, 'Driver') AS driver_name,
            s.name AS station_name
        FROM Charging_Sessions cs
        JOIN Stations s ON s.station_id = cs.station_id
        LEFT JOIN Users u ON u.user_id = cs.user_id
        WHERE s.provider_id = ?
        ORDER BY cs.created_at DESC, cs.session_id DESC
        LIMIT 12
    ");
    $sessionsStmt->execute([$userId]);

    respond_json([
        "status" => "success",
        "active_connectors" => $active,
        "total_connectors" => $total,
        "daily_revenue" => $dailyRevenue,
        "monthly_revenue" => 8240,
        "sessions_today" => 28,
        "stations" => $stations,
        "recent_sessions" => $sessionsStmt->fetchAll(),
        "revenue_trend" => [220, 280, 260, 390, 438, 410, 455],
    ]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}

function seed_provider_stations_if_empty(PDO $conn, int $userId): void
{
    $check = $conn->prepare("SELECT COUNT(*) FROM Stations WHERE provider_id = ?");
    $check->execute([$userId]);
    if ((int)$check->fetchColumn() > 0) {
        return;
    }

    $stmt = $conn->prepare("
        INSERT INTO Stations
        (provider_id, name, city, address, lat, lng, power_kw, total_connectors, available_connectors, connector_types, price_per_kwh, status, remaining_minutes)
        VALUES
        (?, 'Station Alpha-1', 'Jeddah', '42 Green Avenue, Tech Park', 21.543300, 39.172800, 22, 15, 12, 'Type 2', 1.85, 'Available', NULL),
        (?, 'Station Beta-2', 'Jeddah', 'North Outlet, Tech Park', 21.548100, 39.181200, 150, 8, 2, 'CCS2', 2.10, 'In Use', 15),
        (?, 'Station Gamma-3', 'Jeddah', 'South Outlet, Tech Park', 21.538000, 39.166200, 90, 6, 0, 'GB/T', 1.45, 'Maintenance', NULL)
    ");
    $stmt->execute([$userId, $userId, $userId]);
}
?>
