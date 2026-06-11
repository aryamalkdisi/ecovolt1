<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();
$userId = (int)($data["user_id"] ?? 0);
$stationId = (int)($data["station_id"] ?? 0);

if ($userId <= 0 || $stationId <= 0) {
    respond_json(["status" => "error", "message" => "Provider and station ID are required"], 400);
}

try {
    $stmt = $conn->prepare("DELETE FROM Stations WHERE station_id = ? AND provider_id = ?");
    $stmt->execute([$stationId, $userId]);

    respond_json([
        "status" => "success",
        "message" => "Station deleted",
        "deleted" => $stmt->rowCount(),
    ]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
