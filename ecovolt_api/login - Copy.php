<?php
require_once __DIR__ . "/db_config.php";

$data = read_json_body();

if (!isset($data["email"], $data["password"])) {
    respond_json(["status" => "error", "message" => "Email and password are required"], 400);
}

$email = trim($data["email"]);
$password = $data["password"];

try {
    $stmt = $conn->prepare("SELECT * FROM Users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    $validPassword = $user && (
        password_verify($password, $user["password"]) ||
        hash_equals((string)$user["password"], (string)$password)
    );

    if (!$validPassword) {
        respond_json(["status" => "error", "message" => "Invalid login credentials"], 401);
    }

    respond_json([
        "status" => "success",
        "message" => "Logged in successfully",
        "user" => public_user($user),
    ]);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => "Server error: " . $e->getMessage()], 500);
}
?>
