<?php
require_once __DIR__ . "/db_config.php";

try {
    $stmt = $conn->query("
        SELECT
            station_id,
            name,
            city,
            address,
            lat,
            lng,
            power_kw,
            total_connectors,
            available_connectors,
            connector_types,
            price_per_kwh,
            status,
            remaining_minutes
        FROM Stations
        ORDER BY station_id ASC
    ");
    $stations = $stmt->fetchAll();

    $currentLat = isset($_GET["current_lat"]) ? (float)$_GET["current_lat"] : 21.543300;
    $currentLng = isset($_GET["current_lng"]) ? (float)$_GET["current_lng"] : 39.172800;
    $currentRange = isset($_GET["current_range"]) ? (float)$_GET["current_range"] : 320.0;
    $reserveKm = 8.0;

    foreach ($stations as $index => &$station) {
        $distance = distance_km($currentLat, $currentLng, (float)$station["lat"], (float)$station["lng"]);
        $energyNeeded = max(2.0, $distance / 5.8);
        $station["distance_km"] = round($distance, 1);
        $station["estimated_minutes"] = $station["power_kw"] >= 150 ? 18 : 12;
        $station["energy_needed_kwh"] = round($energyNeeded, 2);
        $station["estimated_cost"] = round($energyNeeded * (float)$station["price_per_kwh"], 2);
        $station["reachable"] = ($distance + $reserveKm) <= $currentRange;
        $station["range_after_arrival_km"] = round($currentRange - $distance, 1);
        $station["connectors"] = array_values(array_filter(array_map("trim", explode(",", $station["connector_types"] ?? ""))));
    }
    unset($station);

    usort($stations, fn($a, $b) => ((float)$a["distance_km"]) <=> ((float)$b["distance_km"]));
    if (isset($stations[0])) {
        $stations[0]["is_nearest"] = true;
    }

    respond_json(["status" => "success", "stations" => $stations]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}

function distance_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) ** 2
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;
    return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
}
?>
