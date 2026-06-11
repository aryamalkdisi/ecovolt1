<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();

$userId = (int)($data["user_id"] ?? 0);
$name = trim($data["name"] ?? "");
$city = trim($data["city"] ?? "");
$address = trim($data["address"] ?? "");

if ($userId <= 0 || $name === "" || $city === "") {
    respond_json(["status" => "error", "message" => "Provider, station name, and city are required"], 400);
}

$lat = (float)($data["lat"] ?? 21.5433);
$lng = (float)($data["lng"] ?? 39.1728);
if ($address === "") {
    $address = "Pinned station location, " . $city;
}

try {
    $providerStmt = $conn->prepare("SELECT user_id FROM Users WHERE user_id = ? AND user_role = 'provider'");
    $providerStmt->execute([$userId]);
    if (!$providerStmt->fetch()) {
        respond_json(["status" => "error", "message" => "Only providers can manage stations"], 403);
    }

    $stationId = (int)($data["station_id"] ?? 0);
    $totalConnectors = max(1, (int)($data["total_connectors"] ?? 8));
    $availableConnectors = max(0, min($totalConnectors, (int)($data["available_connectors"] ?? 3)));
    $payload = [
        $name,
        $city,
        $address,
        $lat,
        $lng,
        max(1, (int)($data["power_kw"] ?? 120)),
        $totalConnectors,
        $availableConnectors,
        trim($data["connector_types"] ?? "Type 2,CCS2"),
        max(0, (float)($data["price_per_kwh"] ?? 1.85)),
        trim($data["status"] ?? "Available"),
        isset($data["remaining_minutes"]) && $data["remaining_minutes"] !== "" ? (int)$data["remaining_minutes"] : null,
    ];

    if ($stationId > 0) {
        $stmt = $conn->prepare("
            UPDATE Stations
            SET name = ?, city = ?, address = ?, lat = ?, lng = ?, power_kw = ?,
                total_connectors = ?, available_connectors = ?, connector_types = ?, price_per_kwh = ?,
                status = ?, remaining_minutes = ?
            WHERE station_id = ? AND provider_id = ?
        ");
        $stmt->execute([...$payload, $stationId, $userId]);
        if ($stmt->rowCount() === 0) {
            respond_json(["status" => "error", "message" => "Station not found for this provider"], 404);
        }
    } else {
        $stmt = $conn->prepare("
            INSERT INTO Stations
            (provider_id, name, city, address, lat, lng, power_kw, total_connectors,
             available_connectors, connector_types, price_per_kwh, status, remaining_minutes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, ...$payload]);
        $stationId = (int)$conn->lastInsertId();
    }

    respond_json([
        "status" => "success",
        "message" => "Station saved",
        "station_id" => $stationId,
    ]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
