<?php
$page_title = "Manage Farmers";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login check
check_admin();

$errors = [];
$success_msg = '';

// Handle Add Farmer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_farmer'])) {
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $password = $_POST['password'];

    if (empty($first_name) || empty($last_name) || empty($email) || empty($phone) || empty($address) || empty($password)) {
        $errors[] = "All fields are required.";
    }

    // Check email unique
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id FROM farmers WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->rowCount() > 0) {
            $errors[] = "Email is already registered.";
        }
    }

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        try {
            $stmt = $pdo->prepare("INSERT INTO farmers (first_name, last_name, email, password, phone, address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$first_name, $last_name, $email, $hashed_password, $phone, $address]);
            flash('success', 'Farmer registered successfully.', 'alert-success');
            redirect('manage_farmers.php');
        } catch (PDOException $e) {
            $errors[] = "Error adding farmer: " . $e->getMessage();
        }
    }
}

// Handle Edit Farmer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_farmer'])) {
    $id = intval($_POST['farmer_id']);
    $first_name = sanitize($_POST['first_name']);
    $last_name = sanitize($_POST['last_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $status = sanitize($_POST['status']);

    if (empty($first_name) || empty($last_name) || empty($phone) || empty($address)) {
        $errors[] = "All fields except password are required for updating.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE farmers SET first_name = ?, last_name = ?, phone = ?, address = ?, status = ? WHERE id = ?");
            $stmt->execute([$first_name, $last_name, $phone, $address, $status, $id]);
            
            // Update password if typed in edit modal
            if (!empty($_POST['password'])) {
                $hashed_password = password_hash($_POST['password'], PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("UPDATE farmers SET password = ? WHERE id = ?");
                $stmt->execute([$hashed_password, $id]);
            }
            
            flash('success', 'Farmer details updated successfully.', 'alert-success');
            redirect('manage_farmers.php');
        } catch (PDOException $e) {
            $errors[] = "Error updating farmer: " . $e->getMessage();
        }
    }
}

// Handle Delete Farmer
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM farmers WHERE id = ?");
        $stmt->execute([$id]);
        flash('success', 'Farmer account deleted successfully.', 'alert-success');
        redirect('manage_farmers.php');
    } catch (PDOException $e) {
        $errors[] = "Error deleting farmer: " . $e->getMessage();
    }
}

// Fetch all farmers
try {
    $farmers = $pdo->query("SELECT * FROM farmers ORDER BY created_at DESC")->fetchAll();
} catch (PDOException $e) {
    die($e->getMessage());
}

include_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-users me-2"></i>Farmers Management</h2>
        <p class="text-muted">Register, edit profiles, and regulate active farmers list</p>
    </div>
    <div class="col-sm-6 text-sm-end">
        <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addFarmerModal">
            <i class="fa-solid fa-user-plus me-2"></i>Register New Farmer
        </button>
    </div>
</div>

<?php echo flash('success'); ?>
<?php echo flash('error'); ?>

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

