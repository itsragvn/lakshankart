<?php
/**
 * Authentication Guards & Session Management
 * Lakshan Kart
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

// Customer Auth Helpers
function isLoggedIn(): bool {
    return !empty($_SESSION['user_id']) && is_numeric($_SESSION['user_id']);
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, name, email, phone, status, created_at FROM users WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function requireLogin(string $redirectUrl = 'login.php'): void {
    if (!isLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? 'account.php';
        setFlash('warning', 'Please login or register to access your account.');
        header('Location: ' . BASE_URL . $redirectUrl);
        exit;
    }
}

// Admin Auth Helpers
function isAdminLoggedIn(): bool {
    return !empty($_SESSION['admin_id']) && is_numeric($_SESSION['admin_id']);
}

function getCurrentAdmin(): ?array {
    if (!isAdminLoggedIn()) {
        return null;
    }
    static $admin = null;
    if ($admin === null) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, name, email, role, status, last_login FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([$_SESSION['admin_id']]);
        $admin = $stmt->fetch() ?: null;
    }
    return $admin;
}

function requireAdminLogin(): void {
    if (!isAdminLoggedIn()) {
        setFlash('danger', 'Access denied. Please log in to the administrator portal.');
        header('Location: ' . ADMIN_URL . 'login.php');
        exit;
    }
}
