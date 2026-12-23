<?php
$page_title = "Manage Seed Inventory";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login
check_admin();

$errors = [];
$success_msg = '';

// Handle Add Seed Variety
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_seed'])) {
    $name = sanitize($_POST['name']);
    $type = sanitize($_POST['type']);
    $category = sanitize($_POST['category']);
    $variety = sanitize($_POST['variety']);
    $quantity = intval($_POST['quantity']);
    $unit_price = floatval($_POST['unit_price']);
    $mfg_date = sanitize($_POST['mfg_date']);
    $exp_date = sanitize($_POST['exp_date']);
    $threshold = intval($_POST['threshold']);

    if (empty($name) || empty($type) || empty($category) || empty($variety) || $quantity < 0 || $unit_price <= 0 || empty($mfg_date) || empty($exp_date) || $threshold < 0) {
        $errors[] = "Please provide valid inputs for all fields.";
    }

    // Process image upload
    $image_path = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_name = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $new_filename = 'seed_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $dest_path = '../uploads/' . $new_filename;
            if (move_uploaded_file($file_tmp, $dest_path)) {
                $image_path = 'uploads/' . $new_filename;
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1. Insert seed
            $stmt = $pdo->prepare("INSERT INTO seeds (name, type, category, variety, quantity, unit_price, mfg_date, exp_date, image, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available')");
            $stmt->execute([$name, $type, $category, $variety, $quantity, $unit_price, $mfg_date, $exp_date, $image_path]);
            $seed_id = $pdo->lastInsertId();

            // 2. Insert corresponding stock details
            $stmt = $pdo->prepare("INSERT INTO stock (seed_id, current_stock, low_stock_threshold) VALUES (?, ?, ?)");
            $stmt->execute([$seed_id, $quantity, $threshold]);

            $pdo->commit();
            $success_msg = "New seed variety added successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Error adding seed: " . $e->getMessage();
        }
    }
}

// Handle Edit Seed Variety (and Stock details)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_seed'])) {
    $seed_id = intval($_POST['seed_id']);
    $name = sanitize($_POST['name']);
    $type = sanitize($_POST['type']);
    $category = sanitize($_POST['category']);
    $variety = sanitize($_POST['variety']);
    $quantity = intval($_POST['quantity']);
    $unit_price = floatval($_POST['unit_price']);
    $mfg_date = sanitize($_POST['mfg_date']);
    $exp_date = sanitize($_POST['exp_date']);
    $threshold = intval($_POST['threshold']);

    if ($seed_id <= 0 || empty($name) || empty($type) || empty($category) || empty($variety) || $quantity < 0 || $unit_price <= 0 || empty($mfg_date) || empty($exp_date) || $threshold < 0) {
        $errors[] = "Please provide valid details.";
    }

    // Retrieve existing image path
    $image_path = null;
    try {
        $stmt = $pdo->prepare("SELECT image FROM seeds WHERE id = ?");
        $stmt->execute([$seed_id]);
        $image_path = $stmt->fetchColumn();
    } catch (PDOException $e) {}

    // Process new image upload if provided
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image']['tmp_name'];
        $file_name = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $new_filename = 'seed_' . time() . '_' . rand(100, 999) . '.' . $ext;
            $dest_path = '../uploads/' . $new_filename;
            if (move_uploaded_file($file_tmp, $dest_path)) {
                // If old image exists, we can delete it
                if ($image_path && file_exists('../' . $image_path)) {
                    unlink('../' . $image_path);
                }
                $image_path = 'uploads/' . $new_filename;
            }
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Determine status
            $status = ($quantity > 0) ? 'Available' : 'Out of Stock';

            // 1. Update Seeds table
            $stmt = $pdo->prepare("UPDATE seeds SET name = ?, type = ?, category = ?, variety = ?, quantity = ?, unit_price = ?, mfg_date = ?, exp_date = ?, image = ?, status = ? WHERE id = ?");
            $stmt->execute([$name, $type, $category, $variety, $quantity, $unit_price, $mfg_date, $exp_date, $image_path, $status, $seed_id]);

            // 2. Update Stock table
            $stmt = $pdo->prepare("UPDATE stock SET current_stock = ?, low_stock_threshold = ? WHERE seed_id = ?");
            $stmt->execute([$quantity, $threshold, $seed_id]);

            $pdo->commit();
            $success_msg = "Seed variety and stock level updated successfully!";
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Update failed: " . $e->getMessage();
        }
    }
}

