<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json; charset=utf-8");

if (($_SERVER["REQUEST_METHOD"] ?? "") === "OPTIONS") {
    exit;
}

$host = getenv("ECOVOLT_DB_HOST") ?: "localhost";
$envPort = getenv("ECOVOLT_DB_PORT") ?: "";
$ports = $envPort !== "" ? [$envPort] : ["3306", "3307"];
$dbname = getenv("ECOVOLT_DB_NAME") ?: "ecovolt_db";
$username = getenv("ECOVOLT_DB_USER") ?: "root";
$password = getenv("ECOVOLT_DB_PASS") ?: "";

try {
    $conn = connect_application_database($host, $ports, $dbname, $username, $password);
    ensure_base_schema($conn);
    ensure_extra_schema($conn);
} catch (PDOException $e) {
    respond_json(["status" => "error", "message" => "Connection failed: " . $e->getMessage()], 500);
}

function connect_application_database(string $host, array $ports, string $dbname, string $username, string $password): PDO
{
    $lastError = null;

    foreach (array_unique($ports) as $port) {
        try {
            return connect_database($host, $port, $dbname, $username, $password);
        } catch (PDOException $e) {
            $lastError = $e;

            if (strpos($e->getMessage(), "Unknown database") === false) {
                continue;
            }

            try {
                $serverConn = new PDO(
                    "mysql:host=$host;port=$port;charset=utf8mb4",
                    $username,
                    $password,
                    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
                );
                $serverConn->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                return connect_database($host, $port, $dbname, $username, $password);
            } catch (PDOException $inner) {
                $lastError = $inner;
                continue;
            }
        }
    }

    throw $lastError ?: new PDOException("Could not connect to MySQL on ports: " . implode(", ", $ports));
}

function connect_database(string $host, string $port, string $dbname, string $username, string $password): PDO
{
    return new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
}

function read_json_body(): array
{
    $json = file_get_contents("php://input");
    $data = json_decode($json, true);
    return is_array($data) ? $data : [];
}

