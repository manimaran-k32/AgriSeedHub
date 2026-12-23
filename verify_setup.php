<?php
// Database verification and repair script
$page_title = "Database Connection & Setup Verifier";
require_once 'includes/config.php';
require_once 'includes/functions.php';

$db_status = "Not Connected";
$tables_status = [];
$errors = [];
$admin_recreated = false;

// 1. Check Connection
if (isset($pdo)) {
    $db_status = "Connected Successfully to Database 'seedhub'";
    
    // 2. Check Tables
    $required_tables = ['admin', 'farmers', 'seeds', 'orders', 'order_items', 'payments', 'deliveries', 'stock', 'reports'];
    try {
        $stmt = $pdo->query("SHOW TABLES");
        $existing_tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($required_tables as $table) {
            if (in_array($table, $existing_tables)) {
                $tables_status[$table] = "Exists";
            } else {
                $tables_status[$table] = "Missing";
                $errors[] = "Table '$table' is missing in the database.";
            }
        }
    } catch (PDOException $e) {
        $errors[] = "Error checking tables: " . $e->getMessage();
    }
} else {
    $errors[] = "Database connection failed. Check db details in includes/config.php.";
}

// 3. Handle Auto Repair / Recreate Admin User
if (isset($_GET['repair']) && empty($errors)) {
    try {
        // Generate a fresh hash for 'admin123'
        $new_hash = password_hash('admin123', PASSWORD_BCRYPT);
        
        // Remove existing admin if any
        $pdo->exec("DELETE FROM admin WHERE username = 'admin'");
        
        // Insert fresh admin
        $stmt = $pdo->prepare("INSERT INTO admin (username, password, email, full_name) VALUES ('admin', ?, 'admin@seedhub.com', 'System Administrator')");
        $stmt->execute([$new_hash]);
        
        $admin_recreated = true;
    } catch (PDOException $e) {
        $errors[] = "Failed to repair admin account: " . $e->getMessage();
    }
}

include_once 'includes/header.php';
?>

<div class="row justify-content-center my-5">
    <div class="col-md-8">
        <div class="card card-custom">
            <div class="card-header bg-success text-white py-3">
                <h4 class="mb-0 text-white"><i class="fa-solid fa-circle-check me-2"></i>Database Setup Verifier</h4>
            </div>
            <div class="card-body p-4">
                <h5>Status Summary</h5>
                <hr>
                
                <div class="mb-3">
                    <strong>Database Connection:</strong> 
                    <span class="badge bg-<?php echo ($db_status !== 'Not Connected') ? 'success' : 'danger'; ?> fs-6">
                        <?php echo $db_status; ?>
                    </span>
                </div>

                <h5 class="mt-4">Tables Status Check</h5>
                <ul class="list-group mb-4">
                    <?php foreach ($tables_status as $table => $status): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <?php echo $table; ?>
                            <span class="badge bg-<?php echo ($status === 'Exists') ? 'success' : 'danger'; ?>">
                                <?php echo $status; ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <h6 class="alert-heading fw-bold">Errors Found:</h6>
                        <ul class="mb-0">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($admin_recreated): ?>
                    <div class="alert alert-success" role="alert">
                        <i class="fa-solid fa-check-circle me-1"></i> Admin account successfully recreated/repaired!
                        <br>Username: <strong>admin</strong>
                        <br>Password: <strong>admin123</strong>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between mt-4">
                    <a href="verify_setup.php?repair=1" class="btn btn-warning fw-bold"><i class="fa-solid fa-wrench me-2"></i>Repair / Recreate Admin Account</a>
                    <a href="admin/login.php" class="btn btn-primary-custom"><i class="fa-solid fa-right-to-bracket me-2"></i>Go to Admin Login</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_once 'includes/footer.php'; ?>
