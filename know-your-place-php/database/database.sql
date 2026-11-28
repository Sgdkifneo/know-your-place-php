-- Know Your Place Parking - MySQL database
-- setup.php runs this file for you. You can also import it by hand in phpMyAdmin.

CREATE DATABASE IF NOT EXISTS kypp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kypp;

-- One row per parking place (University of the Visayas, a mall, ...)
CREATE TABLE IF NOT EXISTS establishments (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(80) NOT NULL UNIQUE,
    available  INT UNSIGNED NOT NULL DEFAULT 0,
    occupied   INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Everyone who can log in. role is 'user' or 'admin' (company admin).
-- A company admin is linked to the one establishment they manage.
CREATE TABLE IF NOT EXISTS users (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(40) NOT NULL UNIQUE,
    password_hash    VARCHAR(255) NOT NULL,
    role             ENUM('user', 'admin') NOT NULL,
    establishment_id INT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (establishment_id) REFERENCES establishments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- History of every "SAVE UPDATE" press
CREATE TABLE IF NOT EXISTS parking_updates (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    establishment_id INT NOT NULL,
    available        INT UNSIGNED NOT NULL,
    occupied         INT UNSIGNED NOT NULL,
    updated_by       INT NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (establishment_id) REFERENCES establishments(id) ON DELETE CASCADE,
    FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Starter data. University of the Visayas matches your prototype (20 available, 0 occupied).
-- The other two are samples so search has more than one result; delete them freely.
INSERT IGNORE INTO establishments (name, available, occupied) VALUES
    ('University of the Visayas', 20, 0),
    ('Sample Mall Parking', 120, 80),
    ('Sample City Hall Parking', 35, 15);
