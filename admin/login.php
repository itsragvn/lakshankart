<?php
/**
 * Admin Secure Login
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';

if (isAdminLoggedIn()) {
    header('Location: ' . ADMIN_URL);
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid security token.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please provide both admin email and password.';
        } else {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? AND status = 1 LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_email'] = $admin['email'];
                $_SESSION['admin_role'] = $admin['role'];

                // Update last login
                $pdo->prepare("UPDATE admins SET last_login = NOW() WHERE id = ?")->execute([$admin['id']]);

                setFlash('success', "Welcome back, {$admin['name']}!");
                header('Location: ' . ADMIN_URL);
                exit;
            } else {
                $error = 'Invalid administrator credentials.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Lakshan Kart</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #0d1b2a 0%, #1b2a4a 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 440px;
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.3);
            overflow: hidden;
        }
        .login-header {
            background: #851226;
            color: #ffffff;
            padding: 30px 24px;
            text-align: center;
        }
    </style>
</head>
<body>

<div class="login-card m-3">
    <div class="login-header">
        <div class="mb-2"><i class="bi bi-shield-lock-fill display-5 text-warning"></i></div>
        <h4 class="fw-bold mb-0">LAKSHAN KART</h4>
        <div class="small opacity-75 letter-spacing-1">ADMINISTRATION ACCESS</div>
    </div>

    <div class="p-4 p-md-5">
        <?= displayFlash() ?>

        <?php if ($error): ?>
            <div class="alert alert-danger small shadow-sm">
                <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <?= getCsrfInput() ?>
            <div class="mb-3">
                <label class="form-label small fw-bold">Admin Email</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                    <input type="email" name="email" class="form-control" required placeholder="admin@lakshankart.com" value="<?= htmlspecialchars($_POST['email'] ?? 'admin@lakshankart.com') ?>">
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-bold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light"><i class="bi bi-key"></i></span>
                    <input type="password" name="password" class="form-control" required placeholder="••••••••" value="admin123">
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" name="admin_login" class="btn text-white py-2 fw-bold" style="background: #851226;">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Dashboard
                </button>
            </div>
        </form>

        <div class="mt-4 text-center small text-muted">
            Default credentials: <code>admin@lakshankart.com</code> / <code>admin123</code>
        </div>
    </div>
</div>

</body>
</html>
