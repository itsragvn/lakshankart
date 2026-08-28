<?php
/**
 * Customer Logout Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_email']);

setFlash('info', 'You have been logged out successfully.');
header('Location: ' . BASE_URL . 'login.php');
exit;
