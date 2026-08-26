<?php
/**
 * SwiftRoute — application configuration
 *
 * Copy this file as-is. Update database credentials for your local
 * MySQL/MariaDB instance (XAMPP defaults are already set).
 */

define('APP_NAME', 'SwiftRoute');
define('APP_TAGLINE', 'Delivery Management System');

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'delivery_management');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') === false ? '' : (string) getenv('DB_PASS'));
define('DB_CHARSET', 'utf8mb4');

/**
 * EmailJS credentials
 * ---------------------------------------------------------
 * Replace the four placeholders below with values from
 * https://dashboard.emailjs.com  (Account → API Keys,
 * Email Services, Email Templates).
 *
 * Confirmation template variables:
 *   to_email, to_name, tracking_id, recipient_name,
 *   delivery_location, requested_date, package_desc, from_name
 *
 * Status-update template variables:
 *   to_email, to_name, tracking_id, status_label, location,
 *   recipient_name, from_name
 */
define('EMAILJS_PUBLIC_KEY', 'YOUR_EMAILJS_PUBLIC_KEY');
define('EMAILJS_SERVICE_ID', 'YOUR_EMAILJS_SERVICE_ID');
define('EMAILJS_TEMPLATE_CONFIRMATION', 'YOUR_EMAILJS_TEMPLATE_ID_CONFIRMATION');
define('EMAILJS_TEMPLATE_STATUS', 'YOUR_EMAILJS_TEMPLATE_ID_STATUS');

define('DEFAULT_ADMIN_USER', 'admin');
define('DEFAULT_ADMIN_PASS', 'admin123');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('Africa/Accra');
