<?php
$page_title = "System Settings";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login
check_admin();

$admin_id = $_SESSION['admin_id'];
$errors = [];
$success_msg = '';

// Handle Settings / Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $username = sanitize($_POST['username']);

    if (empty($full_name) || empty($email) || empty($username)) {
        $errors[] = "All primary profile fields are required.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE admin SET full_name = ?, email = ?, username = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $username, $admin_id]);
            
            // Sync session
            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_name'] = $full_name;
            
            $success_msg = "Admin configuration settings updated successfully!";
        } catch (PDOException $e) {
            $errors[] = "Failed to update configuration: " . $e->getMessage();
        }
    }
}

// Handle Admin Secret Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $curr_pass = $_POST['current_password'];
    $new_pass = $_POST['new_password'];
    $conf_pass = $_POST['confirm_password'];

    if (empty($curr_pass) || empty($new_pass) || empty($conf_pass)) {
        $errors[] = "All password fields are required.";
    } elseif ($new_pass !== $conf_pass) {
        $errors[] = "Passwords do not match.";
    } elseif (strlen($new_pass) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT password FROM admin WHERE id = ?");
            $stmt->execute([$admin_id]);
            $hash = $stmt->fetchColumn();

            if (password_verify($curr_pass, $hash)) {
                $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
                $stmt->execute([$new_hash, $admin_id]);
                $success_msg = "Password reset successfully!";
            } else {
                $errors[] = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Password change failed: " . $e->getMessage();
        }
    }
}

// Fetch Admin Info
try {
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$admin_id]);
    $admin = $stmt->fetch();
} catch (PDOException $e) {
    die($e->getMessage());
}

include_once '../includes/header.php';
?>

<h2 class="mb-4 text-primary"><i class="fa-solid fa-sliders me-2"></i>System Configuration Settings</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($errors[0]); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if (!empty($success_msg)): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <?php echo htmlspecialchars($success_msg); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Admin Info / Configurations settings -->
    <div class="col-lg-7">
        <div class="card card-custom h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fa-solid fa-user-gear text-warning me-2"></i>Admin Core Profile</h5>
            </div>
            <div class="card-body p-4">
                <form action="settings.php" method="POST" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="username" class="form-label">Admin Username</label>
                            <input type="text" class="form-control" name="username" id="username" value="<?php echo htmlspecialchars($admin['username']); ?>" required>
                            <div class="invalid-feedback">Username is required.</div>
                        </div>
                        <div class="col-sm-6">
                            <label for="full_name" class="form-label">Full Display Name</label>
                            <input type="text" class="form-control" name="full_name" id="full_name" value="<?php echo htmlspecialchars($admin['full_name']); ?>" required>
                            <div class="invalid-feedback">Display name is required.</div>
                        </div>
                        <div class="col-12">
                            <label for="email" class="form-label">Admin Email Address</label>
                            <input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars($admin['email']); ?>" required>
                            <div class="invalid-feedback">Please enter a valid email.</div>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" name="update_settings" class="btn btn-primary-custom">
                                <i class="fa-solid fa-circle-check me-2"></i>Save Admin Settings
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Security Panel password change -->
    <div class="col-lg-5">
        <div class="card card-custom h-100">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fa-solid fa-shield-halved text-warning me-2"></i>Security Credentials</h5>
            </div>
            <div class="card-body p-4">
                <form action="settings.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" name="current_password" id="current_password" required>
                        <div class="invalid-feedback">Required field.</div>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" name="new_password" id="new_password" minlength="6" required>
                        <div class="invalid-feedback">Password must be at least 6 characters.</div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" id="confirm_password" minlength="6" required>
                        <div class="invalid-feedback">Match password field.</div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-secondary-custom w-100 py-2 mt-3">
                        <i class="fa-solid fa-key me-2"></i>Change Admin Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
