<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();
if (!isset($data["user_id"], $data["station_id"], $data["target_percent"], $data["payment_method"])) {
    respond_json(["status" => "error", "message" => "Missing charging session data"], 400);
}

$userId = (int)$data["user_id"];
$stationId = (int)$data["station_id"];
$targetPercent = max(1, min(100, (int)$data["target_percent"]));
$paymentMethod = trim($data["payment_method"]);

try {
    $stationStmt = $conn->prepare("SELECT * FROM Stations WHERE station_id = ?");
    $stationStmt->execute([$stationId]);
    $station = $stationStmt->fetch();

    if (!$station) {
        respond_json(["status" => "error", "message" => "Station not found"], 404);
    }

    $vehicleStmt = $conn->prepare("SELECT * FROM Vehicles WHERE user_id = ? LIMIT 1");
    $vehicleStmt->execute([$userId]);
    $vehicle = $vehicleStmt->fetch();

    $startPercent = isset($data["start_percent"])
        ? max(0, min(99, (int)$data["start_percent"]))
        : (int)($vehicle["battery_level"] ?? 64);
    if ($targetPercent <= $startPercent) {
        $targetPercent = min(100, $startPercent + 20);
    }

    $batteryCapacityKwh = (float)($data["battery_capacity_kwh"] ?? 50);
    $energyKwh = max(1, (($targetPercent - $startPercent) / 100) * $batteryCapacityKwh);
    $amount = round($energyKwh * (float)$station["price_per_kwh"], 2);
    $estimatedMinutes = max(8, (int)ceil(($energyKwh / max(1, (float)$station["power_kw"])) * 60));
    $rangeAddedKm = (int)round(max(0, $targetPercent - $startPercent) * 3.8);
    $co2SavedKg = round($energyKwh * 0.46, 1);
    $connectorTypes = array_values(array_filter(array_map("trim", explode(",", (string)($station["connector_types"] ?? "CCS2")))));
    $connector = $connectorTypes[0] ?? "CCS2";

    $conn->beginTransaction();
    $stmt = $conn->prepare("
        INSERT INTO Charging_Sessions
        (user_id, station_id, start_percent, target_percent, energy_kwh, amount, currency, payment_provider, payment_status, status)
        VALUES (?, ?, ?, ?, ?, ?, 'SAR', ?, 'Authorized', 'Charging Complete')
    ");
    $stmt->execute([$userId, $stationId, $startPercent, $targetPercent, $energyKwh, $amount, $paymentMethod]);
    $sessionId = (int)$conn->lastInsertId();

    $invoice = $conn->prepare("
        INSERT INTO Invoices
        (user_id, station_id, session_id, station_name, amount, currency, energy_kwh, status)
        VALUES (?, ?, ?, ?, ?, 'SAR', ?, 'Paid')
    ");
    $invoice->execute([$userId, $stationId, $sessionId, $station["name"], $amount, $energyKwh]);

    $vehicleUpdate = $conn->prepare("
        UPDATE Vehicles
        SET battery_level = ?, current_range = ?, avg_usage = ?
        WHERE user_id = ?
    ");
    $vehicleUpdate->execute([
        $targetPercent,
        (int)round(($targetPercent / 100) * 380),
        round($energyKwh, 2),
        $userId,
    ]);

    $conn->commit();

    respond_json([
        "status" => "success",
        "message" => "Payment authorized and charging completed automatically",
        "session" => [
            "session_id" => $sessionId,
            "start_percent" => $startPercent,
            "target_percent" => $targetPercent,
            "energy_kwh" => round($energyKwh, 2),
            "amount" => $amount,
            "currency" => "SAR",
            "payment_status" => "Authorized",
            "provider" => $paymentMethod,
            "estimated_minutes" => $estimatedMinutes,
            "battery_capacity_kwh" => $batteryCapacityKwh,
            "range_added_km" => $rangeAddedKm,
            "co2_saved_kg" => $co2SavedKg,
            "connector" => $connector,
            "session_code" => "EV-" . str_pad((string)$sessionId, 4, "0", STR_PAD_LEFT),
            "steps" => [
                "Connector reserved",
                "Payment authorized",
                "Charger unlocked automatically",
                "Energy delivered",
                "Invoice generated",
            ],
        ],
    ]);
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
