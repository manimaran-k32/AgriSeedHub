<?php
$page_title = "Stock Management & Inventory Control";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login
check_admin();

$errors = [];
$success_msg = '';

// Handle Quick Restock Batch Addition
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quick_restock'])) {
    $seed_id = intval($_POST['seed_id']);
    $add_qty = intval($_POST['add_quantity']);
    $new_threshold = isset($_POST['threshold']) ? intval($_POST['threshold']) : null;

    if ($seed_id <= 0 || $add_qty <= 0) {
        flash('error', 'Please specify a valid quantity greater than 0 to restock.', 'alert-danger');
        redirect('manage_stock.php');
    }

    try {
        $pdo->beginTransaction();

        // 1. Update stock table
        if ($new_threshold !== null && $new_threshold >= 0) {
            $stmt = $pdo->prepare("UPDATE stock SET current_stock = current_stock + ?, low_stock_threshold = ?, updated_at = NOW() WHERE seed_id = ?");
            $stmt->execute([$add_qty, $new_threshold, $seed_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE stock SET current_stock = current_stock + ?, updated_at = NOW() WHERE seed_id = ?");
            $stmt->execute([$add_qty, $seed_id]);
        }

        // 2. Update seeds table quantity & availability status
        $stmt = $pdo->prepare("UPDATE seeds SET quantity = quantity + ?, status = 'Available' WHERE id = ?");
        $stmt->execute([$add_qty, $seed_id]);

        $pdo->commit();
        flash('success', "Stock successfully replenished with +{$add_qty} units!", 'alert-success');
        redirect('manage_stock.php');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Restock failed: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_stock.php');
    }
}

// Handle Full Stock & Threshold Adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    $seed_id = intval($_POST['seed_id']);
    $new_stock = intval($_POST['new_stock']);
    $new_threshold = intval($_POST['new_threshold']);

    if ($seed_id <= 0 || $new_stock < 0 || $new_threshold < 0) {
        flash('error', 'Invalid stock or threshold values provided.', 'alert-danger');
        redirect('manage_stock.php');
    }

    try {
        $pdo->beginTransaction();

        // 1. Update stock table
        $stmt = $pdo->prepare("UPDATE stock SET current_stock = ?, low_stock_threshold = ?, updated_at = NOW() WHERE seed_id = ?");
        $stmt->execute([$new_stock, $new_threshold, $seed_id]);

        // 2. Update seeds table quantity and status
        $new_status = ($new_stock > 0) ? 'Available' : 'Out of Stock';
        $stmt = $pdo->prepare("UPDATE seeds SET quantity = ?, status = ? WHERE id = ?");
        $stmt->execute([$new_stock, $new_status, $seed_id]);

        $pdo->commit();
        flash('success', 'Stock level and threshold updated successfully.', 'alert-success');
        redirect('manage_stock.php');
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Stock adjustment failed: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_stock.php');
    }
}

// Filter support
$filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'all';

