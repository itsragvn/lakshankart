<?php
/**
 * Customer Forgot Password Page
 */

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['forgot_password'])) {
    $email = sanitize($_POST['email'] ?? '');
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please provide a valid registered email address.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, name FROM users WHERE email = ? AND status = 1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            // Generate simulated reset token
            $token = bin2hex(random_bytes(24));
            $expires = date('Y-m-d H:i:s', time() + 3600);
            $pdo->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?")->execute([$token, $expires, $user['id']]);
            $message = "A password reset link has been dispatched to your email ({$email}). Please follow the instructions to set a new password.";
        } else {
            $error = 'We could not find an account associated with that email.';
        }
    }
}

$pageTitle = "Reset Password";
require_once __DIR__ . '/includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                <div class="text-center mb-4">
                    <i class="bi bi-key text-danger display-4"></i>
                    <h3 class="fw-bold text-dark mt-2 mb-1">Forgot Password</h3>
                    <p class="text-muted small">Enter your email and we'll send you a link to reset your account password.</p>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-success shadow-sm small">
                        <i class="bi bi-check-circle-fill me-2"></i> <?= htmlspecialchars($message) ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="alert alert-danger shadow-sm small">
                        <i class="bi bi-exclamation-circle-fill me-2"></i> <?= htmlspecialchars($error) ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <?= getCsrfInput() ?>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email Address</label>
                        <input type="email" name="email" class="form-control" required placeholder="name@example.com">
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" name="forgot_password" class="btn btn-lakshan-primary py-2 fw-bold">Send Reset Link</button>
                    </div>
                </form>

                <div class="mt-4 pt-3 text-center border-top small">
                    <a href="<?= BASE_URL ?>login.php" class="fw-bold text-danger text-decoration-none">&larr; Return to Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
