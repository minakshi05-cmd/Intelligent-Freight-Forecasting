-- ============================================================
-- FreightPro - database schema (MySQL 8+)
-- Run this file FIRST, then database/seed.sql.
--
-- WARNING: this script drops and recreates the FreightPro tables.
-- Do not re-run it on a database whose data you want to keep.
-- ============================================================

CREATE DATABASE IF NOT EXISTS freightpro
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE freightpro;

-- Drop in reverse dependency order so the script can be re-run safely.
DROP TABLE IF EXISTS recommendations;
DROP TABLE IF EXISTS procurement_requests;
DROP TABLE IF EXISTS port_conditions;
DROP TABLE IF EXISTS freight_rates;
DROP TABLE IF EXISTS vessels;
DROP TABLE IF EXISTS ports;
DROP TABLE IF EXISTS users;

-- ------------------------------------------------------------
-- users: application logins (passwords stored with password_hash)
-- ------------------------------------------------------------
CREATE TABLE users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL,
    password    VARCHAR(255) NOT NULL,
    role        ENUM('admin','manager') NOT NULL DEFAULT 'manager',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- ports: origin (loading) and destination (discharge) ports with
-- the physical limits used by the vessel compatibility engine.
-- max_loa / max_beam / max_draft are in metres; handling_rate in MT/day.
-- ------------------------------------------------------------
CREATE TABLE ports (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    port_name      VARCHAR(80) NOT NULL,
    country        VARCHAR(60) NOT NULL,
    port_role      ENUM('Origin','Destination') NOT NULL,
    max_loa        DECIMAL(6,1) NOT NULL,
    max_beam       DECIMAL(5,1) NOT NULL,
    max_draft      DECIMAL(4,1) NOT NULL,
    handling_rate  INT UNSIGNED NOT NULL,
    notes          VARCHAR(255) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ports_name (port_name),
    KEY idx_ports_role (port_role),
    KEY idx_ports_country (country)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- vessels: typical specification per vessel TYPE (sample values)
-- ------------------------------------------------------------
CREATE TABLE vessels (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    vessel_type     VARCHAR(30) NOT NULL,
    cargo_capacity  INT UNSIGNED NOT NULL,
    loa             DECIMAL(6,1) NOT NULL,
    beam            DECIMAL(5,1) NOT NULL,
    draft           DECIMAL(4,1) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_vessels_type (vessel_type)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- freight_rates: monthly sample/reference rates (INR per MT)
-- ------------------------------------------------------------
CREATE TABLE freight_rates (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    origin_port_id        INT UNSIGNED NOT NULL,
    destination_port_id   INT UNSIGNED NOT NULL,
    vessel_type           VARCHAR(30) NOT NULL,
    cargo_type            ENUM('Coal','Iron Ore','Limestone','Other Bulk Cargo') NOT NULL,
    freight_rate          DECIMAL(10,2) NOT NULL,
    rate_date             DATE NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_rate_point (origin_port_id, destination_port_id, vessel_type, cargo_type, rate_date),
    KEY idx_rates_date (rate_date),
    KEY idx_rates_vessel (vessel_type),
    CONSTRAINT fk_rates_origin  FOREIGN KEY (origin_port_id)      REFERENCES ports (id),
    CONSTRAINT fk_rates_dest    FOREIGN KEY (destination_port_id) REFERENCES ports (id),
    CONSTRAINT fk_rates_vessel  FOREIGN KEY (vessel_type)         REFERENCES vessels (vessel_type)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- port_conditions: sample operational data (NOT real-time)
-- ------------------------------------------------------------
CREATE TABLE port_conditions (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    port_id           INT UNSIGNED NOT NULL,
    congestion_level  ENUM('Low','Moderate','High') NOT NULL,
    waiting_hours     SMALLINT UNSIGNED NOT NULL,
    updated_at        DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_condition_port (port_id),
    CONSTRAINT fk_conditions_port FOREIGN KEY (port_id) REFERENCES ports (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- procurement_requests: what the user submitted on "New Analysis"
-- ------------------------------------------------------------
CREATE TABLE procurement_requests (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id              INT UNSIGNED NOT NULL,
    origin_port_id       INT UNSIGNED NOT NULL,
    destination_port_id  INT UNSIGNED NOT NULL,
    cargo_type           ENUM('Coal','Iron Ore','Limestone','Other Bulk Cargo') NOT NULL,
    cargo_quantity       DECIMAL(12,2) NOT NULL,
    contract_duration    ENUM('Spot','Short Term','Medium Term') NOT NULL,
    preferred_vessel     VARCHAR(30) NOT NULL DEFAULT 'Any',
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_requests_user (user_id),
    KEY idx_requests_created (created_at),
    CONSTRAINT fk_requests_user   FOREIGN KEY (user_id)             REFERENCES users (id),
    CONSTRAINT fk_requests_origin FOREIGN KEY (origin_port_id)      REFERENCES ports (id),
    CONSTRAINT fk_requests_dest   FOREIGN KEY (destination_port_id) REFERENCES ports (id)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- recommendations: the rule-based result stored for each request.
-- risk_reasons / operational_notes hold '|' separated text lines.
-- recommended_vessel is NULL when no compatible vessel was found.
-- ------------------------------------------------------------
CREATE TABLE recommendations (
    id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    request_id            INT UNSIGNED NOT NULL,
    recommended_vessel    VARCHAR(30) NULL,
    estimated_rate        DECIMAL(10,2) NULL,
    estimated_cost        DECIMAL(16,2) NULL,
    risk_level            ENUM('Low','Medium','High') NOT NULL,
    market_guidance       VARCHAR(40) NOT NULL,
    recommendation_text   TEXT NOT NULL,
    risk_reasons          TEXT NULL,
    operational_notes     TEXT NULL,
    created_at            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reco_request (request_id),
    KEY idx_reco_risk (risk_level),
    KEY idx_reco_vessel (recommended_vessel),
    CONSTRAINT fk_reco_request FOREIGN KEY (request_id) REFERENCES procurement_requests (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- charter_requests: operational commercial charter inquiries
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS charter_requests (
    id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id              INT UNSIGNED NOT NULL,
    origin_port_id       INT UNSIGNED NOT NULL,
    destination_port_id  INT UNSIGNED NOT NULL,
    cargo_type           ENUM('Coal','Iron Ore','Limestone','Other Bulk Cargo') NOT NULL,
    cargo_quantity       DECIMAL(12,2) NOT NULL,
    preferred_vessel     VARCHAR(30) NOT NULL DEFAULT 'Any',
    departure_period     VARCHAR(50) NOT NULL,
    contract_type        ENUM('Spot','Short Term','Medium Term') NOT NULL DEFAULT 'Spot',
    voyages_count        INT UNSIGNED NOT NULL DEFAULT 1,
    target_rate          DECIMAL(10,2) NULL,
    remarks              TEXT NULL,
    status               ENUM('Pending Review','Under Evaluation','Quoted','Approved','Declined') NOT NULL DEFAULT 'Pending Review',
    analysis_id          INT UNSIGNED NULL,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_charter_user (user_id),
    KEY idx_charter_created (created_at),
    CONSTRAINT fk_charter_user   FOREIGN KEY (user_id)             REFERENCES users (id),
    CONSTRAINT fk_charter_origin FOREIGN KEY (origin_port_id)      REFERENCES ports (id),
    CONSTRAINT fk_charter_dest   FOREIGN KEY (destination_port_id) REFERENCES ports (id)
) ENGINE=InnoDB;