// Handle Delete Seed Variety
if (isset($_GET['delete'])) {
    $seed_id = intval($_GET['delete']);
    try {
        $stmt = $pdo->prepare("DELETE FROM seeds WHERE id = ?");
        $stmt->execute([$seed_id]);
        flash('success', 'Seed variety removed from inventory.', 'alert-success');
        redirect('manage_seeds.php');
    } catch (PDOException $e) {
        $errors[] = "Deletion failed: " . $e->getMessage();
    }
}

// Fetch all seeds with stock information
try {
    $seeds = $pdo->query("SELECT s.*, st.current_stock, st.low_stock_threshold 
                          FROM seeds s 
                          LEFT JOIN stock st ON s.id = st.seed_id 
                          ORDER BY s.created_at DESC")->fetchAll();
} catch (PDOException $e) {
    die($e->getMessage());
}

include_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-sm-6">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-seedling me-2"></i>Seed Inventory</h2>
        <p class="text-muted">Manage seed variety specifications, unit prices, and stock thresholds</p>
    </div>
    <div class="col-sm-6 text-sm-end">
        <a href="manage_stock.php" class="btn btn-outline-success me-2">
            <i class="fa-solid fa-boxes-stacked me-1"></i>Stock Management
        </a>
        <button type="button" class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#addSeedModal">
            <i class="fa-solid fa-plus me-1"></i>Add Seed Variety
        </button>
    </div>
</div>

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

<!-- Seeds Inventory Card Grid -->
<div class="row g-4 mb-5">
    <?php foreach ($seeds as $seed): ?>
        <div class="col-lg-4 col-md-6">
            <div class="card card-custom h-100 d-flex flex-column">
                <!-- Seed Image representation -->
                <div class="text-center py-0 bg-light border-bottom position-relative d-flex align-items-center justify-content-center" style="height: 220px; overflow: hidden;">
                    <?php if ($seed['image'] && file_exists('../' . $seed['image'])): ?>
                        <img src="../<?php echo htmlspecialchars($seed['image']); ?>" class="img-fluid w-100 h-100" style="object-fit: cover;">
                    <?php else: ?>
                        <div class="py-5 text-center w-100">
                            <i class="fa-solid fa-leaf text-success display-2"></i>
                        </div>
                    <?php endif; ?>
                    <span class="position-absolute top-0 end-0 m-3 badge bg-dark"><?php echo htmlspecialchars($seed['type']); ?></span>
                </div>
                <div class="card-body p-4 d-flex flex-column flex-grow-1">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <h4 class="card-title mb-0 text-success"><?php echo htmlspecialchars($seed['name']); ?></h4>
                        <span class="badge bg-secondary"><?php echo htmlspecialchars($seed['category']); ?></span>
                    </div>
                    <p class="text-muted small mb-3">Variety: <span class="fw-semibold text-dark"><?php echo htmlspecialchars($seed['variety']); ?></span></p>
                    
                    <div class="row g-2 mb-4 bg-light p-3 rounded-3 small">
                        <div class="col-6">
                            <span class="text-muted d-block">MFG Date:</span>
                            <span class="fw-bold"><?php echo date('d M Y', strtotime($seed['mfg_date'])); ?></span>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">EXP Date:</span>
                            <span class="fw-bold text-danger"><?php echo date('d M Y', strtotime($seed['exp_date'])); ?></span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-auto mb-4">
                        <div>
                            <span class="text-muted small d-block">Price / unit</span>
                            <span class="fs-5 fw-bold text-primary"><?php echo format_price($seed['unit_price']); ?></span>
                        </div>
                        <div class="text-end">
                            <span class="d-block mb-1"><?php echo get_stock_status($seed['current_stock'], $seed['low_stock_threshold']); ?></span>
                            <span class="small text-muted d-block">Stock: <?php echo $seed['current_stock']; ?> units</span>
                        </div>
                    </div>

                    <div class="row g-2 mt-auto">
                        <div class="col-6">
                            <button type="button" class="btn btn-outline-primary btn-sm w-100 py-2 fw-bold" data-bs-toggle="modal" data-bs-target="#editSeedModal<?php echo $seed['id']; ?>">
                                <i class="fa-solid fa-pen-to-square me-1"></i>Edit
                            </button>
                        </div>
                        <div class="col-6">
                            <a href="manage_seeds.php?delete=<?php echo $seed['id']; ?>" class="btn btn-outline-danger btn-sm w-100 py-2 fw-bold" onclick="return confirm('Are you sure you want to remove this seed variety? Invoices matching this item will be retained.')">
                                <i class="fa-solid fa-trash me-1"></i>Delete
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Edit Seed Modals (Declared outside the grid structure to fix z-index and input typing bugs) -->
<?php foreach ($seeds as $seed): ?>
    <div class="modal fade" id="editSeedModal<?php echo $seed['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                    <h5 class="modal-title text-white"><i class="fa-solid fa-seedling me-2 text-warning"></i>Modify Seed Specifications</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="manage_seeds.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <input type="hidden" name="seed_id" value="<?php echo $seed['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label for="edit_name<?php echo $seed['id']; ?>" class="form-label">Seed Name</label>
                                <input type="text" class="form-control" name="name" id="edit_name<?php echo $seed['id']; ?>" value="<?php echo htmlspecialchars($seed['name']); ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="edit_variety<?php echo $seed['id']; ?>" class="form-label">Variety</label>
                                <input type="text" class="form-control" name="variety" id="edit_variety<?php echo $seed['id']; ?>" value="<?php echo htmlspecialchars($seed['variety']); ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="edit_type<?php echo $seed['id']; ?>" class="form-label">Type</label>
                                <select class="form-select" name="type" id="edit_type<?php echo $seed['id']; ?>" required>
                                    <option value="Cereal" <?php echo $seed['type'] === 'Cereal' ? 'selected' : ''; ?>>Cereal</option>
                                    <option value="Vegetable" <?php echo $seed['type'] === 'Vegetable' ? 'selected' : ''; ?>>Vegetable</option>
                                    <option value="Fruit" <?php echo $seed['type'] === 'Fruit' ? 'selected' : ''; ?>>Fruit</option>
                                    <option value="Oil Seeds" <?php echo $seed['type'] === 'Oil Seeds' ? 'selected' : ''; ?>>Oil Seeds</option>
                                    <option value="Pulse" <?php echo $seed['type'] === 'Pulse' ? 'selected' : ''; ?>>Pulse</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="edit_category<?php echo $seed['id']; ?>" class="form-label">Category</label>
                                <select class="form-select" name="category" id="edit_category<?php echo $seed['id']; ?>" required>
                                    <option value="Hybrid" <?php echo $seed['category'] === 'Hybrid' ? 'selected' : ''; ?>>Hybrid</option>
                                    <option value="Organic" <?php echo $seed['category'] === 'Organic' ? 'selected' : ''; ?>>Organic</option>
                                    <option value="Open-pollinated" <?php echo $seed['category'] === 'Open-pollinated' ? 'selected' : ''; ?>>Open-pollinated</option>
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label for="edit_quantity<?php echo $seed['id']; ?>" class="form-label">Stock Quantity</label>
                                <input type="number" class="form-control" name="quantity" id="edit_quantity<?php echo $seed['id']; ?>" min="0" value="<?php echo $seed['current_stock']; ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="edit_threshold<?php echo $seed['id']; ?>" class="form-label">Low Stock Threshold</label>
                                <input type="number" class="form-control" name="threshold" id="edit_threshold<?php echo $seed['id']; ?>" min="0" value="<?php echo $seed['low_stock_threshold']; ?>" required>
                            </div>
                            <div class="col-sm-6">
                                <label for="edit_price<?php echo $seed['id']; ?>" class="form-label">Unit Price (INR)</label>
                                <input type="number" step="0.01" class="form-control" name="unit_price" id="edit_price<?php echo $seed['id']; ?>" min="0.01" value="<?php echo $seed['unit_price']; ?>" required>
                            </div>
                            <div class="col-sm-3">
                                <label for="edit_mfg_date<?php echo $seed['id']; ?>" class="form-label">Manufacturing Date</label>
                                <input type="date" class="form-control" name="mfg_date" id="edit_mfg_date<?php echo $seed['id']; ?>" value="<?php echo $seed['mfg_date']; ?>" required>
                            </div>
                            <div class="col-sm-3">
                                <label for="edit_exp_date<?php echo $seed['id']; ?>" class="form-label">Expiry Date</label>
                                <input type="date" class="form-control" name="exp_date" id="edit_exp_date<?php echo $seed['id']; ?>" value="<?php echo $seed['exp_date']; ?>" required>
                            </div>
                            <div class="col-sm-12">
                                <label for="edit_image<?php echo $seed['id']; ?>" class="form-label">Seed Image Variety Photo</label>
                                <input type="file" class="form-control" name="image" id="edit_image<?php echo $seed['id']; ?>" accept="image/*">
                                <?php if ($seed['image']): ?>
                                    <div class="mt-2">
                                        <small class="text-muted d-block">Current Image Thumbnail:</small>
                                        <img src="../<?php echo htmlspecialchars($seed['image']); ?>" class="img-thumbnail" style="max-height: 80px;">
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="edit_seed" class="btn btn-primary-custom">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<!-- Add Seed Modal -->
<div class="modal fade" id="addSeedModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content border-0">
            <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                <h5 class="modal-title text-white"><i class="fa-solid fa-plus-circle me-2 text-warning"></i>Add Seed to Catalog</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="manage_seeds.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="new_name" class="form-label">Seed Name</label>
                            <input type="text" class="form-control" name="name" id="new_name" placeholder="Paddy" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="new_variety" class="form-label">Variety</label>
                            <input type="text" class="form-control" name="variety" id="new_variety" placeholder="Basmati-370" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="new_type" class="form-label">Type</label>
                            <select class="form-select" name="type" id="new_type" required>
                                <option value="Cereal" selected>Cereal</option>
                                <option value="Vegetable">Vegetable</option>
                                <option value="Fruit">Fruit</option>
                                <option value="Oil Seeds">Oil Seeds</option>
                                <option value="Pulse">Pulse</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="new_category" class="form-label">Category</label>
                            <select class="form-select" name="category" id="new_category" required>
                                <option value="Hybrid" selected>Hybrid</option>
                                <option value="Organic">Organic</option>
                                <option value="Open-pollinated">Open-pollinated</option>
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label for="new_quantity" class="form-label">Initial Quantity</label>
                            <input type="number" class="form-control" name="quantity" id="new_quantity" min="0" value="100" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="new_threshold" class="form-label">Low Stock Warning Threshold</label>
                            <input type="number" class="form-control" name="threshold" id="new_threshold" min="0" value="10" required>
                        </div>
                        <div class="col-sm-6">
                            <label for="new_price" class="form-label">Unit Price (INR)</label>
                            <input type="number" step="0.01" class="form-control" name="unit_price" id="new_price" min="0.01" placeholder="55.00" required>
                        </div>
                        <div class="col-sm-3">
                            <label for="new_mfg_date" class="form-label">Manufacturing Date</label>
                            <input type="date" class="form-control" name="mfg_date" id="new_mfg_date" required>
                        </div>
                        <div class="col-sm-3">
                            <label for="new_exp_date" class="form-label">Expiry Date</label>
                            <input type="date" class="form-control" name="exp_date" id="new_exp_date" required>
                        </div>
                        <div class="col-sm-12">
                            <label for="new_image" class="form-label">Seed Image Variety Photo</label>
                            <input type="file" class="form-control" name="image" id="new_image" accept="image/*">
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_seed" class="btn btn-primary-custom">Add Seed Variety</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    $('#seedsTable').DataTable({
        "order": [[ 0, "desc" ]]
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
