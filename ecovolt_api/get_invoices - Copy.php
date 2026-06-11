<?php
require_once __DIR__ . "/db_config.php";

if (!isset($_GET["user_id"])) {
    respond_json(["status" => "error", "message" => "User ID missing"], 400);
}

$userId = (int)$_GET["user_id"];

try {
    seed_invoices_if_empty($conn, $userId);
    $stmt = $conn->prepare("
        SELECT
            station_name AS station,
            amount,
            currency,
            energy_kwh,
            status,
            DATE(created_at) AS date
        FROM Invoices
        WHERE user_id = ?
        ORDER BY created_at DESC, invoice_id DESC
    ");
    $stmt->execute([$userId]);
    respond_json(["status" => "success", "invoices" => $stmt->fetchAll()]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}

function seed_invoices_if_empty(PDO $conn, int $userId): void
{
    $check = $conn->prepare("SELECT COUNT(*) FROM Invoices WHERE user_id = ?");
    $check->execute([$userId]);
    if ((int)$check->fetchColumn() > 0) {
        return;
    }

    $stmt = $conn->prepare("
        INSERT INTO Invoices (user_id, station_name, amount, currency, energy_kwh, status, created_at)
        VALUES
        (?, 'Station Mohammad Al-Rashidi', 12.50, 'SAR', 7.10, 'Paid', DATE_SUB(NOW(), INTERVAL 3 DAY)),
        (?, 'Station Mohammad Al-Qudaisi', 14.50, 'SAR', 8.40, 'Paid', DATE_SUB(NOW(), INTERVAL 5 DAY)),
        (?, 'Station Abu Bakr Al-Samiri', 12.50, 'SAR', 7.00, 'Paid', DATE_SUB(NOW(), INTERVAL 7 DAY)),
        (?, 'Station Abdulrahman Al-Huwaitiy', 12.50, 'SAR', 6.80, 'Paid', DATE_SUB(NOW(), INTERVAL 9 DAY)),
        (?, 'Station Faisal Al-Qahtani', 45.50, 'SAR', 24.20, 'Paid', DATE_SUB(NOW(), INTERVAL 11 DAY))
    ");
    $stmt->execute([$userId, $userId, $userId, $userId, $userId]);
}
?>
