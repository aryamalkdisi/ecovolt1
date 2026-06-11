<?php
require_once __DIR__ . "/db_config.php";

if (!isset($_GET["user_id"])) {
    respond_json(["status" => "error", "message" => "User ID missing"], 400);
}

$userId = (int)$_GET["user_id"];

try {
    $vehicleStmt = $conn->prepare("SELECT * FROM Vehicles WHERE user_id = ? LIMIT 1");
    $vehicleStmt->execute([$userId]);
    $vehicle = $vehicleStmt->fetch();

    if (!$vehicle) {
        $create = $conn->prepare("
            INSERT INTO Vehicles (user_id, model_name, battery_level, current_range, avg_usage)
            VALUES (?, 'MG Comet EV', 84, 320, 18.20)
        ");
        $create->execute([$userId]);
        $vehicleStmt->execute([$userId]);
        $vehicle = $vehicleStmt->fetch();
    }

    $usageStmt = $conn->prepare("
        SELECT day_name, kwh_consumed
        FROM Weekly_Usage
        WHERE user_id = ?
        ORDER BY FIELD(day_name, 'MON','TUE','WED','THU','FRI','SAT','SUN')
    ");
    $usageStmt->execute([$userId]);
    $usage = $usageStmt->fetchAll();

    if (count($usage) === 0) {
        $usage = seed_weekly_usage($conn, $userId);
    }

    respond_json([
        "status" => "success",
        "vehicle" => $vehicle,
        "weekly_usage" => $usage,
        "daily_trend" => [10, 12, 12, 14, 22, 18, 14, 17, 19, 23, 26, 21],
        "insights" => [
            "peak_day" => "Thursday",
            "avg_daily_kwh" => 18.1,
            "eco_score" => 88,
            "charging_pattern" => "Mostly evening charging",
        ],
    ]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}

function seed_weekly_usage(PDO $conn, int $userId): array
{
    $rows = [
        ["MON", 14.0],
        ["TUE", 22.5],
        ["WED", 17.0],
        ["THU", 26.5],
        ["FRI", 20.0],
        ["SAT", 15.5],
        ["SUN", 11.0],
    ];
    $stmt = $conn->prepare("
        INSERT INTO Weekly_Usage (user_id, day_name, kwh_consumed)
        VALUES (?, ?, ?)
    ");
    foreach ($rows as $row) {
        $stmt->execute([$userId, $row[0], $row[1]]);
    }
    return array_map(fn($row) => ["day_name" => $row[0], "kwh_consumed" => $row[1]], $rows);
}
?>