// Fetch all stock items with details
try {
    $sql = "SELECT s.id, s.name, s.type, s.category, s.variety, s.unit_price, s.image, s.status AS seed_status,
                   COALESCE(st.current_stock, s.quantity) AS current_stock,
                   COALESCE(st.low_stock_threshold, 10) AS low_stock_threshold,
                   st.updated_at
            FROM seeds s
            LEFT JOIN stock st ON s.id = st.seed_id ";

    if ($filter === 'low') {
        $sql .= "WHERE COALESCE(st.current_stock, s.quantity) <= COALESCE(st.low_stock_threshold, 10) AND COALESCE(st.current_stock, s.quantity) > 0 ";
    } elseif ($filter === 'outofstock') {
        $sql .= "WHERE COALESCE(st.current_stock, s.quantity) <= 0 ";
    } elseif ($filter === 'healthy') {
        $sql .= "WHERE COALESCE(st.current_stock, s.quantity) > COALESCE(st.low_stock_threshold, 10) ";
    }

    $sql .= "ORDER BY (COALESCE(st.current_stock, s.quantity) <= COALESCE(st.low_stock_threshold, 10)) DESC, s.name ASC";

    $stmt = $pdo->query($sql);
    $stock_items = $stmt->fetchAll();

    // Summary Statistics
    $total_varieties = count($pdo->query("SELECT id FROM seeds")->fetchAll());
    
    $total_units = $pdo->query("SELECT SUM(COALESCE(st.current_stock, s.quantity)) FROM seeds s LEFT JOIN stock st ON s.id = st.seed_id")->fetchColumn() ?? 0;
    
    $total_valuation = $pdo->query("SELECT SUM(COALESCE(st.current_stock, s.quantity) * s.unit_price) FROM seeds s LEFT JOIN stock st ON s.id = st.seed_id")->fetchColumn() ?? 0;

    // Fetch Low Stock Announcement Alerts
    $low_stock_stmt = $pdo->query("SELECT s.id, s.name, s.variety, s.category, s.unit_price, s.image,
                                          COALESCE(st.current_stock, s.quantity) AS current_stock,
                                          COALESCE(st.low_stock_threshold, 10) AS low_stock_threshold
                                   FROM seeds s 
                                   LEFT JOIN stock st ON s.id = st.seed_id 
                                   WHERE COALESCE(st.current_stock, s.quantity) <= COALESCE(st.low_stock_threshold, 10)
                                   ORDER BY COALESCE(st.current_stock, s.quantity) ASC");
    $low_stock_announcements = $low_stock_stmt->fetchAll();

    $cnt_low_stock = 0;
    $cnt_out_of_stock = 0;
    foreach ($low_stock_announcements as $item) {
        if ($item['current_stock'] <= 0) {
            $cnt_out_of_stock++;
        } else {
            $cnt_low_stock++;
        }
    }
    $cnt_healthy = $total_varieties - count($low_stock_announcements);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

include_once '../includes/header.php';
?>

<!-- Header Title & Quick Actions -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-boxes-stacked me-2"></i>Stock Management & Inventory Control</h2>
        <p class="text-muted mb-0">Real-time seed inventory tracking, automatic low stock warnings, and quick replenishment</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="reports.php?type=stock" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-file-excel me-1"></i>Stock Report</a>
        <a href="manage_seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-plus me-1"></i>Add New Seed Variety</a>
    </div>
</div>

<!-- ================================================================= -->
<!-- =========== LOW STOCK ADMIN ANNOUNCEMENT & ALERT BANNER ========= -->
<!-- ================================================================= -->
<?php if (!empty($low_stock_announcements)): ?>
    <div class="alert alert-danger border-0 shadow-sm p-4 mb-4 rounded-3" role="alert" style="border-left: 6px solid #dc3545 !important; background: #fff5f5;">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
            <div class="d-flex align-items-center">
                <span class="badge bg-danger p-2 me-3 rounded-circle" style="font-size: 1.2rem;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
                <div>
                    <h5 class="alert-heading fw-bold text-danger mb-0">
                        Official Admin Announcement: Low Stock Alert!
                    </h5>
                    <p class="text-muted small mb-0 mt-1">
                        <strong><?php echo count($low_stock_announcements); ?> Seed Varieties</strong> have fallen below their safety threshold limit. Immediate replenishment is recommended to avoid dispatch delays.
                    </p>
                </div>
            </div>
            <span class="badge bg-danger px-3 py-2 fs-6">
                <i class="fa-solid fa-bell me-1"></i> <?php echo count($low_stock_announcements); ?> Items Need Restock
            </span>
        </div>

        <hr class="my-3 text-danger opacity-25">

        <div class="row g-3">
            <?php foreach ($low_stock_announcements as $alert_item): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm bg-white p-3 rounded-3">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($alert_item['name']); ?></h6>
                                <small class="text-muted"><?php echo htmlspecialchars($alert_item['variety']); ?> (<?php echo htmlspecialchars($alert_item['category']); ?>)</small>
                            </div>
                            <?php if ($alert_item['current_stock'] <= 0): ?>
                                <span class="badge bg-danger">Out of Stock (0)</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark">Low: <?php echo $alert_item['current_stock']; ?> units</span>
                            <?php endif; ?>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top">
                            <span class="small text-muted">Threshold: <strong><?php echo $alert_item['low_stock_threshold']; ?> units</strong></span>
                            <button class="btn btn-danger btn-sm py-1 px-3" data-bs-toggle="modal" data-bs-target="#restockModal<?php echo $alert_item['id']; ?>">
                                <i class="fa-solid fa-bolt me-1"></i>Quick Restock
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php else: ?>
    <!-- Healthy Stock Banner -->
    <div class="alert alert-success border-0 shadow-sm p-3 mb-4 rounded-3 d-flex align-items-center">
        <i class="fa-solid fa-circle-check fs-4 text-success me-3"></i>
        <div>
            <h6 class="mb-0 fw-bold text-success">All Seed Stock Levels are Healthy!</h6>
            <small class="text-muted">All seed varieties have sufficient stock above safety thresholds.</small>
        </div>
    </div>
<?php endif; ?>

<!-- ================================================================= -->
<!-- =========== INVENTORY OVERVIEW STATS (KPI CARDS) ================ -->
<!-- ================================================================= -->
<div class="row g-3 mb-4">
    <!-- 1. Total Seed Types -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-custom p-3 h-100 border-0 shadow-sm" style="background: linear-gradient(135deg, #1e3c72, #2a5298); color: white;">
            <div class="d-flex justify-content-between align-items-start">
                <span class="small text-white-50 text-uppercase fw-bold">Total Varieties</span>
                <i class="fa-solid fa-seedling fs-4 text-white-50"></i>
            </div>
            <h2 class="fw-bold mb-1 mt-2 text-white"><?php echo $total_varieties; ?></h2>
            <small class="text-white-50">Cataloged seed species</small>
        </div>
    </div>

    <!-- 2. Total Units in Warehouse -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-custom p-3 h-100 border-0 shadow-sm" style="background: linear-gradient(135deg, #11998e, #38ef7d); color: white;">
            <div class="d-flex justify-content-between align-items-start">
                <span class="small text-white-50 text-uppercase fw-bold">Total Units In Stock</span>
                <i class="fa-solid fa-boxes-stacked fs-4 text-white-50"></i>
            </div>
            <h2 class="fw-bold mb-1 mt-2 text-white"><?php echo number_format($total_units); ?></h2>
            <small class="text-white-50">Units physically available</small>
        </div>
    </div>

    <!-- 3. Low Stock Warning -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-custom p-3 h-100 border-0 shadow-sm" style="background: linear-gradient(135deg, #ff9966, #ff5e62); color: white;">
            <div class="d-flex justify-content-between align-items-start">
                <span class="small text-white-50 text-uppercase fw-bold">Low Stock Warning</span>
                <i class="fa-solid fa-triangle-exclamation fs-4 text-white-50"></i>
            </div>
            <h2 class="fw-bold mb-1 mt-2 text-white"><?php echo count($low_stock_announcements); ?></h2>
            <small class="text-white-50"><?php echo $cnt_out_of_stock; ?> Out of stock | <?php echo $cnt_low_stock; ?> Below threshold</small>
        </div>
    </div>

    <!-- 4. Total Stock Valuation -->
    <div class="col-xl-3 col-sm-6">
        <div class="card card-custom p-3 h-100 border-0 shadow-sm" style="background: linear-gradient(135deg, #654ea3, #eaafc8); color: white;">
            <div class="d-flex justify-content-between align-items-start">
                <span class="small text-white-50 text-uppercase fw-bold">Inventory Valuation</span>
                <i class="fa-solid fa-sack-dollar fs-4 text-white-50"></i>
            </div>
            <h2 class="fw-bold mb-1 mt-2 text-white"><?php echo format_price($total_valuation); ?></h2>
            <small class="text-white-50">Asset worth at selling price</small>
        </div>
    </div>
</div>

<!-- ================================================================= -->
<!-- =========== STOCK LEDGER TABLE & FILTER TABS ==================== -->
<!-- ================================================================= -->
<div class="card card-custom shadow-sm border-0">
    <div class="card-header bg-white py-3 border-0">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0 fw-bold text-dark"><i class="fa-solid fa-list-check me-2 text-success"></i>Seed Stock Inventory Ledger</h5>
            
            <!-- Filters -->
            <div class="d-flex gap-2 flex-wrap">
                <a href="manage_stock.php" class="btn btn-sm <?php echo ($filter === 'all') ? 'btn-success' : 'btn-outline-secondary'; ?>">
                    All Varieties <span class="badge bg-light text-dark ms-1"><?php echo $total_varieties; ?></span>
                </a>
                <a href="manage_stock.php?filter=healthy" class="btn btn-sm <?php echo ($filter === 'healthy') ? 'btn-success' : 'btn-outline-success'; ?>">
                    <i class="fa-solid fa-circle-check me-1"></i>In Stock <span class="badge bg-light text-dark ms-1"><?php echo $cnt_healthy; ?></span>
                </a>
                <a href="manage_stock.php?filter=low" class="btn btn-sm <?php echo ($filter === 'low') ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark'; ?>">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Low Stock <span class="badge bg-warning text-dark border ms-1"><?php echo $cnt_low_stock; ?></span>
                </a>
                <a href="manage_stock.php?filter=outofstock" class="btn btn-sm <?php echo ($filter === 'outofstock') ? 'btn-danger' : 'btn-outline-danger'; ?>">
                    <i class="fa-solid fa-ban me-1"></i>Out of Stock <span class="badge bg-danger text-white ms-1"><?php echo $cnt_out_of_stock; ?></span>
                </a>
            </div>
        </div>
    </div>

    <div class="card-body p-4 pt-0">
        <div class="table-responsive">
            <table id="stockTable" class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Seed Details</th>
                        <th>Type & Category</th>
                        <th>Unit Price</th>
                        <th style="min-width: 170px;">Available Stock</th>
                        <th>Threshold</th>
                        <th>Total Value</th>
                        <th>Stock Health</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($stock_items as $item): 
                        $stock_val = $item['current_stock'] * $item['unit_price'];
                        $is_low = ($item['current_stock'] <= $item['low_stock_threshold']);
                        $is_out = ($item['current_stock'] <= 0);

                        // Percent calculation for health bar
                        $max_ratio = max($item['low_stock_threshold'] * 3, 100);
                        $percent = min(round(($item['current_stock'] / $max_ratio) * 100), 100);

                        $bar_color = 'bg-success';
                        if ($is_out) $bar_color = 'bg-danger';
                        elseif ($is_low) $bar_color = 'bg-warning';
                    ?>
                        <tr class="<?php echo $is_out ? 'table-danger' : ($is_low ? 'table-warning' : ''); ?>">
                            <td>
                                <div class="d-flex align-items-center">
                                    <?php if (!empty($item['image']) && file_exists('../' . $item['image'])): ?>
                                        <img src="../<?php echo htmlspecialchars($item['image']); ?>" alt="Seed" class="rounded-3 me-3 border" style="width: 48px; height: 48px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="bg-light rounded-3 d-flex align-items-center justify-content-center me-3 border" style="width: 48px; height: 48px;">
                                            <i class="fa-solid fa-seedling text-success fs-5"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                                        <span class="d-block small text-muted">Variety: <?php echo htmlspecialchars($item['variety']); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($item['type']); ?></span>
                                <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span>
                            </td>
                            <td class="fw-bold text-dark"><?php echo format_price($item['unit_price']); ?></td>
                            <td>
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold fs-6 <?php echo $is_out ? 'text-danger' : ($is_low ? 'text-warning' : 'text-success'); ?>">
                                        <?php echo number_format($item['current_stock']); ?> Units
                                    </span>
                                </div>
                                <div class="progress" style="height: 6px;">
                                    <div class="progress-bar <?php echo $bar_color; ?>" role="progressbar" style="width: <?php echo $percent; ?>%;" aria-valuenow="<?php echo $item['current_stock']; ?>" aria-valuemin="0" aria-valuemax="<?php echo $max_ratio; ?>"></div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?php echo $item['low_stock_threshold']; ?> Units
                                </span>
                            </td>
                            <td class="fw-bold text-success"><?php echo format_price($stock_val); ?></td>
                            <td>
                                <?php if ($is_out): ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Out of Stock</span>
                                <?php elseif ($is_low): ?>
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i>Low Stock Alert</span>
                                <?php else: ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <div class="btn-group">
                                    <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#restockModal<?php echo $item['id']; ?>" title="Quick Restock">
                                        <i class="fa-solid fa-plus me-1"></i>Restock
                                    </button>
                                    <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#adjustModal<?php echo $item['id']; ?>" title="Adjust Threshold & Stock">
                                        <i class="fa-solid fa-sliders"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ================================================================= -->
<!-- =========== RESTOCK & ADJUST MODALS ============================= -->
<!-- ================================================================= -->
<?php foreach ($stock_items as $item): ?>
    <!-- 1. Quick Restock Modal -->
    <div class="modal fade" id="restockModal<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title text-white"><i class="fa-solid fa-cart-plus me-2"></i>Replenish Seed Stock</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="manage_stock.php" method="POST">
                    <input type="hidden" name="seed_id" value="<?php echo $item['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="card bg-light border-0 p-3 mb-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($item['name']); ?></h6>
                                    <small class="text-muted"><?php echo htmlspecialchars($item['variety']); ?> (<?php echo htmlspecialchars($item['category']); ?>)</small>
                                </div>
                                <span class="badge bg-primary fs-6"><?php echo $item['current_stock']; ?> Units Left</span>
                            </div>
                            <div class="small text-muted mt-2">
                                <span>Safety Threshold: <strong><?php echo $item['low_stock_threshold']; ?> units</strong></span> | 
                                <span>Unit Price: <strong><?php echo format_price($item['unit_price']); ?></strong></span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Units to Add to Stock</label>
                            <input type="number" name="add_quantity" id="add_qty_<?php echo $item['id']; ?>" class="form-control form-control-lg" placeholder="e.g. 50" min="1" required>
                            
                            <!-- Quick buttons -->
                            <div class="d-flex gap-2 mt-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('add_qty_<?php echo $item['id']; ?>').value = 25;">+25</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('add_qty_<?php echo $item['id']; ?>').value = 50;">+50</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('add_qty_<?php echo $item['id']; ?>').value = 100;">+100</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="document.getElementById('add_qty_<?php echo $item['id']; ?>').value = 500;">+500</button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Update Low Stock Safety Threshold (Optional)</label>
                            <input type="number" name="threshold" class="form-control" value="<?php echo $item['low_stock_threshold']; ?>" min="1">
                            <small class="text-muted">Announcement alerts will trigger when stock reaches or drops below this number.</small>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="quick_restock" class="btn btn-success"><i class="fa-solid fa-plus me-1"></i>Add Stock Units</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 2. Full Adjust Stock & Threshold Modal -->
    <div class="modal fade" id="adjustModal<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                    <h5 class="modal-title text-white"><i class="fa-solid fa-sliders me-2 text-warning"></i>Adjust Inventory & Threshold</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="manage_stock.php" method="POST">
                    <input type="hidden" name="seed_id" value="<?php echo $item['id']; ?>">
                    <div class="modal-body p-4">
                        <div class="card bg-light border-0 p-3 mb-3">
                            <h6 class="fw-bold mb-0 text-dark"><?php echo htmlspecialchars($item['name']); ?> (<?php echo htmlspecialchars($item['variety']); ?>)</h6>
                            <small class="text-muted">Directly overwrite warehouse stock level and threshold limits.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Current Physical Stock Count</label>
                            <input type="number" name="new_stock" class="form-control" value="<?php echo $item['current_stock']; ?>" min="0" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Low Stock Warning Threshold</label>
                            <input type="number" name="new_threshold" class="form-control" value="<?php echo $item['low_stock_threshold']; ?>" min="0" required>
                            <small class="text-muted">Admin announcement alert will be displayed whenever stock falls to or below this threshold.</small>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="adjust_stock" class="btn btn-primary-custom">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if ($.fn.DataTable.isDataTable('#stockTable')) {
        $('#stockTable').DataTable().destroy();
    }
    $('#stockTable').DataTable({
        "order": [[ 3, "asc" ]], // sorts by available stock so lowest stock is at the top
        "pageLength": 10
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