function respond_json(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function public_user(array $user): array
{
    unset($user["password"]);
    $user["role"] = $user["user_role"] ?? "driver";
    return $user;
}

function ensure_base_schema(PDO $conn): void
{
    $conn->exec("
        CREATE TABLE IF NOT EXISTS Users (
            user_id INT AUTO_INCREMENT PRIMARY KEY,
            full_name VARCHAR(100) NOT NULL,
            email VARCHAR(100) NOT NULL UNIQUE,
            password VARCHAR(255) NOT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            user_role ENUM('driver','provider') DEFAULT 'driver',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    try {
        $conn->exec("ALTER TABLE Users MODIFY user_role ENUM('driver','provider') DEFAULT 'driver'");
    } catch (PDOException $e) {
        // Existing compatible schemas can continue without interrupting API responses.
    }

    $conn->exec("
        CREATE TABLE IF NOT EXISTS Vehicles (
            vehicle_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            model_name VARCHAR(50) DEFAULT 'MG Comet EV',
            battery_level INT DEFAULT 84,
            current_range INT DEFAULT 320,
            avg_usage DECIMAL(10,2) DEFAULT 18.20,
            KEY user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->exec("
        CREATE TABLE IF NOT EXISTS Weekly_Usage (
            usage_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            day_name ENUM('MON','TUE','WED','THU','FRI','SAT','SUN') DEFAULT NULL,
            kwh_consumed DECIMAL(10,2) DEFAULT NULL,
            KEY user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function ensure_extra_schema(PDO $conn): void
{
    $conn->exec("
        CREATE TABLE IF NOT EXISTS Stations (
            station_id INT AUTO_INCREMENT PRIMARY KEY,
            provider_id INT NULL,
            name VARCHAR(120) NOT NULL,
            city VARCHAR(80) NOT NULL,
            address VARCHAR(180) NOT NULL,
            lat DECIMAL(10,6) DEFAULT 21.543300,
            lng DECIMAL(10,6) DEFAULT 39.172800,
            power_kw INT DEFAULT 120,
            total_connectors INT DEFAULT 8,
            available_connectors INT DEFAULT 3,
            connector_types VARCHAR(120) DEFAULT 'Type 1,GB/T,CCS2',
            price_per_kwh DECIMAL(10,2) DEFAULT 1.85,
            status VARCHAR(30) DEFAULT 'Available',
            remaining_minutes INT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->exec("
        CREATE TABLE IF NOT EXISTS Pricing_Tiers (
            tier_id INT AUTO_INCREMENT PRIMARY KEY,
            provider_id INT NULL,
            station_id INT NULL,
            from_percent INT NOT NULL,
            to_percent INT NOT NULL,
            price_per_kwh DECIMAL(10,2) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->exec("
        CREATE TABLE IF NOT EXISTS Charging_Sessions (
            session_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            station_id INT NOT NULL,
            start_percent INT DEFAULT 64,
            target_percent INT DEFAULT 80,
            energy_kwh DECIMAL(10,2) DEFAULT 0,
            amount DECIMAL(10,2) DEFAULT 0,
            currency VARCHAR(10) DEFAULT 'SAR',
            payment_provider VARCHAR(60) DEFAULT 'HyperPay Demo',
            payment_status VARCHAR(40) DEFAULT 'Authorized',
            status VARCHAR(40) DEFAULT 'Charging Complete',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    $conn->exec("
        CREATE TABLE IF NOT EXISTS Invoices (
            invoice_id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            station_id INT NULL,
            session_id INT NULL,
            station_name VARCHAR(160) NOT NULL,
            amount DECIMAL(10,2) NOT NULL,
            currency VARCHAR(10) DEFAULT 'SAR',
            energy_kwh DECIMAL(10,2) DEFAULT 0,
            status VARCHAR(40) DEFAULT 'Paid',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    seed_reference_data($conn);
    seed_demo_accounts($conn);
}

function seed_reference_data(PDO $conn): void
{
    $count = (int)$conn->query("SELECT COUNT(*) FROM Stations")->fetchColumn();
    if ($count === 0) {
        $stmt = $conn->prepare("
            INSERT INTO Stations
            (provider_id, name, city, address, lat, lng, power_kw, total_connectors, available_connectors, connector_types, price_per_kwh, status, remaining_minutes)
            VALUES
            (NULL, 'Jeddah Central Hub', 'Jeddah', 'Prince Sultan Road, Jeddah', 21.543300, 39.172800, 120, 8, 3, 'Type 1,GB/T,CCS2', 1.85, 'Available', NULL),
            (NULL, 'Makkah Fast Charge', 'Makkah', '3rd Ring Road, Makkah', 21.389100, 39.857900, 150, 10, 5, 'Type 2,CCS2', 2.10, 'Available', NULL),
            (NULL, 'Riyadh North Station', 'Riyadh', 'King Fahd Road, Riyadh', 24.713600, 46.675300, 90, 6, 1, 'GB/T,CCS2', 1.60, 'Limited', NULL)
        ");
        $stmt->execute();
    }

    $tiers = (int)$conn->query("SELECT COUNT(*) FROM Pricing_Tiers")->fetchColumn();
    if ($tiers === 0) {
        $stmt = $conn->prepare("
            INSERT INTO Pricing_Tiers (provider_id, station_id, from_percent, to_percent, price_per_kwh)
            VALUES
            (NULL, NULL, 0, 10, 50),
            (NULL, NULL, 11, 20, 100),
            (NULL, NULL, 21, 30, 150),
            (NULL, NULL, 31, 40, 200),
            (NULL, NULL, 41, 50, 250),
            (NULL, NULL, 51, 60, 300),
            (NULL, NULL, 61, 70, 350),
            (NULL, NULL, 71, 80, 400),
            (NULL, NULL, 81, 90, 450),
            (NULL, NULL, 91, 100, 500)
        ");
        $stmt->execute();
    }
}

function seed_demo_accounts(PDO $conn): void
{
    $driverId = ensure_demo_user($conn, "EcoVolt Driver", "driver@eco.test", "driver");
    $providerId = ensure_demo_user($conn, "EcoVolt Provider", "provider@eco.test", "provider");

    $vehicleCount = (int)$conn
        ->query("SELECT COUNT(*) FROM Vehicles WHERE user_id = " . (int)$driverId)
        ->fetchColumn();
    if ($vehicleCount === 0) {
        $stmt = $conn->prepare("
            INSERT INTO Vehicles (user_id, model_name, battery_level, current_range, avg_usage)
            VALUES (?, 'MG Comet EV', 84, 320, 18.20)
        ");
        $stmt->execute([$driverId]);
    }

    $usageCount = (int)$conn
        ->query("SELECT COUNT(*) FROM Weekly_Usage WHERE user_id = " . (int)$driverId)
        ->fetchColumn();
    if ($usageCount === 0) {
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
            $stmt->execute([$driverId, $row[0], $row[1]]);
        }
    }

    $invoiceCount = (int)$conn
        ->query("SELECT COUNT(*) FROM Invoices WHERE user_id = " . (int)$driverId)
        ->fetchColumn();
    if ($invoiceCount === 0) {
        $stmt = $conn->prepare("
            INSERT INTO Invoices (user_id, station_name, amount, currency, energy_kwh, status, created_at)
            VALUES
            (?, 'Station Mohammad Al-Rashidi', 12.50, 'SAR', 7.10, 'Paid', DATE_SUB(NOW(), INTERVAL 3 DAY)),
            (?, 'Station Mohammad Al-Qudaisi', 14.50, 'SAR', 8.40, 'Paid', DATE_SUB(NOW(), INTERVAL 5 DAY)),
            (?, 'Station Abu Bakr Al-Samiri', 12.50, 'SAR', 7.00, 'Paid', DATE_SUB(NOW(), INTERVAL 7 DAY)),
            (?, 'Station Faisal Al-Qahtani', 45.50, 'SAR', 24.20, 'Paid', DATE_SUB(NOW(), INTERVAL 11 DAY))
        ");
        $stmt->execute([$driverId, $driverId, $driverId, $driverId]);
    }

    $providerStations = (int)$conn
        ->query("SELECT COUNT(*) FROM Stations WHERE provider_id = " . (int)$providerId)
        ->fetchColumn();
    if ($providerStations === 0) {
        $stmt = $conn->prepare("
            INSERT INTO Stations
            (provider_id, name, city, address, lat, lng, power_kw, total_connectors, available_connectors, connector_types, price_per_kwh, status, remaining_minutes)
            VALUES
            (?, 'Station Alpha-1', 'Jeddah', '42 Green Avenue, Tech Park', 21.543300, 39.172800, 22, 15, 12, 'Type 2', 1.85, 'Available', NULL),
            (?, 'Station Beta-2', 'Jeddah', 'North Outlet, Tech Park', 21.548100, 39.181200, 150, 8, 2, 'CCS2', 2.10, 'In Use', 15),
            (?, 'Station Gamma-3', 'Jeddah', 'South Outlet, Tech Park', 21.538000, 39.166200, 90, 6, 0, 'GB/T', 1.45, 'Maintenance', NULL)
        ");
        $stmt->execute([$providerId, $providerId, $providerId]);
    }
}

function ensure_demo_user(PDO $conn, string $name, string $email, string $role): int
{
    $stmt = $conn->prepare("SELECT user_id FROM Users WHERE email = ?");
    $stmt->execute([$email]);
    $userId = $stmt->fetchColumn();
    if ($userId) {
        $update = $conn->prepare("
            UPDATE Users
            SET full_name = ?, password = ?, user_role = ?, phone = COALESCE(phone, '')
            WHERE user_id = ?
        ");
        $update->execute([$name, password_hash("123456", PASSWORD_BCRYPT), $role, $userId]);
        return (int)$userId;
    }

    $insert = $conn->prepare("
        INSERT INTO Users (full_name, email, password, phone, user_role)
        VALUES (?, ?, ?, '', ?)
    ");
    $insert->execute([$name, $email, password_hash("123456", PASSWORD_BCRYPT), $role]);
    return (int)$conn->lastInsertId();
}
?>
