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

?>
