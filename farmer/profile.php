<?php
$page_title = "Farmer Profile";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login check
check_farmer();

$farmer_id = $_SESSION['farmer_id'];
$errors = [];
$success_msg = '';

// Handle Profile Details Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);

    if (empty($first_name)) $errors[] = "First name is required.";
    if (empty($last_name)) $errors[] = "Last name is required.";
    if (empty($phone) || strlen($phone) < 10) $errors[] = "A valid phone number is required.";
    if (empty($address)) $errors[] = "Address is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE farmers SET first_name = ?, last_name = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([$first_name, $last_name, $phone, $address, $farmer_id]);
            
            $_SESSION['farmer_name'] = $first_name . ' ' . $last_name;
            $success_msg = "Profile updated successfully!";
        } catch (PDOException $e) {
            $errors[] = "Update failed: " . $e->getMessage();
        }
    }
}

// Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $errors[] = "All password fields are required.";
    } elseif ($new_password !== $confirm_password) {
        $errors[] = "New password and confirmation do not match.";
    } elseif (strlen($new_password) < 6) {
        $errors[] = "New password must be at least 6 characters long.";
    } else {
        // Fetch current password hash
        try {
            $stmt = $pdo->prepare("SELECT password FROM farmers WHERE id = ?");
            $stmt->execute([$farmer_id]);
            $hash = $stmt->fetch()['password'];

            if (password_verify($current_password, $hash)) {
                $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE farmers SET password = ? WHERE id = ?");
                $stmt->execute([$new_hash, $farmer_id]);
                $success_msg = "Password updated successfully!";
            } else {
                $errors[] = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $errors[] = "Password update failed: " . $e->getMessage();
        }
    }
}

// Fetch Current Profile Data
try {
    $stmt = $pdo->prepare("SELECT * FROM farmers WHERE id = ?");
    $stmt->execute([$farmer_id]);
    $farmer = $stmt->fetch();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

include_once '../includes/header.php';
?>

<h2 class="mb-4 text-primary"><i class="fa-solid fa-user-gear me-2"></i>My Profile</h2>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
            <?php endforeach; ?>
        </ul>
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
    <!-- Profile Info Form -->
    <div class="col-lg-7">
        <div class="card card-custom">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fa-solid fa-address-card me-2 text-warning"></i>Update Details</h5>
            </div>
            <div class="card-body p-4">
                <form action="profile.php" method="POST" class="needs-validation" novalidate>
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" id="first_name" value="<?php echo htmlspecialchars($farmer['first_name']); ?>" required>
                            <div class="invalid-feedback">First name is required.</div>
                        </div>
                        <div class="col-sm-6">
                            <label for="last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" id="last_name" value="<?php echo htmlspecialchars($farmer['last_name']); ?>" required>
                            <div class="invalid-feedback">Last name is required.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Email Address (Read-only)</label>
                            <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($farmer['email']); ?>" readonly>
                        </div>
                        <div class="col-12">
                            <label for="phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" id="phone" value="<?php echo htmlspecialchars($farmer['phone']); ?>" required>
                            <div class="invalid-feedback">A valid phone number is required.</div>
                        </div>
                        <div class="col-12">
                            <label for="address" class="form-label">Delivery Address</label>
                            <textarea class="form-control" name="address" id="address" rows="4" required><?php echo htmlspecialchars($farmer['address']); ?></textarea>
                            <div class="invalid-feedback">Address is required.</div>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" name="update_profile" class="btn btn-primary-custom">
                                <i class="fa-solid fa-floppy-disk me-2"></i>Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Password Change Form -->
    <div class="col-lg-5">
        <div class="card card-custom">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="fa-solid fa-lock-open me-2 text-warning"></i>Change Password</h5>
            </div>
            <div class="card-body p-4">
                <form action="profile.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="current_password" class="form-label">Current Password</label>
                        <input type="password" class="form-control" name="current_password" id="current_password" required>
                        <div class="invalid-feedback">Please type your current password.</div>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">New Password</label>
                        <input type="password" class="form-control" name="new_password" id="new_password" minlength="6" required>
                        <div class="invalid-feedback">New password must be at least 6 characters.</div>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">Confirm New Password</label>
                        <input type="password" class="form-control" name="confirm_password" id="confirm_password" minlength="6" required>
                        <div class="invalid-feedback">Please match the new password.</div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-secondary-custom w-100 py-2 mt-3">
                        <i class="fa-solid fa-key me-2"></i>Update Password
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
