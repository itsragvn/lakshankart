<?php
/**
 * Admin Logout
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['admin_id']);
unset($_SESSION['admin_name']);
unset($_SESSION['admin_email']);
unset($_SESSION['admin_role']);

setFlash('info', 'Logged out from administrator portal.');
header('Location: ' . ADMIN_URL . 'login.php');
exit;
