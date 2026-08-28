<?php
/**
 * Global Constants & Configurations
 * Lakshan Kart
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_only_cookies', '1');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        ini_set('session.cookie_secure', '1');
    }
    session_start();
}

// Ensure session cart ID exists
if (empty($_SESSION['cart_session_id'])) {
    $_SESSION['cart_session_id'] = bin2hex(random_bytes(16));
}

// Base Directory & URL resolution
define('ROOT_PATH', dirname(__DIR__));
define('UPLOADS_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');

// Calculate dynamic base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptName = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

// Detect base folder
$baseFolder = trim($scriptName, '/');
if (str_contains($baseFolder, 'admin')) {
    $baseFolder = substr($baseFolder, 0, (int)strpos($baseFolder, 'admin'));
}
if (str_contains($baseFolder, 'ajax')) {
    $baseFolder = substr($baseFolder, 0, (int)strpos($baseFolder, 'ajax'));
}
$baseFolder = trim($baseFolder, '/');

$baseUrl = $protocol . $host . ($baseFolder !== '' ? '/' . $baseFolder : '') . '/';
define('BASE_URL', $baseUrl);
define('ADMIN_URL', BASE_URL . 'admin/');
define('UPLOADS_URL', BASE_URL . 'uploads/');
define('ASSETS_URL', BASE_URL . 'assets/');

// Brand Defaults
define('APP_NAME', 'Lakshan Kart');
define('APP_TAGLINE', 'Premium Lifestyle, Apparel & Pure Essentials');
define('CURRENCY_SYMBOL', '₹');
define('CURRENCY_CODE', 'INR');
define('ORDER_PREFIX', 'LK');
define('DEFAULT_PAGE_LIMIT', 12);
