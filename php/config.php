<?php
/**
 * Mama Njeri Kitchen - configuration
 * Default values match a fresh XAMPP install (user "root", empty password).
 */
define('DB_HOST', 'localhost');
define('DB_PORT', '3306');
define('DB_NAME', 'restaurant_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Login for the staff page php/admin.php - CHANGE THESE before going live.
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'savanna2026');

// Opening hours (24h "H:i"), key = day of week (0 = Sunday ... 6 = Saturday)
const OPENING_HOURS = [
    0 => ['12:00', '21:00'],
    1 => ['10:00', '22:00'],
    2 => ['10:00', '22:00'],
    3 => ['10:00', '22:00'],
    4 => ['10:00', '22:00'],
    5 => ['10:00', '23:00'],
    6 => ['10:00', '23:00'],
];
const LAST_BOOKING_BEFORE_CLOSE = 60; // minutes
const MAX_GUESTS = 20;
const MAX_DAYS_AHEAD = 90;

date_default_timezone_set('Africa/Nairobi');
