<?php
require_once __DIR__ . "/db_config.php";

try {
    $stmt = $conn->query("
        SELECT
            from_percent AS `from`,
            to_percent AS `to`,
            price_per_kwh AS price
        FROM Pricing_Tiers
        ORDER BY to_percent ASC, tier_id ASC
    ");
    respond_json(["status" => "success", "rates" => $stmt->fetchAll()]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
