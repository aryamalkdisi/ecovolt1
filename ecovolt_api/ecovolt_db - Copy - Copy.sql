-- EcoVolt full database build script
-- Demo password for all seeded accounts: 123456
-- Running this script resets the whole ecovolt_db database.

DROP DATABASE IF EXISTS ecovolt_db;

CREATE DATABASE ecovolt_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE ecovolt_db;

SET NAMES utf8mb4;

CREATE TABLE Users (
  user_id INT NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) DEFAULT NULL,
  user_role ENUM('driver','provider') DEFAULT 'driver',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Vehicles (
  vehicle_id INT NOT NULL AUTO_INCREMENT,
  user_id INT DEFAULT NULL,
  model_name VARCHAR(50) DEFAULT 'MG Comet EV',
  battery_level INT DEFAULT 84,
  current_range INT DEFAULT 320,
  avg_usage DECIMAL(10,2) DEFAULT 18.20,
  PRIMARY KEY (vehicle_id),
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Weekly_Usage (
  usage_id INT NOT NULL AUTO_INCREMENT,
  user_id INT DEFAULT NULL,
  day_name ENUM('MON','TUE','WED','THU','FRI','SAT','SUN') DEFAULT NULL,
  kwh_consumed DECIMAL(10,2) DEFAULT NULL,
  PRIMARY KEY (usage_id),
  KEY user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Stations (
  station_id INT NOT NULL AUTO_INCREMENT,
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
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (station_id),
  KEY provider_id (provider_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Pricing_Tiers (
  tier_id INT NOT NULL AUTO_INCREMENT,
  provider_id INT NULL,
  station_id INT NULL,
  from_percent INT NOT NULL,
  to_percent INT NOT NULL,
  price_per_kwh DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (tier_id),
  KEY provider_id (provider_id),
  KEY station_id (station_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Charging_Sessions (
  session_id INT NOT NULL AUTO_INCREMENT,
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
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (session_id),
  KEY user_id (user_id),
  KEY station_id (station_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE Invoices (
  invoice_id INT NOT NULL AUTO_INCREMENT,
  user_id INT NOT NULL,
  station_id INT NULL,
  session_id INT NULL,
  station_name VARCHAR(160) NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  currency VARCHAR(10) DEFAULT 'SAR',
  energy_kwh DECIMAL(10,2) DEFAULT 0,
  status VARCHAR(40) DEFAULT 'Paid',
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (invoice_id),
  KEY user_id (user_id),
  KEY station_id (station_id),
  KEY session_id (session_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO Users
  (user_id, full_name, email, password, phone, user_role)
VALUES
  (1, 'EcoVolt Driver', 'driver@eco.test', '$2y$10$i2Eg/.vooXnNHwp0ad6/oedeVdVVU9y8CWCNOpmfuvXZTtTlWK4nO', '', 'driver'),
  (2, 'EcoVolt Provider', 'provider@eco.test', '$2y$10$i2Eg/.vooXnNHwp0ad6/oedeVdVVU9y8CWCNOpmfuvXZTtTlWK4nO', '', 'provider');

INSERT INTO Vehicles
  (vehicle_id, user_id, model_name, battery_level, current_range, avg_usage)
VALUES
  (1, 1, 'MG Comet EV', 84, 320, 18.20);

INSERT INTO Weekly_Usage
  (user_id, day_name, kwh_consumed)
VALUES
  (1, 'MON', 14.00),
  (1, 'TUE', 22.50),
  (1, 'WED', 17.00),
  (1, 'THU', 26.50),
  (1, 'FRI', 20.00),
  (1, 'SAT', 15.50),
  (1, 'SUN', 11.00);

INSERT INTO Stations
  (station_id, provider_id, name, city, address, lat, lng, power_kw, total_connectors, available_connectors, connector_types, price_per_kwh, status, remaining_minutes)
VALUES
  (1, NULL, 'Jeddah Central Hub', 'Jeddah', 'Prince Sultan Road, Jeddah', 21.543300, 39.172800, 120, 8, 3, 'Type 1,GB/T,CCS2', 1.85, 'Available', NULL),
  (2, NULL, 'Makkah Fast Charge', 'Makkah', '3rd Ring Road, Makkah', 21.389100, 39.857900, 150, 10, 5, 'Type 2,CCS2', 2.10, 'Available', NULL),
  (3, NULL, 'Riyadh North Station', 'Riyadh', 'King Fahd Road, Riyadh', 24.713600, 46.675300, 90, 6, 1, 'GB/T,CCS2', 1.60, 'Limited', NULL),
  (4, 2, 'Station Alpha-1', 'Jeddah', '42 Green Avenue, Tech Park', 21.543300, 39.172800, 22, 15, 12, 'Type 2', 1.85, 'Available', NULL),
  (5, 2, 'Station Beta-2', 'Jeddah', 'North Outlet, Tech Park', 21.548100, 39.181200, 150, 8, 2, 'CCS2', 2.10, 'In Use', 15),
  (6, 2, 'Station Gamma-3', 'Jeddah', 'South Outlet, Tech Park', 21.538000, 39.166200, 90, 6, 0, 'GB/T', 1.45, 'Maintenance', NULL);

INSERT INTO Pricing_Tiers
  (tier_id, provider_id, station_id, from_percent, to_percent, price_per_kwh)
VALUES
  (1, NULL, NULL, 0, 10, 50.00),
  (2, NULL, NULL, 11, 20, 100.00),
  (3, NULL, NULL, 21, 30, 150.00),
  (4, NULL, NULL, 31, 40, 200.00),
  (5, NULL, NULL, 41, 50, 250.00),
  (6, NULL, NULL, 51, 60, 300.00),
  (7, NULL, NULL, 61, 70, 350.00),
  (8, NULL, NULL, 71, 80, 400.00),
  (9, NULL, NULL, 81, 90, 450.00),
  (10, NULL, NULL, 91, 100, 500.00);

INSERT INTO Charging_Sessions
  (session_id, user_id, station_id, start_percent, target_percent, energy_kwh, amount, currency, payment_provider, payment_status, status, created_at)
VALUES
  (1, 1, 1, 64, 80, 8.00, 14.80, 'SAR', 'HyperPay Demo', 'Authorized', 'Charging Complete', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (2, 1, 2, 42, 80, 19.00, 39.90, 'SAR', 'Moyasar Demo', 'Paid', 'Charging Complete', DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (3, 1, 5, 28, 70, 21.00, 44.10, 'SAR', 'Checkout Demo', 'Paid', 'Charging Complete', DATE_SUB(NOW(), INTERVAL 8 DAY));

INSERT INTO Invoices
  (invoice_id, user_id, station_id, session_id, station_name, amount, currency, energy_kwh, status, created_at)
VALUES
  (1, 1, NULL, NULL, 'Station Mohammad Al-Rashidi', 12.50, 'SAR', 7.10, 'Paid', DATE_SUB(NOW(), INTERVAL 3 DAY)),
  (2, 1, NULL, NULL, 'Station Mohammad Al-Qudaisi', 14.50, 'SAR', 8.40, 'Paid', DATE_SUB(NOW(), INTERVAL 5 DAY)),
  (3, 1, NULL, NULL, 'Station Abu Bakr Al-Samiri', 12.50, 'SAR', 7.00, 'Paid', DATE_SUB(NOW(), INTERVAL 7 DAY)),
  (4, 1, NULL, NULL, 'Station Faisal Al-Qahtani', 45.50, 'SAR', 24.20, 'Paid', DATE_SUB(NOW(), INTERVAL 11 DAY)),
  (5, 1, 1, 1, 'Jeddah Central Hub', 14.80, 'SAR', 8.00, 'Paid', DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (6, 1, 2, 2, 'Makkah Fast Charge', 39.90, 'SAR', 19.00, 'Paid', DATE_SUB(NOW(), INTERVAL 4 DAY)),
  (7, 1, 5, 3, 'Station Beta-2', 44.10, 'SAR', 21.00, 'Paid', DATE_SUB(NOW(), INTERVAL 8 DAY));

ALTER TABLE Users AUTO_INCREMENT = 3;
ALTER TABLE Vehicles AUTO_INCREMENT = 2;
ALTER TABLE Weekly_Usage AUTO_INCREMENT = 8;
ALTER TABLE Stations AUTO_INCREMENT = 7;
ALTER TABLE Pricing_Tiers AUTO_INCREMENT = 11;
ALTER TABLE Charging_Sessions AUTO_INCREMENT = 4;
ALTER TABLE Invoices AUTO_INCREMENT = 8;
