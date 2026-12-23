<?php
$page_title = "Farmer Login";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['farmer_id'])) {
    redirect('index.php');
}

$email = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];

    if (empty($email)) $errors[] = "Email is required.";
    if (empty($password)) $errors[] = "Password is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM farmers WHERE email = ?");
            $stmt->execute([$email]);
            $farmer = $stmt->fetch();

            if ($farmer) {
                if ($farmer['status'] === 'Suspended') {
                    $errors[] = "Your account has been suspended. Please contact the administrator.";
                } elseif (password_verify($password, $farmer['password'])) {
                    // Password verified, start session
                    $_SESSION['farmer_id'] = $farmer['id'];
                    $_SESSION['farmer_email'] = $farmer['email'];
                    $_SESSION['farmer_name'] = $farmer['first_name'] . ' ' . $farmer['last_name'];
                    
                    flash('success', 'Logged in successfully! Welcome back.', 'alert-success');
                    redirect('index.php');
                } else {
                    $errors[] = "Incorrect password.";
                }
            } else {
                $errors[] = "No account found with this email.";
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
                <h4 class="mb-0 text-white"><i class="fa-solid fa-right-to-bracket me-2 text-warning"></i>Farmer Login</h4>
                <p class="small mb-0 text-white-50 mt-1">Access your seed orders and tracking</p>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <ul class="mb-0 small">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-envelope text-success"></i></span>
                            <input type="email" class="form-control" name="email" id="email" value="<?php echo htmlspecialchars($email); ?>" required>
                        </div>
                        <div class="invalid-feedback">Please enter your email.</div>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <label for="password" class="form-label">Password</label>
                            <a href="forgot.php" class="small text-decoration-none text-success fw-semibold">Forgot?</a>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-success"></i></span>
                            <input type="password" class="form-control" name="password" id="password" required>
                        </div>
                        <div class="invalid-feedback">Please enter your password.</div>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-2 mt-2">
                        <i class="fa-solid fa-sign-in-alt me-2"></i>Login
                    </button>
                </form>
                
                <div class="text-center mt-3">
                    <p class="small text-muted">New here? <a href="register.php" class="text-success fw-bold text-decoration-none">Register Account</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
