-- ============================================================
-- SwiftRoute Delivery Management System
-- MySQL schema + seed data
-- Import via phpMyAdmin or: mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS delivery_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE delivery_management;

-- ------------------------------------------------------------
-- Staff accounts (dispatcher / admin). Drivers and customers
-- do not use this table.
-- Default admin is created automatically on first app load
-- (username: admin / password: admin123) if the table is empty.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NULL,
  role          ENUM('admin', 'dispatcher') NOT NULL DEFAULT 'dispatcher',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Drivers — assigned to deliveries by dispatchers
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS drivers (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  phone         VARCHAR(30)  NOT NULL,
  email         VARCHAR(120) NULL,
  vehicle_info  VARCHAR(255) NULL,
  active_status TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_drivers_active (active_status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Deliveries — core order record
-- Extra columns beyond the required set support email,
-- size, GPS/location notes, and the driver update link.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS deliveries (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_id        VARCHAR(24)  NOT NULL UNIQUE,
  sender_name        VARCHAR(100) NOT NULL,
  sender_phone       VARCHAR(30)  NULL,
  sender_email       VARCHAR(120) NULL,
  recipient_name     VARCHAR(100) NOT NULL,
  recipient_address  TEXT         NOT NULL,
  recipient_phone    VARCHAR(30)  NOT NULL,
  recipient_email    VARCHAR(120) NULL,
  package_desc       TEXT         NULL,
  weight             DECIMAL(10,2) NULL,
  package_size       VARCHAR(40)  NULL,
  pickup_location    VARCHAR(255) NOT NULL,
  delivery_location  VARCHAR(255) NOT NULL,
  driver_id          INT UNSIGNED NULL,
  status             ENUM('pending','picked_up','in_transit','delivered','failed')
                     NOT NULL DEFAULT 'pending',
  last_known_location VARCHAR(255) NULL,
  requested_date     DATE         NULL,
  delivered_date     DATETIME     NULL,
  driver_token       CHAR(64)     NOT NULL UNIQUE,
  notes              TEXT         NULL,
  created_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_deliveries_driver
    FOREIGN KEY (driver_id) REFERENCES drivers(id) ON DELETE SET NULL,
  INDEX idx_deliveries_status (status),
  INDEX idx_deliveries_driver (driver_id),
  INDEX idx_deliveries_requested (requested_date)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Status history — one row per stage change, with timestamp
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS status_history (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  delivery_id INT UNSIGNED NOT NULL,
  status      VARCHAR(20)  NOT NULL,
  location    VARCHAR(255) NULL,
  notes       VARCHAR(500) NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_history_delivery
    FOREIGN KEY (delivery_id) REFERENCES deliveries(id) ON DELETE CASCADE,
  INDEX idx_history_delivery (delivery_id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Seed drivers
-- ------------------------------------------------------------
INSERT IGNORE INTO drivers (id, name, phone, email, vehicle_info, active_status) VALUES
  (1, 'Kwame Mensah',   '0244111222', 'kwame.mensah@swiftroute.local',  'Toyota HiAce - GR-4512-20', 1),
  (2, 'Ama Boateng',    '0202333444', 'ama.boateng@swiftroute.local',   'Isuzu NPR - GS-8890-21',    1),
  (3, 'Yaw Asante',     '0277555666', 'yaw.asante@swiftroute.local',    'Honda CBR Motorbike - M-102', 1),
  (4, 'Efua Darko',     '0556777888', 'efua.darko@swiftroute.local',    'Ford Transit - GT-3301-22', 1),
  (5, 'Kofi Owusu',     '0266999000', 'kofi.owusu@swiftroute.local',    'Nissan Urvan - GW-7744-19', 0);

ALTER TABLE drivers AUTO_INCREMENT = 6;

-- ------------------------------------------------------------
-- Sample deliveries (tracking IDs are unique; driver_token is
-- a 64-char hex string used on the public driver update link)
-- ------------------------------------------------------------
INSERT IGNORE INTO deliveries (
  tracking_id, sender_name, sender_phone, sender_email,
  recipient_name, recipient_address, recipient_phone, recipient_email,
  package_desc, weight, package_size, pickup_location, delivery_location,
  driver_id, status, last_known_location, requested_date, delivered_date, driver_token
) VALUES
(
  'SR-20260820-K4M2',
  'Adwoa Logistics Ltd', '0302555000', 'dispatch@adwoalogistics.local',
  'Nana Akosua Poku', '14 Independence Ave, Ridge, Accra', '0244000111', 'akosua.poku@example.com',
  'Sealed carton of office stationery', 8.50, 'Medium',
  'SwiftRoute Hub - Spintex', 'Ridge, Accra',
  1, 'delivered', 'Ridge, Accra', '2026-08-21', '2026-08-21 14:32:00',
  'a1b2c3d4e5f60718293a4b5c6d7e8f90112233445566778899aabbccddeeff00'
),
(
  'SR-20260824-P9Q1',
  'Kojo Addo', '0245888777', 'kojo.addo@example.com',
  'Abena Serwaa', 'House 22, Community 10, Tema', '0202111333', NULL,
  'Laptop in original packaging', 2.40, 'Small',
  'East Legon, Accra', 'Tema Community 10',
  3, 'in_transit', 'Tema Motorway - Toll Booth', '2026-08-25', NULL,
  'b2c3d4e5f60718293a4b5c6d7e8f90112233445566778899aabbccddeeff0011'
),
(
  'SR-20260825-H7R3',
  'Greenfield Foods', '0501222333', 'ops@greenfield.local',
  'Kwabena Sarpong', 'Plot 8, Anaji Estate, Takoradi', '0277444555', 'ksarpong@example.com',
  'Cold-pack perishable samples (keep upright)', 12.00, 'Large',
  'Kantamanto Market, Accra', 'Anaji, Takoradi',
  2, 'picked_up', 'Kasoa Junction', '2026-08-26', NULL,
  'c3d4e5f60718293a4b5c6d7e8f90112233445566778899aabbccddeeff001122'
),
(
  'SR-20260825-W2N8',
  'Lydia Tetteh', '0559000111', 'lydia.tetteh@example.com',
  'Emmanuel Quaye', 'Block B, KNUST Campus, Kumasi', '0244666777', NULL,
  'Documents in A4 envelope', 0.35, 'Small',
  'Osu, Accra', 'KNUST, Kumasi',
  NULL, 'pending', NULL, '2026-08-27', NULL,
  'd4e5f60718293a4b5c6d7e8f90112233445566778899aabbccddeeff00112233'
);

INSERT INTO status_history (delivery_id, status, location, notes) VALUES
  (1, 'pending',    'SwiftRoute Hub - Spintex', 'Order created'),
  (1, 'picked_up',  'SwiftRoute Hub - Spintex', 'Collected by Kwame Mensah'),
  (1, 'in_transit', 'Tetteh Quarshie Interchange', NULL),
  (1, 'delivered',  'Ridge, Accra', 'Signed by recipient'),
  (2, 'pending',    'East Legon, Accra', 'Order created'),
  (2, 'picked_up',  'East Legon, Accra', 'Collected by Yaw Asante'),
  (2, 'in_transit', 'Tema Motorway - Toll Booth', 'En route to Tema'),
  (3, 'pending',    'Kantamanto Market, Accra', 'Order created'),
  (3, 'picked_up',  'Kantamanto Market, Accra', 'Loaded onto Isuzu NPR'),
  (4, 'pending',    'Osu, Accra', 'Order created - awaiting driver assignment');
