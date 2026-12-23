<?php
$page_title = "Admin Login";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['admin_id'])) {
    redirect('index.php');
}

$username = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];

    if (empty($username)) $errors[] = "Username is required.";
    if (empty($password)) $errors[] = "Password is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password'])) {
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_username'] = $admin['username'];
                $_SESSION['admin_name'] = $admin['full_name'];

                flash('success', 'Admin login successful. Welcome to Control Center.', 'alert-success');
                redirect('index.php');
            } else {
                // Diagnostic check to see if database admin table has rows
                $count = $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();
                if ($count == 0) {
                    $errors[] = "The 'admin' table is empty. Please run <a href='../verify_setup.php?repair=1' class='alert-link'>verify_setup.php</a> to create the default admin.";
                } else {
                    $errors[] = "Incorrect username or password.";
                }
            }
        } catch (PDOException $e) {
            $errors[] = "Database Connection / Query Error: " . $e->getMessage() . ". Please ensure you have imported the SQL file in phpMyAdmin.";
        }
    }
}

include_once '../includes/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-5 col-lg-4">
        <div class="card card-custom">
            <div class="card-header text-center py-4 bg-dark text-white" style="background: var(--dark) !important;">
                <h4 class="mb-0 text-white"><i class="fa-solid fa-user-shield me-2 text-warning"></i>Admin Portal</h4>
                <p class="small mb-0 text-white-50 mt-1">Authorized System Management Only</p>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <span class="small"><?php echo htmlspecialchars($errors[0]); ?></span>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                <?php endif; ?>

                <form action="login.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="username" class="form-label">Admin Username</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-user text-success"></i></span>
                            <input type="text" class="form-control" name="username" id="username" value="<?php echo htmlspecialchars($username); ?>" required>
                        </div>
                        <div class="invalid-feedback">Username is required.</div>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Secret Password</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-success"></i></span>
                            <input type="password" class="form-control" name="password" id="password" required>
                        </div>
                        <div class="invalid-feedback">Password is required.</div>
                    </div>
                    <div class="alert alert-light border small text-muted text-center" role="alert">
                        Demo Username: <strong>admin</strong><br>
                        Demo Password: <strong>admin123</strong>
                    </div>
                    <button type="submit" class="btn btn-primary-custom w-100 py-2">
                        <i class="fa-solid fa-shield-halved me-2"></i>Authenticate
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
