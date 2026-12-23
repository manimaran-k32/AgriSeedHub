<?php
$page_title = "Forgot Password";
require_once '../includes/config.php';
require_once '../includes/functions.php';

$email = '';
$message = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);

    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Please enter a valid email address.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT id FROM farmers WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->rowCount() > 0) {
                $message = "A password reset link has been sent to " . htmlspecialchars($email) . " (Demo: In a production environment, this will mail a secure reset token).";
            } else {
                $errors[] = "No account found with that email address.";
            }
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}

include_once '../includes/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-5 col-lg-4">
        <div class="card card-custom">
            <div class="card-header text-center py-4 bg-primary text-white" style="background: var(--primary) !important;">
                <h4 class="mb-0 text-white"><i class="fa-solid fa-key me-2 text-warning"></i>Reset Password</h4>
                <p class="small mb-0 text-white-50 mt-1">Get verification link for your account</p>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <span class="small"><?php echo htmlspecialchars($errors[0]); ?></span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($message)): ?>
                    <div class="alert alert-success" role="alert">
                        <span class="small"><?php echo htmlspecialchars($message); ?></span>
                    </div>
                    <div class="text-center mt-3">
                        <a href="login.php" class="btn btn-primary-custom btn-sm">Return to Login</a>
                    </div>
                <?php else: ?>
                    <form action="forgot.php" method="POST" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="email" class="form-label">Registered Email</label>
                            <input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>" required>
                            <div class="invalid-feedback">Please enter your email.</div>
                        </div>
                        <button type="submit" class="btn btn-primary-custom w-100 py-2 mt-2">
                            <i class="fa-solid fa-paper-plane me-2"></i>Send Reset Link
                        </button>
                    </form>
                    <div class="text-center mt-3">
                        <a href="login.php" class="text-success text-decoration-none small fw-semibold">Back to Login</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
