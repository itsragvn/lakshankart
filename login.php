<?php
/**
 * Lakshan Kart - Customer Login
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'account.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!validateCsrfToken($csrf)) {
        $error = 'Invalid request security token.';
    } else {
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both your email address and password.';
        } else {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND status = 1 LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                // Login Success
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                // Associate current session cart with this user
                if (!empty($_SESSION['cart_session_id'])) {
                    $pdo->prepare("UPDATE cart SET user_id = ? WHERE session_id = ? AND user_id IS NULL")
                        ->execute([$user['id'], $_SESSION['cart_session_id']]);
                }

                setFlash('success', "Welcome back, {$user['name']}!");
                $redirect = $_SESSION['redirect_after_login'] ?? BASE_URL . 'account.php';
                unset($_SESSION['redirect_after_login']);
                header('Location: ' . $redirect);
                exit;
            } else {
                $error = 'Invalid email address or password.';
            }
        }
    }
}

$pageTitle = "Customer Login";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <div class="text-center mb-4">
                    <h3 class="fw-bold text-dark mb-1">Customer Login</h3>
                    <p class="text-muted small">Access your order history, saved addresses and wishlist.</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm small">
                        <i class="bi bi-exclamation-circle-fill me-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?= getCsrfInput() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="name@example.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label small fw-bold mb-0">Password</label>
                            <a href="<?= BASE_URL ?>forgot-password.php" class="small text-danger text-decoration-none">Forgot password?</a>
                        </div>
                        <input type="password" name="password" class="form-control mt-1" required placeholder="Enter your password">
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="login" class="btn btn-lakshan-primary py-2 fw-bold">Login to Account</button>
                    </div>
                </form>

                <div class="mt-4 pt-3 text-center border-top small">
                    <span class="text-muted">Don't have a Lakshan Kart account?</span>
                    <a href="<?= BASE_URL ?>register.php" class="fw-bold text-danger text-decoration-none ms-1">Create Account &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
