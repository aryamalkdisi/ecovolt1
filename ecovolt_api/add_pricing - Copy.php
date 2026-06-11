<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();
if (!isset($data["user_id"], $data["from_percent"], $data["to_percent"], $data["price_per_kwh"])) {
    respond_json(["status" => "error", "message" => "Missing pricing data"], 400);
}

try {
    $stmt = $conn->prepare("
        INSERT INTO Pricing_Tiers (provider_id, from_percent, to_percent, price_per_kwh)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([
        (int)$data["user_id"],
        (int)$data["from_percent"],
        (int)$data["to_percent"],
        (float)$data["price_per_kwh"],
    ]);

    respond_json(["status" => "success", "message" => "Pricing tier saved"]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
