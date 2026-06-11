<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();

if (!isset($data["full_name"], $data["email"], $data["password"], $data["role"])) {
    respond_json(["status" => "error", "message" => "Missing registration data"], 400);
}

$fullName = trim($data["full_name"]);
$email = trim($data["email"]);
$role = strtolower(trim($data["role"]));
$role = $role === "provider" ? "provider" : "driver";
$hashedPassword = password_hash($data["password"], PASSWORD_BCRYPT);

try {
    $check = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        respond_json(["status" => "error", "message" => "Email is already registered"], 409);
    }

    $conn->beginTransaction();

    $stmt = $conn->prepare("
        INSERT INTO Users (full_name, email, password, user_role)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$fullName, $email, $hashedPassword, $role]);
    $userId = (int)$conn->lastInsertId();

    if ($role === "driver") {
        create_driver_defaults($conn, $userId);
    } else {
        create_provider_defaults($conn, $userId);
    }

    $conn->commit();

    $userStmt = $conn->prepare("SELECT * FROM Users WHERE user_id = ?");
    $userStmt->execute([$userId]);
    $user = $userStmt->fetch();

    respond_json([
        "status" => "success",
        "message" => "Account created successfully",
        "user" => public_user($user),
    ]);
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    respond_json(["status" => "error", "message" => "Server error: " . $e->getMessage()], 500);
}

function create_driver_defaults(PDO $conn, int $userId): void
{
    $stmt = $conn->prepare("
        INSERT INTO Vehicles (user_id, model_name, battery_level, current_range, avg_usage)
        VALUES (?, 'MG Comet EV', 84, 320, 18.20)
    ");
    $stmt->execute([$userId]);

    $usage = [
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
    foreach ($usage as $row) {
        $stmt->execute([$userId, $row[0], $row[1]]);
    }

    $invoice = $conn->prepare("
        INSERT INTO Invoices (user_id, station_name, amount, currency, energy_kwh, status)
        VALUES
        (?, 'Station Mohammad Al-Rashidi', 12.50, 'SAR', 7.10, 'Paid'),
        (?, 'Station Mohammad Al-Qudaisi', 14.50, 'SAR', 8.40, 'Paid'),
        (?, 'Station Abu Bakr Al-Samiri', 12.50, 'SAR', 7.00, 'Paid')
    ");
    $invoice->execute([$userId, $userId, $userId]);
}

function create_provider_defaults(PDO $conn, int $userId): void
{
    $stmt = $conn->prepare("
        INSERT INTO Stations
        (provider_id, name, city, address, lat, lng, power_kw, total_connectors, available_connectors, connector_types, price_per_kwh, status, remaining_minutes)
        VALUES
        (?, 'Station Alpha-1', 'Jeddah', '42 Green Avenue, Tech Park', 21.543300, 39.172800, 22, 15, 12, 'Type 2,CCS2', 1.85, 'Available', NULL),
        (?, 'Station Beta-2', 'Jeddah', 'North Outlet, Tech Park', 21.548100, 39.181200, 150, 8, 2, 'CCS2', 2.10, 'In Use', 15)
    ");
    $stmt->execute([$userId, $userId]);
}
?>