<!-- Farmers DataTable -->
<div class="card card-custom">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table id="farmersTable" class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Address</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($farmers as $f): ?>
                        <tr>
                            <td>#F-<?php echo $f['id']; ?></td>
                            <td class="fw-semibold"><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></td>
                            <td><?php echo htmlspecialchars($f['email']); ?></td>
                            <td><?php echo htmlspecialchars($f['phone']); ?></td>
                            <td><span class="small text-muted"><?php echo htmlspecialchars(substr($f['address'], 0, 50)) . (strlen($f['address']) > 50 ? '...' : ''); ?></span></td>
                            <td>
                                <?php if ($f['status'] === 'Active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger">Suspended</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#editFarmerModal<?php echo $f['id']; ?>">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </button>
                                <a href="manage_farmers.php?delete=<?php echo $f['id']; ?>" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to delete this farmer? All their orders and history will be lost.')">
                                    <i class="fa-solid fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Farmer Modals (Declared outside table structure to ensure modal works with DataTables) -->
<?php foreach ($farmers as $f): ?>
    <div class="modal fade" id="editFarmerModal<?php echo $f['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                    <h5 class="modal-title text-white"><i class="fa-solid fa-user-pen me-2 text-warning"></i>Edit Farmer Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="manage_farmers.php" method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="farmer_id" value="<?php echo $f['id']; ?>">
                    <input type="hidden" name="edit_farmer" value="1">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-6">
                                <label for="first_name<?php echo $f['id']; ?>" class="form-label">First Name</label>
                                <input type="text" class="form-control" name="first_name" id="first_name<?php echo $f['id']; ?>" value="<?php echo htmlspecialchars($f['first_name']); ?>" required>
                            </div>
                            <div class="col-6">
                                <label for="last_name<?php echo $f['id']; ?>" class="form-label">Last Name</label>
                                <input type="text" class="form-control" name="last_name" id="last_name<?php echo $f['id']; ?>" value="<?php echo htmlspecialchars($f['last_name']); ?>" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Email (Read Only)</label>
                                <input type="email" class="form-control bg-light" value="<?php echo htmlspecialchars($f['email']); ?>" readonly>
                            </div>
                            <div class="col-12">
                                <label for="phone<?php echo $f['id']; ?>" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" name="phone" id="phone<?php echo $f['id']; ?>" value="<?php echo htmlspecialchars($f['phone']); ?>" required>
                            </div>
                            <div class="col-12">
                                <label for="address<?php echo $f['id']; ?>" class="form-label">Delivery Address</label>
                                <textarea class="form-control" name="address" id="address<?php echo $f['id']; ?>" rows="2" required><?php echo htmlspecialchars($f['address']); ?></textarea>
                            </div>
                            <div class="col-12">
                                <label for="status<?php echo $f['id']; ?>" class="form-label">Account Status</label>
                                <select class="form-select" name="status" id="status<?php echo $f['id']; ?>">
                                    <option value="Active" <?php echo $f['status'] === 'Active' ? 'selected' : ''; ?>>Active</option>
                                    <option value="Suspended" <?php echo $f['status'] === 'Suspended' ? 'selected' : ''; ?>>Suspended</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="password<?php echo $f['id']; ?>" class="form-label">Reset Password (Leave blank to keep current)</label>
                                <input type="password" class="form-control" name="password" id="password<?php echo $f['id']; ?>" minlength="6" placeholder="Leave blank if not changing">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_farmer" class="btn btn-primary-custom">Update Details</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Add Farmer Modal -->
<div class="modal fade" id="addFarmerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                <h5 class="modal-title text-white"><i class="fa-solid fa-user-plus me-2 text-warning"></i>Register New Farmer</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="manage_farmers.php" method="POST" class="needs-validation" novalidate>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <label for="new_first_name" class="form-label">First Name</label>
                            <input type="text" class="form-control" name="first_name" id="new_first_name" required>
                        </div>
                        <div class="col-6">
                            <label for="new_last_name" class="form-label">Last Name</label>
                            <input type="text" class="form-control" name="last_name" id="new_last_name" required>
                        </div>
                        <div class="col-12">
                            <label for="new_email" class="form-label">Email Address</label>
                            <input type="email" class="form-control" name="email" id="new_email" required>
                        </div>
                        <div class="col-12">
                            <label for="new_phone" class="form-label">Phone Number</label>
                            <input type="tel" class="form-control" name="phone" id="new_phone" required>
                        </div>
                        <div class="col-12">
                            <label for="new_address" class="form-label">Delivery Address</label>
                            <textarea class="form-control" name="address" id="new_address" rows="2" required></textarea>
                        </div>
                        <div class="col-12">
                            <label for="new_password" class="form-label">Initial Password</label>
                            <input type="password" class="form-control" name="password" id="new_password" minlength="6" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_farmer" class="btn btn-primary-custom">Register Farmer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    $('#farmersTable').DataTable({
        "order": [[ 0, "desc" ]]
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
