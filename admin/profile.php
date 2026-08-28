<?php
/**
 * Admin Profile & Password Update
 */

declare(strict_types=1);

$adminTitle = "Admin Profile";
require_once __DIR__ . '/includes/admin_header.php';

$pdo = getDBConnection();
$adminId = (int)$_SESSION['admin_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $currentPass = $_POST['current_password'] ?? '';
    $newPass = $_POST['new_password'] ?? '';

    $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE id = ?");
    $stmt->execute([$adminId]);
    $existingHash = $stmt->fetchColumn();

    if (!empty($newPass)) {
        if (empty($currentPass) || !password_verify($currentPass, $existingHash)) {
            setFlash('danger', 'Current password incorrect. Unable to update password.');
        } else {
            $newHash = password_hash($newPass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE admins SET name = ?, email = ?, password_hash = ? WHERE id = ?");
            $stmt->execute([$name, $email, $newHash, $adminId]);
            $_SESSION['admin_name'] = $name;
            $_SESSION['admin_email'] = $email;
            setFlash('success', 'Profile and password updated successfully!');
        }
    } else {
        $stmt = $pdo->prepare("UPDATE admins SET name = ?, email = ? WHERE id = ?");
        $stmt->execute([$name, $email, $adminId]);
        $_SESSION['admin_name'] = $name;
        $_SESSION['admin_email'] = $email;
        setFlash('success', 'Profile information updated.');
    }

    header('Location: ' . ADMIN_URL . 'profile.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
$stmt->execute([$adminId]);
$adminData = $stmt->fetch();
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="admin-card">
            <div class="admin-card-header">
                <h5 class="admin-card-title"><i class="bi bi-person-gear me-2 text-danger"></i> Administrator Settings</h5>
            </div>
            <div class="admin-card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Admin Name</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($adminData['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Email Address</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($adminData['email']) ?>" required>
                        </div>
                        <div class="col-12"><hr></div>
                        <h6 class="fw-bold mb-2">Change Password</h6>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Current Password</label>
                            <input type="password" name="current_password" class="form-control" placeholder="Required only if changing password">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">New Password</label>
                            <input type="password" name="new_password" class="form-control" placeholder="Min 6 characters">
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" name="update_profile" class="btn btn-lakshan-primary px-4">Save Profile Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/admin_footer.php'; ?>
