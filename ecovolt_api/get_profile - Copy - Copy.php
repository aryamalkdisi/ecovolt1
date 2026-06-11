<?php
require_once __DIR__ . "/db_config.php";

if (!isset($_GET["user_id"])) {
    respond_json(["status" => "error", "message" => "User ID missing"], 400);
}

$userId = (int)$_GET["user_id"];

try {
    $stmt = $conn->prepare("SELECT * FROM Users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        respond_json(["status" => "error", "message" => "User not found"], 404);
    }

    respond_json(["status" => "success", "user" => public_user($user)]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => $e->getMessage()], 500);
}
?>
