<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();
if (!isset($data["user_id"], $data["station_id"], $data["lat"], $data["lng"])) {
    respond_json(["status" => "error", "message" => "Missing location data"], 400);
}

$userId = (int)$data["user_id"];
$stationId = (int)$data["station_id"];
$lat = (float)$data["lat"];
$lng = (float)$data["lng"];

try {
    $stmt = $conn->prepare("
        INSERT INTO Stations
        (station_id, provider_id, name, city, address, lat, lng, power_kw, total_connectors, available_connectors, connector_types, price_per_kwh, status)
        VALUES (?, ?, 'Station 4 - Outlet B', 'Jeddah', '42 Green Avenue, Tech Park', ?, ?, 120, 4, 4, 'Type 2,CCS2', 1.85, 'Active')
        ON DUPLICATE KEY UPDATE
            provider_id = VALUES(provider_id),
            lat = VALUES(lat),
            lng = VALUES(lng),
            status = 'Active'
    ");
    $stmt->execute([$stationId, $userId, $lat, $lng]);

    respond_json(["status" => "success", "message" => "Station location confirmed"]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
