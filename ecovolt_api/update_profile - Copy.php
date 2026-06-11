<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();
if (!isset($data["user_id"], $data["full_name"], $data["email"])) {
    respond_json(["status" => "error", "message" => "Missing profile data"], 400);
}

$userId = (int)$data["user_id"];
$fullName = trim($data["full_name"]);
$email = trim($data["email"]);
$phone = trim($data["phone"] ?? "");

try {
    $stmt = $conn->prepare("
        UPDATE Users
        SET full_name = ?, email = ?, phone = ?
        WHERE user_id = ?
    ");
    $stmt->execute([$fullName, $email, $phone, $userId]);

    respond_json(["status" => "success", "message" => "Profile updated"]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
