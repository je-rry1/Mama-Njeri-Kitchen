-- =========================================================
-- Mama Njeri Kitchen restaurant database
-- Import in phpMyAdmin (http://localhost/phpmyadmin) > Import,
-- or run:  mysql -u root < restaurant_db.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS restaurant_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_db;

-- Table reservations: one row per table booking
CREATE TABLE IF NOT EXISTS reservations (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference        VARCHAR(20)  NOT NULL UNIQUE,
    full_name        VARCHAR(60)  NOT NULL,
    email            VARCHAR(120) NOT NULL,
    phone            VARCHAR(15)  NOT NULL,
    guests           TINYINT UNSIGNED NOT NULL,
    reservation_date DATE         NOT NULL,
    reservation_time TIME         NOT NULL,
    occasion         VARCHAR(40)  NULL,
    special_requests VARCHAR(500) NULL,
    status           ENUM('Pending','Confirmed','Cancelled','Completed') NOT NULL DEFAULT 'Pending',
    created_at       TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_date (reservation_date),
    INDEX idx_email (email),
    CONSTRAINT chk_guests CHECK (guests BETWEEN 1 AND 20)
) ENGINE=InnoDB;

-- Table contact_messages: messages sent through the contact form
CREATE TABLE IF NOT EXISTS contact_messages (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(60)   NOT NULL,
    email      VARCHAR(120)  NOT NULL,
    subject    VARCHAR(150)  NOT NULL,
    message    VARCHAR(1000) NOT NULL,
    created_at TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Sample data so the staff page is not empty on first run
INSERT INTO reservations (reference, full_name, email, phone, guests, reservation_date, reservation_time, occasion, special_requests, status) VALUES
('SG-SAMPLE-001', 'Grace Mwangi',  'grace@example.com', '0712345678', 4, CURDATE() + INTERVAL 1 DAY, '19:00:00', 'Birthday', 'Window seat please', 'Confirmed'),
('SG-SAMPLE-002', 'Brian Ochieng', 'brian@example.com', '0722123456', 2, CURDATE() + INTERVAL 2 DAY, '13:30:00', NULL, NULL, 'Pending');

INSERT INTO contact_messages (name, email, subject, message) VALUES
('Amina Njeri', 'amina@example.com', 'Catering enquiry', 'Hello, do you cater for a wedding of 150 guests in Karen?');
