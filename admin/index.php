<?php
$page_title = "Admin Control Dashboard";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login check
check_admin();

// Handle Direct In-Dashboard Order Approval
if (isset($_GET['approve'])) {
    $order_id = intval($_GET['approve']);
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("UPDATE orders SET status = 'Approved' WHERE id = ?");
        $stmt->execute([$order_id]);

        $stmt = $pdo->prepare("UPDATE deliveries SET status = 'Packed' WHERE order_id = ?");
        $stmt->execute([$order_id]);

        // If online payment (UPI/Card), ensure payment is Completed
        $stmt_pay_chk = $pdo->prepare("SELECT method, status FROM payments WHERE order_id = ?");
        $stmt_pay_chk->execute([$order_id]);
        $pay_chk = $stmt_pay_chk->fetch();
        if ($pay_chk && in_array($pay_chk['method'], ['UPI', 'Card'])) {
            $stmt = $pdo->prepare("UPDATE payments SET status = 'Completed' WHERE order_id = ?");
            $stmt->execute([$order_id]);
        }

        $pdo->commit();
        flash('success', "Order #SH-{$order_id} approved successfully! Marked as Packed.", 'alert-success');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', "Approval failed: " . $e->getMessage(), 'alert-danger');
    }
    redirect('index.php?view=pending');
}

// Handle Direct In-Dashboard Order Rejection (Restores stock units)
if (isset($_GET['reject'])) {
    $order_id = intval($_GET['reject']);
    try {
        $pdo->beginTransaction();

        // Check if order was already rejected to prevent duplicate restore
        $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $curr_status = $stmt->fetchColumn();

        if ($curr_status && $curr_status !== 'Rejected') {
            $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();

            foreach ($items as $item) {
                $stmt = $pdo->prepare("UPDATE stock SET current_stock = current_stock + ? WHERE seed_id = ?");
                $stmt->execute([$item['quantity'], $item['seed_id']]);

                $stmt = $pdo->prepare("UPDATE seeds SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['seed_id']]);

                $stmt = $pdo->prepare("UPDATE seeds SET status = 'Available' WHERE id = ? AND quantity > 0");
                $stmt->execute([$item['seed_id']]);
            }

            $stmt = $pdo->prepare("UPDATE orders SET status = 'Rejected' WHERE id = ?");
            $stmt->execute([$order_id]);

            $stmt = $pdo->prepare("UPDATE payments SET status = 'Failed' WHERE order_id = ?");
            $stmt->execute([$order_id]);

            $stmt = $pdo->prepare("UPDATE deliveries SET status = 'Cancelled' WHERE order_id = ?");
            $stmt->execute([$order_id]);
        }

        $pdo->commit();
        flash('success', "Order #SH-{$order_id} has been rejected, payment & delivery marked as Failed/Cancelled, and reserved stock units restored.", 'alert-success');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', "Rejection failed: " . $e->getMessage(), 'alert-danger');
    }
    redirect('index.php?view=pending');
}

try {
    // 1. Total Farmers
    $total_farmers = $pdo->query("SELECT COUNT(id) FROM farmers")->fetchColumn() ?? 0;

    // 2. Total Seeds Types
    $total_seeds = $pdo->query("SELECT COUNT(id) FROM seeds")->fetchColumn() ?? 0;

    // 3. Total Orders
    $total_orders = $pdo->query("SELECT COUNT(id) FROM orders")->fetchColumn() ?? 0;

    // 4. Pending Orders
    $pending_orders = $pdo->query("SELECT COUNT(id) FROM orders WHERE status = 'Pending'")->fetchColumn() ?? 0;

    // 5. Delivered Orders
    $delivered_orders = $pdo->query("SELECT COUNT(id) FROM orders WHERE status = 'Delivered'")->fetchColumn() ?? 0;

    // 6. Total Revenue (Delivered + Approved orders)
    $total_revenue = $pdo->query("SELECT SUM(total_amount) FROM orders WHERE status IN ('Approved', 'Delivered')")->fetchColumn() ?? 0;

    // 7. Low Stock Alerts
    $stmt = $pdo->query("SELECT s.name, s.variety, st.current_stock, st.low_stock_threshold 
                         FROM stock st 
                         JOIN seeds s ON st.seed_id = s.id 
                         WHERE st.current_stock <= st.low_stock_threshold");
    $low_stock_alerts = $stmt->fetchAll();

    // 8. Recent Orders (limit 5)
    $stmt = $pdo->query("SELECT o.*, f.first_name, f.last_name, p.method AS pay_method, p.status AS pay_status 
                         FROM orders o 
                         JOIN farmers f ON o.farmer_id = f.id
                         LEFT JOIN payments p ON o.id = p.order_id 
                         ORDER BY o.created_at DESC LIMIT 5");
    $recent_orders = $stmt->fetchAll();

    // ================= Detailed Datasets for Modals & Interactive Tabs =================

    // 1. Detailed Farmers List
    $farmers_detailed = $pdo->query("SELECT f.*, 
                                            COUNT(o.id) AS total_orders_count, 
                                            COALESCE(SUM(o.total_amount), 0) AS total_spent 
                                     FROM farmers f 
                                     LEFT JOIN orders o ON f.id = o.farmer_id 
                                     GROUP BY f.id 
                                     ORDER BY f.created_at DESC")->fetchAll();

    // 2. Detailed Seeds List
    $seeds_detailed = $pdo->query("SELECT s.*, st.current_stock, st.low_stock_threshold 
                                   FROM seeds s 
                                   LEFT JOIN stock st ON s.id = st.seed_id 
                                   ORDER BY s.id DESC")->fetchAll();

    // 3. Detailed All Orders List
    $all_orders_detailed = $pdo->query("SELECT o.*, 
                                               f.first_name, f.last_name, f.phone AS farmer_phone, f.email AS farmer_email,
                                               p.method AS pay_method, p.status AS pay_status,
                                               d.status AS del_status, d.delivery_date,
                                               (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                                FROM order_items oi 
                                                JOIN seeds s ON oi.seed_id = s.id 
                                                WHERE oi.order_id = o.id) AS items_summary
                                        FROM orders o
                                        JOIN farmers f ON o.farmer_id = f.id
                                        LEFT JOIN payments p ON o.id = p.order_id
                                        LEFT JOIN deliveries d ON o.id = d.order_id
                                        ORDER BY o.created_at DESC")->fetchAll();

    // 4. Detailed Pending Orders List
    $pending_orders_detailed = $pdo->query("SELECT o.*, 
                                                   f.first_name, f.last_name, f.phone AS farmer_phone, f.email AS farmer_email,
                                                   p.method AS pay_method, p.status AS pay_status,
                                                   (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                                    FROM order_items oi 
                                                    JOIN seeds s ON oi.seed_id = s.id 
                                                    WHERE oi.order_id = o.id) AS items_summary
                                            FROM orders o
                                            JOIN farmers f ON o.farmer_id = f.id
                                            LEFT JOIN payments p ON o.id = p.order_id
                                            WHERE o.status = 'Pending'
                                            ORDER BY o.created_at DESC")->fetchAll();

    // 5. Detailed Delivered Orders List
    $delivered_orders_detailed = $pdo->query("SELECT o.*, 
                                                     f.first_name, f.last_name, f.phone AS farmer_phone, f.email AS farmer_email,
                                                     d.delivery_date, d.tracker_notes,
                                                     (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                                      FROM order_items oi 
                                                      JOIN seeds s ON oi.seed_id = s.id 
                                                      WHERE oi.order_id = o.id) AS items_summary
                                              FROM orders o
                                              JOIN farmers f ON o.farmer_id = f.id
                                              LEFT JOIN deliveries d ON o.id = d.order_id
                                              WHERE o.status = 'Delivered'
                                              ORDER BY o.created_at DESC")->fetchAll();

    // 6. Detailed Revenue & Payment Ledger
    $revenue_detailed = $pdo->query("SELECT p.*, o.farmer_id, o.total_amount, o.status AS order_status,
                                            f.first_name, f.last_name, f.phone AS farmer_phone
                                     FROM payments p
                                     JOIN orders o ON p.order_id = o.id
                                     JOIN farmers f ON o.farmer_id = f.id
                                     WHERE o.status IN ('Approved', 'Delivered') OR p.status = 'Completed'
                                     ORDER BY p.created_at DESC")->fetchAll();

    $cash_revenue = $pdo->query("SELECT SUM(p.amount) FROM payments p JOIN orders o ON p.order_id = o.id WHERE p.method = 'Cash' AND (o.status IN ('Approved', 'Delivered') OR p.status = 'Completed')")->fetchColumn() ?? 0;
    $upi_revenue = $pdo->query("SELECT SUM(p.amount) FROM payments p JOIN orders o ON p.order_id = o.id WHERE p.method = 'UPI' AND (o.status IN ('Approved', 'Delivered') OR p.status = 'Completed')")->fetchColumn() ?? 0;
    $card_revenue = $pdo->query("SELECT SUM(p.amount) FROM payments p JOIN orders o ON p.order_id = o.id WHERE p.method = 'Card' AND (o.status IN ('Approved', 'Delivered') OR p.status = 'Completed')")->fetchColumn() ?? 0;

} catch (PDOException $e) {
    die("Database stats fetch error: " . $e->getMessage());
}

include_once '../includes/header.php';
?>

<!-- Header Title & Quick Action -->
<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-gauge me-2"></i>Admin Control Center</h2>
        <p class="text-muted mb-0">Overview of platform inventory, bookings, and customer profiles. <strong>Click any card below to view detailed breakdown or open modal.</strong></p>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="reports.php" class="btn btn-secondary-custom me-2"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Reports</a>
        <a href="manage_seeds.php" class="btn btn-primary-custom"><i class="fa-solid fa-plus me-1"></i>Add Seed</a>
    </div>
</div>

<!-- Low Stock Alerts Box -->
<?php if (!empty($low_stock_alerts)): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4" role="alert">
        <div class="d-flex justify-content-between align-items-center">
            <h5 class="alert-heading fw-bold mb-0"><i class="fa-solid fa-triangle-exclamation me-2"></i>Low Stock Inventory Alert!</h5>
            <span class="badge bg-danger"><?php echo count($low_stock_alerts); ?> Varieties Low</span>
        </div>
        <hr class="my-2">
        <ul class="mb-0 small">
            <?php foreach ($low_stock_alerts as $alert): ?>
                <li><strong><?php echo htmlspecialchars($alert['name']); ?></strong> (<?php echo htmlspecialchars($alert['variety']); ?>) has only <strong><?php echo $alert['current_stock']; ?> units</strong> left (Threshold: <?php echo $alert['low_stock_threshold']; ?>).</li>
            <?php endforeach; ?>
        </ul>
        <a href="manage_stock.php" class="btn btn-danger btn-sm mt-3"><i class="fa-solid fa-boxes-stacked me-1"></i>Open Stock Management & Restock</a>
    </div>
<?php endif; ?>

<!-- ================================================================= -->
<!-- =========== STATS GRID (INTERACTIVE CLICKABLE CARDS) ============ -->
<!-- ================================================================= -->
<div class="row g-3 g-lg-4 mb-4">
    <!-- 1. Farmers Card -->
    <div class="col-xl-2 col-lg-4 col-sm-6">
        <div class="dashboard-card clickable-card card-primary-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#farmersModal" data-tab-target="#tab-farmers" role="button" tabindex="0" title="Click to view all registered Farmers">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Farmers</h6>
                <span class="badge bg-light text-success fw-bold">Active</span>
            </div>
            <h3 class="fw-bold mb-1 text-white"><?php echo $total_farmers; ?></h3>
            <span class="card-click-hint"><i class="fa-solid fa-users-viewfinder me-1"></i>View Farmers</span>
            <i class="fa-solid fa-users card-icon fs-4"></i>
        </div>
    </div>

    <!-- 2. Seed Catalog Card -->
    <div class="col-xl-2 col-lg-4 col-sm-6">
        <div class="dashboard-card clickable-card card-success-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#seedsModal" data-tab-target="#tab-seeds" role="button" tabindex="0" title="Click to view Seed Catalog & Stock">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Catalog</h6>
                <span class="badge bg-light text-success fw-bold">Stock</span>
            </div>
            <h3 class="fw-bold mb-1 text-white"><?php echo $total_seeds; ?></h3>
            <span class="card-click-hint"><i class="fa-solid fa-seedling me-1"></i>View Catalog</span>
            <i class="fa-solid fa-seedling card-icon fs-4"></i>
        </div>
    </div>

    <!-- 3. Total Orders Card -->
    <div class="col-xl-2 col-lg-4 col-sm-6">
        <div class="dashboard-card clickable-card card-info-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#ordersModal" data-tab-target="#tab-orders" role="button" tabindex="0" title="Click to view all Orders">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Total Orders</h6>
                <span class="badge bg-light text-info fw-bold">All</span>
            </div>
            <h3 class="fw-bold mb-1 text-white"><?php echo $total_orders; ?></h3>
            <span class="card-click-hint"><i class="fa-solid fa-cart-shopping me-1"></i>View Orders</span>
            <i class="fa-solid fa-cart-shopping card-icon fs-4"></i>
        </div>
    </div>

    <!-- 4. Pending Orders Card -->
    <div class="col-xl-2 col-lg-4 col-sm-6">
        <div class="dashboard-card clickable-card card-amber-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#pendingOrdersModal" data-tab-target="#tab-pending" role="button" tabindex="0" title="Click to review Pending Orders">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Pending</h6>
                <?php if ($pending_orders > 0): ?>
                    <span class="badge bg-danger pulse-badge fw-bold">Action Req.</span>
                <?php else: ?>
                    <span class="badge bg-light text-dark fw-bold">0 Pending</span>
                <?php endif; ?>
            </div>
            <h3 class="fw-bold mb-1 text-white"><?php echo $pending_orders; ?></h3>
            <span class="card-click-hint"><i class="fa-solid fa-clock me-1"></i>Review Pending</span>
            <i class="fa-solid fa-clock card-icon fs-4"></i>
        </div>
    </div>

    <!-- 5. Delivered Orders Card -->
    <div class="col-xl-2 col-lg-4 col-sm-6">
        <div class="dashboard-card clickable-card card-teal-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#deliveredOrdersModal" data-tab-target="#tab-delivered" role="button" tabindex="0" title="Click to view Completed Deliveries">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Delivery</h6>
                <span class="badge bg-light text-teal fw-bold">Fulfilled</span>
            </div>
            <h3 class="fw-bold mb-1 text-white"><?php echo $delivered_orders; ?></h3>
            <span class="card-click-hint"><i class="fa-solid fa-truck-fast me-1"></i>View Delivery</span>
            <i class="fa-solid fa-circle-check card-icon fs-4"></i>
        </div>
    </div>

    <!-- 6. Revenue Card -->
    <div class="col-xl-2 col-lg-4 col-sm-6">
        <div class="dashboard-card clickable-card card-danger-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#revenueModal" data-tab-target="#tab-revenue" role="button" tabindex="0" title="Click to view Revenue & Ledger">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Revenue</h6>
                <span class="badge bg-light text-danger fw-bold">Total</span>
            </div>
            <h3 class="fw-bold mb-1 text-white" style="font-size: 1.15rem;"><?php echo format_price($total_revenue); ?></h3>
            <span class="card-click-hint"><i class="fa-solid fa-indian-rupee-sign me-1"></i>View Revenue</span>
            <i class="fa-solid fa-indian-rupee-sign card-icon fs-4"></i>
        </div>
    </div>
</div>

<!-- ================================================================= -->
<!-- ===== LIVE ON-PAGE DATA EXPLORER (TABBED CATEGORY SYSTEM) ======= -->
<!-- ================================================================= -->
<div class="card card-custom shadow-sm mb-5 border-0">
    <div class="table-explorer-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center">
            <i class="fa-solid fa-layer-group text-primary fs-4 me-2"></i>
            <div>
                <h5 class="mb-0 fw-bold">Live Dashboard Data Explorer</h5>
                <small class="text-muted">Select any category to view full records directly on this page or expand into modal</small>
            </div>
        </div>
        <div>
            <!-- Navigation Tab Pills -->
            <ul class="nav nav-pills dashboard-nav-pills mb-0" id="dashboardExplorerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pills-farmers-tab" data-bs-toggle="pill" data-bs-target="#tab-farmers" type="button" role="tab">
                        <i class="fa-solid fa-users me-1"></i>Farmers <span class="badge bg-light text-dark"><?php echo $total_farmers; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-seeds-tab" data-bs-toggle="pill" data-bs-target="#tab-seeds" type="button" role="tab">
                        <i class="fa-solid fa-seedling me-1"></i>Catalog <span class="badge bg-light text-dark"><?php echo $total_seeds; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-orders-tab" data-bs-toggle="pill" data-bs-target="#tab-orders" type="button" role="tab">
                        <i class="fa-solid fa-cart-shopping me-1"></i>Total Orders <span class="badge bg-light text-dark"><?php echo $total_orders; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-pending-tab" data-bs-toggle="pill" data-bs-target="#tab-pending" type="button" role="tab">
                        <i class="fa-solid fa-clock me-1"></i>Pending <span class="badge bg-warning text-dark"><?php echo $pending_orders; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-delivered-tab" data-bs-toggle="pill" data-bs-target="#tab-delivered" type="button" role="tab">
                        <i class="fa-solid fa-truck-fast me-1"></i>Delivery <span class="badge bg-light text-dark"><?php echo $delivered_orders; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-revenue-tab" data-bs-toggle="pill" data-bs-target="#tab-revenue" type="button" role="tab">
                        <i class="fa-solid fa-indian-rupee-sign me-1"></i>Revenue <span class="badge bg-light text-dark"><?php echo format_price($total_revenue); ?></span>
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <div class="card-body p-3 p-md-4">
        <div class="tab-content" id="dashboardExplorerContent">

            <!-- 1. TAB PANE: FARMERS -->
            <div class="tab-pane fade show active" id="tab-farmers" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-users me-2"></i>Registered Farmers Directory (<?php echo count($farmers_detailed); ?> Accounts)</h6>
                    <div>
                        <button class="btn btn-outline-primary btn-sm me-1" data-bs-toggle="modal" data-bs-target="#farmersModal"><i class="fa-solid fa-expand me-1"></i>Expand Modal</button>
                        <a href="manage_farmers.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-user-plus me-1"></i>Manage Farmers</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle datatable-init w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Farmer</th>
                                <th>Contact Email</th>
                                <th>Phone Number</th>
                                <th>Address</th>
                                <th>Orders</th>
                                <th>Total Spend</th>
                                <th>Status</th>
                                <th>Joined Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($farmers_detailed as $f): ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <span class="avatar-badge me-2"><?php echo strtoupper(substr($f['first_name'], 0, 1)); ?></span>
                                            <div>
                                                <strong><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></strong>
                                                <small class="d-block text-muted">ID: #FM-<?php echo $f['id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td><a href="mailto:<?php echo htmlspecialchars($f['email']); ?>" class="text-decoration-none"><i class="fa-solid fa-envelope me-1 text-muted"></i><?php echo htmlspecialchars($f['email']); ?></a></td>
                                    <td><a href="tel:<?php echo htmlspecialchars($f['phone']); ?>" class="text-decoration-none"><i class="fa-solid fa-phone me-1 text-muted"></i><?php echo htmlspecialchars($f['phone']); ?></a></td>
                                    <td><small class="text-muted"><i class="fa-solid fa-location-dot me-1 text-secondary"></i><?php echo htmlspecialchars($f['address']); ?></small></td>
                                    <td><span class="badge bg-secondary"><?php echo $f['total_orders_count']; ?> Orders</span></td>
                                    <td class="fw-bold text-success"><?php echo format_price($f['total_spent']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $f['status'] === 'Active' ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo htmlspecialchars($f['status']); ?>
                                        </span>
                                    </td>
                                    <td><small class="text-muted"><?php echo date('d M Y', strtotime($f['created_at'])); ?></small></td>
                                    <td class="text-end">
                                        <a href="manage_farmers.php" class="btn btn-outline-success btn-sm" title="Edit Farmer">
                                            <i class="fa-solid fa-user-pen"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 2. TAB PANE: SEED CATALOG -->
            <div class="tab-pane fade" id="tab-seeds" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-success"><i class="fa-solid fa-seedling me-2"></i>Seed Inventory Catalog (<?php echo count($seeds_detailed); ?> Varieties)</h6>
                    <div>
                        <button class="btn btn-outline-success btn-sm me-1" data-bs-toggle="modal" data-bs-target="#seedsModal"><i class="fa-solid fa-expand me-1"></i>Expand Modal</button>
                        <a href="manage_seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-plus me-1"></i>Add New Seed</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle datatable-init w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Seed ID</th>
                                <th>Seed Name</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Variety</th>
                                <th>Unit Price</th>
                                <th>Stock Status</th>
                                <th>Threshold</th>
                                <th>Availability</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($seeds_detailed as $s): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#SD-<?php echo $s['id']; ?></td>
                                    <td>
                                        <strong><i class="fa-solid fa-seedling text-success me-1"></i><?php echo htmlspecialchars($s['name']); ?></strong>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($s['category']); ?></span></td>
                                    <td><small><?php echo htmlspecialchars($s['type']); ?></small></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($s['variety']); ?></small></td>
                                    <td class="fw-bold text-primary"><?php echo format_price($s['unit_price']); ?></td>
                                    <td>
                                        <?php 
                                        $stock_val = $s['current_stock'] ?? $s['quantity'];
                                        $threshold = $s['low_stock_threshold'] ?? 10;
                                        if ($stock_val <= 0): ?>
                                            <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>0 Out of Stock</span>
                                        <?php elseif ($stock_val <= $threshold): ?>
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i><?php echo $stock_val; ?> Low Stock</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i><?php echo $stock_val; ?> In Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?php echo $threshold; ?> units</small></td>
                                    <td>
                                        <span class="badge <?php echo $s['status'] === 'Available' ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo htmlspecialchars($s['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="manage_seeds.php" class="btn btn-outline-success btn-sm" title="Edit Seed & Stock">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 3. TAB PANE: TOTAL ORDERS -->
            <div class="tab-pane fade" id="tab-orders" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-info"><i class="fa-solid fa-cart-shopping me-2"></i>Complete Orders History (<?php echo count($all_orders_detailed); ?> Orders)</h6>
                    <div>
                        <button class="btn btn-outline-info btn-sm me-1" data-bs-toggle="modal" data-bs-target="#ordersModal"><i class="fa-solid fa-expand me-1"></i>Expand Modal</button>
                        <a href="manage_orders.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-list-check me-1"></i>Manage Orders</a>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle datatable-init w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Farmer</th>
                                <th>Ordered Seeds</th>
                                <th>Order Date</th>
                                <th>Total Amount</th>
                                <th>Order Status</th>
                                <th>Payment</th>
                                <th>Delivery</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_orders_detailed as $ord): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#SH-<?php echo $ord['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($ord['first_name'] . ' ' . $ord['last_name']); ?></strong>
                                        <small class="d-block text-muted"><i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($ord['farmer_phone']); ?></small>
                                    </td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($ord['items_summary'] ?? 'N/A'); ?></small></td>
                                    <td><small><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></small></td>
                                    <td class="fw-bold"><?php echo format_price($ord['total_amount']); ?></td>
                                    <td>
                                        <?php 
                                        $o_badge = 'bg-secondary';
                                        if ($ord['status'] === 'Pending') $o_badge = 'bg-warning text-dark';
                                        elseif ($ord['status'] === 'Approved') $o_badge = 'bg-info';
                                        elseif ($ord['status'] === 'Delivered') $o_badge = 'bg-success';
                                        elseif ($ord['status'] === 'Rejected') $o_badge = 'bg-danger';
                                        ?>
                                        <span class="badge <?php echo $o_badge; ?>"><?php echo $ord['status']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo ($ord['pay_status'] === 'Completed') ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                            <?php echo htmlspecialchars($ord['pay_method'] ?? 'N/A'); ?> (<?php echo $ord['pay_status'] ?? 'Pending'; ?>)
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($ord['del_status'] ?? 'Pending'); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="manage_orders.php" class="btn btn-outline-info btn-sm" title="View in Manage Orders">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. TAB PANE: PENDING ORDERS -->
            <div class="tab-pane fade" id="tab-pending" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-warning"><i class="fa-solid fa-clock-rotate-left me-2"></i>Pending Placement Requests (<?php echo count($pending_orders_detailed); ?> Awaiting Review)</h6>
                    <div>
                        <button class="btn btn-outline-warning text-dark btn-sm me-1" data-bs-toggle="modal" data-bs-target="#pendingOrdersModal"><i class="fa-solid fa-expand me-1"></i>Expand Modal</button>
                        <a href="manage_orders.php?status=Pending" class="btn btn-warning text-dark fw-bold btn-sm"><i class="fa-solid fa-filter me-1"></i>Filter Pending</a>
                    </div>
                </div>
                <?php if (empty($pending_orders_detailed)): ?>
                    <div class="text-center py-5 bg-light rounded">
                        <i class="fa-solid fa-circle-check text-success display-4 mb-3"></i>
                        <h5 class="fw-bold text-dark">All Caught Up!</h5>
                        <p class="text-muted mb-0">There are currently no pending orders requiring admin review.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle datatable-init w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Farmer Name</th>
                                    <th>Requested Seeds</th>
                                    <th>Placed Date</th>
                                    <th>Total Amount</th>
                                    <th>Payment Method</th>
                                    <th class="text-end">Quick Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_orders_detailed as $pord): ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#SH-<?php echo $pord['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($pord['first_name'] . ' ' . $pord['last_name']); ?></strong>
                                            <small class="d-block text-muted"><i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($pord['farmer_phone']); ?></small>
                                        </td>
                                        <td><small class="text-muted"><?php echo htmlspecialchars($pord['items_summary'] ?? 'N/A'); ?></small></td>
                                        <td><small><?php echo date('d M Y, h:i A', strtotime($pord['created_at'])); ?></small></td>
                                        <td class="fw-bold text-danger"><?php echo format_price($pord['total_amount']); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($pord['pay_method'] ?? 'N/A'); ?></span></td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <a href="index.php?approve=<?php echo $pord['id']; ?>" class="btn btn-success" onclick="return confirm('Approve order #SH-<?php echo $pord['id']; ?> and deduct inventory stock?')" title="Approve Order">
                                                    <i class="fa-solid fa-check me-1"></i>Approve
                                                </a>
                                                <a href="index.php?reject=<?php echo $pord['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to reject order #SH-<?php echo $pord['id']; ?>?')" title="Reject Order">
                                                    <i class="fa-solid fa-ban me-1"></i>Reject
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 5. TAB PANE: DELIVERED ORDERS -->
            <div class="tab-pane fade" id="tab-delivered" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-success"><i class="fa-solid fa-truck-fast me-2"></i>Completed Shipments & Delivered Orders (<?php echo count($delivered_orders_detailed); ?> Orders)</h6>
                    <div>
                        <button class="btn btn-outline-success btn-sm me-1" data-bs-toggle="modal" data-bs-target="#deliveredOrdersModal"><i class="fa-solid fa-expand me-1"></i>Expand Modal</button>
                        <a href="manage_orders.php?status=Delivered" class="btn btn-success btn-sm"><i class="fa-solid fa-box-check me-1"></i>View in Orders</a>
                    </div>
                </div>
                <?php if (empty($delivered_orders_detailed)): ?>
                    <div class="text-center py-5 bg-light rounded">
                        <i class="fa-solid fa-truck text-muted display-4 mb-3"></i>
                        <p class="text-muted mb-0">No orders marked as Delivered yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle datatable-init w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Farmer</th>
                                    <th>Seeds Delivered</th>
                                    <th>Total Value</th>
                                    <th>Order Date</th>
                                    <th>Delivered Date</th>
                                    <th>Logistics Tracking Notes</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($delivered_orders_detailed as $dord): ?>
                                    <tr>
                                        <td class="fw-bold text-muted">#SH-<?php echo $dord['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($dord['first_name'] . ' ' . $dord['last_name']); ?></strong>
                                            <small class="d-block text-muted"><i class="fa-solid fa-phone me-1"></i><?php echo htmlspecialchars($dord['farmer_phone']); ?></small>
                                        </td>
                                        <td><small class="text-muted"><?php echo htmlspecialchars($dord['items_summary'] ?? 'N/A'); ?></small></td>
                                        <td class="fw-bold text-success"><?php echo format_price($dord['total_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo date('d M Y', strtotime($dord['created_at'])); ?></small></td>
                                        <td>
                                            <span class="badge bg-success">
                                                <i class="fa-solid fa-calendar-check me-1"></i><?php echo !empty($dord['delivery_date']) ? date('d M Y', strtotime($dord['delivery_date'])) : 'Delivered'; ?>
                                            </span>
                                        </td>
                                        <td><small class="text-muted"><?php echo htmlspecialchars($dord['tracker_notes'] ?? 'Standard delivery fulfilled'); ?></small></td>
                                        <td class="text-end">
                                            <a href="manage_orders.php" class="btn btn-outline-success btn-sm" title="View Order">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 6. TAB PANE: REVENUE -->
            <div class="tab-pane fade" id="tab-revenue" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h6 class="fw-bold mb-0 text-danger"><i class="fa-solid fa-indian-rupee-sign me-2"></i>Revenue Ledger & Payment Breakdown</h6>
                    <div>
                        <button class="btn btn-outline-danger btn-sm me-1" data-bs-toggle="modal" data-bs-target="#revenueModal"><i class="fa-solid fa-expand me-1"></i>Expand Modal</button>
                        <a href="reports.php?type=payments" class="btn btn-danger btn-sm"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Full Financial Report</a>
                    </div>
                </div>

                <!-- Financial Metric Cards Ribbon -->
                <div class="row g-3 mb-4">
                    <div class="col-lg-3 col-sm-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-vault me-1"></i>Total Revenue</small>
                            <h4 class="fw-bold text-danger mb-0 mt-1"><?php echo format_price($total_revenue); ?></h4>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-money-bill-wave text-success me-1"></i>Cash / COD</small>
                            <h4 class="fw-bold text-success mb-0 mt-1"><?php echo format_price($cash_revenue); ?></h4>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-qrcode text-info me-1"></i>UPI / Digital</small>
                            <h4 class="fw-bold text-info mb-0 mt-1"><?php echo format_price($upi_revenue); ?></h4>
                        </div>
                    </div>
                    <div class="col-lg-3 col-sm-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-credit-card text-primary me-1"></i>Cards / Online</small>
                            <h4 class="fw-bold text-primary mb-0 mt-1"><?php echo format_price($card_revenue); ?></h4>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle datatable-init w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Payment ID</th>
                                <th>Order Ref</th>
                                <th>Farmer Name</th>
                                <th>Payment Method</th>
                                <th>Amount Collected</th>
                                <th>Payment Status</th>
                                <th>Transaction Ref</th>
                                <th>Settled Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($revenue_detailed as $rev): ?>
                                <tr>
                                    <td class="fw-semibold">#PAY-<?php echo $rev['id']; ?></td>
                                    <td><span class="badge bg-light text-dark border">#SH-<?php echo $rev['order_id']; ?></span></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']); ?></strong>
                                        <small class="d-block text-muted"><?php echo htmlspecialchars($rev['farmer_phone']); ?></small>
                                    </td>
                                    <td>
                                        <?php 
                                        $method_icon = 'fa-money-bill';
                                        if ($rev['method'] === 'UPI') $method_icon = 'fa-qrcode';
                                        elseif ($rev['method'] === 'Card') $method_icon = 'fa-credit-card';
                                        ?>
                                        <span class="badge bg-secondary"><i class="fa-solid <?php echo $method_icon; ?> me-1"></i><?php echo htmlspecialchars($rev['method']); ?></span>
                                    </td>
                                    <td class="fw-bold text-success"><?php echo format_price($rev['amount']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $rev['status'] === 'Completed' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                            <?php echo htmlspecialchars($rev['status']); ?>
                                        </span>
                                    </td>
                                    <td><small class="font-monospace text-muted"><?php echo !empty($rev['transaction_id']) ? htmlspecialchars($rev['transaction_id']) : 'TXN-' . str_pad($rev['id'], 6, '0', STR_PAD_LEFT); ?></small></td>
                                    <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($rev['created_at'])); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- ================================================================= -->
<!-- ========= RECENT ORDERS & CATEGORIZATION CHART SECTION ========== -->
<!-- ================================================================= -->
<div class="row g-4 mb-5">
    <!-- Recent Orders Table -->
    <div class="col-lg-8">
        <div class="card card-custom h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="fa-solid fa-history me-2 text-warning"></i>Recent Placement Requests</h5>
                <a href="manage_orders.php" class="small text-success text-decoration-none fw-bold">Manage All <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_orders)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-box-open text-muted display-4 mb-3"></i>
                        <p class="text-muted">No orders placed on the system yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Order ID</th>
                                    <th>Farmer</th>
                                    <th>Date</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Payment Status</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold">#SH-<?php echo $order['id']; ?></td>
                                        <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                        <td><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></td>
                                        <td class="fw-bold"><?php echo format_price($order['total_amount']); ?></td>
                                        <td>
                                            <?php 
                                            $badge_class = 'bg-secondary';
                                            if ($order['status'] === 'Pending') $badge_class = 'bg-warning text-dark';
                                            elseif ($order['status'] === 'Approved') $badge_class = 'bg-info';
                                            elseif ($order['status'] === 'Delivered') $badge_class = 'bg-success';
                                            elseif ($order['status'] === 'Rejected') $badge_class = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo $order['status']; ?></span>
                                        </td>
                                        <td>
                                            <?php if ($order['pay_status'] === 'Completed'): ?>
                                                <span class="badge bg-success">Paid</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4 text-end">
                                            <a href="manage_orders.php" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-edit me-1"></i>Process
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Chart / Quick Statistics Analysis -->
    <div class="col-lg-4">
        <div class="card card-custom h-100 bg-light border-0">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-0"><i class="fa-solid fa-chart-pie me-2 text-warning"></i>Seed Categorization</h5>
            </div>
            <div class="card-body text-center">
                <canvas id="categoryChart" style="max-height: 220px;"></canvas>
                <div class="mt-4 text-start">
                    <h6 class="fw-bold text-muted small"><i class="fa-solid fa-sliders me-1"></i>Quick Actions</h6>
                    <div class="d-grid gap-2 mt-2">
                        <a href="manage_seeds.php" class="btn btn-outline-success btn-sm text-start"><i class="fa-solid fa-plus me-2"></i>Add New Seed Variety</a>
                        <a href="manage_farmers.php" class="btn btn-outline-success btn-sm text-start"><i class="fa-solid fa-user-plus me-2"></i>Register New Farmer Profile</a>
                        <a href="reports.php?type=orders" class="btn btn-outline-primary btn-sm text-start"><i class="fa-solid fa-file-excel me-2"></i>Download Orders CSV</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================================================================= -->
<!-- ======================= DETAIL MODALS =========================== -->
<!-- ================================================================= -->

<!-- 1. FARMERS DETAIL MODAL -->
<div class="modal fade modal-dashboard" id="farmersModal" tabindex="-1" aria-labelledby="farmersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #1e4620, #2d6632);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-users fs-3 me-3 text-warning"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="farmersModalLabel">Registered Farmers Directory</h5>
                        <small class="text-white-50">Total <?php echo count($farmers_detailed); ?> registered farmer accounts</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle modal-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Farmer ID</th>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Address</th>
                                <th>Orders</th>
                                <th>Total Spend</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($farmers_detailed as $f): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#FM-<?php echo $f['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></strong>
                                    </td>
                                    <td><small><?php echo htmlspecialchars($f['email']); ?></small></td>
                                    <td><small><?php echo htmlspecialchars($f['phone']); ?></small></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars(substr($f['address'], 0, 30)) . (strlen($f['address']) > 30 ? '...' : ''); ?></small></td>
                                    <td><span class="badge bg-secondary"><?php echo $f['total_orders_count']; ?> orders</span></td>
                                    <td class="fw-bold text-success"><?php echo format_price($f['total_spent']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $f['status'] === 'Active' ? 'bg-success' : 'bg-danger'; ?>">
                                            <?php echo htmlspecialchars($f['status']); ?>
                                        </span>
                                    </td>
                                    <td><small class="text-muted"><?php echo date('d M Y', strtotime($f['created_at'])); ?></small></td>
                                    <td class="text-end">
                                        <a href="manage_farmers.php" class="btn btn-outline-success btn-sm py-1 px-2" title="Manage Farmer">
                                            <i class="fa-solid fa-user-gear"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="manage_farmers.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-users-gear me-1"></i>Open Farmers Management</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 2. SEED CATALOG DETAIL MODAL -->
<div class="modal fade modal-dashboard" id="seedsModal" tabindex="-1" aria-labelledby="seedsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #198754, #20c997);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-seedling fs-3 me-3 text-warning"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="seedsModalLabel">Seed Catalog & Inventory Stock</h5>
                        <small class="text-white-50">Total <?php echo count($seeds_detailed); ?> varieties available in catalog</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle modal-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Seed ID</th>
                                <th>Seed Name</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Variety</th>
                                <th>Unit Price</th>
                                <th>Current Stock</th>
                                <th>Threshold</th>
                                <th>Status</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($seeds_detailed as $s): ?>
                                <tr>
                                    <td class="fw-bold text-muted">#SD-<?php echo $s['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($s['name']); ?></strong>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($s['category']); ?></span></td>
                                    <td><small><?php echo htmlspecialchars($s['type']); ?></small></td>
                                    <td><small class="text-muted"><?php echo htmlspecialchars($s['variety']); ?></small></td>
                                    <td class="fw-bold"><?php echo format_price($s['unit_price']); ?></td>
                                    <td>
                                        <?php 
                                        $stock_val = $s['current_stock'] ?? $s['quantity'];
                                        $threshold = $s['low_stock_threshold'] ?? 10;
                                        if ($stock_val <= 0): ?>
                                            <span class="badge bg-danger">0 Out of Stock</span>
                                        <?php elseif ($stock_val <= $threshold): ?>
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i><?php echo $stock_val; ?> Low</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo $stock_val; ?> in stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?php echo $threshold; ?> units</small></td>
                                    <td>
                                        <span class="badge <?php echo $s['status'] === 'Available' ? 'bg-success' : 'bg-secondary'; ?>">
                                            <?php echo htmlspecialchars($s['status']); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="manage_seeds.php" class="btn btn-outline-success btn-sm py-1 px-2" title="Manage Seeds">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="manage_seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-boxes-stacked me-1"></i>Open Seeds Management</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 3. TOTAL ORDERS DETAIL MODAL -->
<div class="modal fade modal-dashboard" id="ordersModal" tabindex="-1" aria-labelledby="ordersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #17a2b8, #31d2f2);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-cart-shopping fs-3 me-3 text-white"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="ordersModalLabel">Total Placed Orders Overview</h5>
                        <small class="text-white-50">Total <?php echo count($all_orders_detailed); ?> orders recorded in the system</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle modal-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Order ID</th>
                                <th>Farmer</th>
                                <th>Seeds Ordered</th>
                                <th>Date</th>
                                <th>Total Amount</th>
                                <th>Order Status</th>
                                <th>Payment</th>
                                <th>Delivery</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_orders_detailed as $ord): ?>
                                <tr>
                                    <td class="fw-semibold">#SH-<?php echo $ord['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($ord['first_name'] . ' ' . $ord['last_name']); ?></strong>
                                        <small class="d-block text-muted"><?php echo htmlspecialchars($ord['farmer_phone']); ?></small>
                                    </td>
                                    <td><small><?php echo htmlspecialchars($ord['items_summary'] ?? 'N/A'); ?></small></td>
                                    <td><small><?php echo date('d M Y, h:i A', strtotime($ord['created_at'])); ?></small></td>
                                    <td class="fw-bold"><?php echo format_price($ord['total_amount']); ?></td>
                                    <td>
                                        <?php 
                                        $o_badge = 'bg-secondary';
                                        if ($ord['status'] === 'Pending') $o_badge = 'bg-warning text-dark';
                                        elseif ($ord['status'] === 'Approved') $o_badge = 'bg-info';
                                        elseif ($ord['status'] === 'Delivered') $o_badge = 'bg-success';
                                        elseif ($ord['status'] === 'Rejected') $o_badge = 'bg-danger';
                                        ?>
                                        <span class="badge <?php echo $o_badge; ?>"><?php echo $ord['status']; ?></span>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo ($ord['pay_status'] === 'Completed') ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                            <?php echo htmlspecialchars($ord['pay_method'] ?? 'N/A'); ?> (<?php echo $ord['pay_status'] ?? 'Pending'; ?>)
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($ord['del_status'] ?? 'Pending'); ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <a href="manage_orders.php" class="btn btn-outline-info btn-sm py-1 px-2" title="Manage Order">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="manage_orders.php" class="btn btn-info text-white btn-sm"><i class="fa-solid fa-list-check me-1"></i>Go to Orders Management</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 4. PENDING ORDERS DETAIL MODAL -->
<div class="modal fade modal-dashboard" id="pendingOrdersModal" tabindex="-1" aria-labelledby="pendingOrdersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #d68c2d, #f0ad4e);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-clock-rotate-left fs-3 me-3 text-white"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="pendingOrdersModalLabel">Pending Placement Requests</h5>
                        <small class="text-white-50">Total <?php echo count($pending_orders_detailed); ?> orders awaiting admin review and stock approval</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($pending_orders_detailed)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-circle-check text-success display-4 mb-3"></i>
                        <h5 class="fw-bold text-muted">All Caught Up!</h5>
                        <p class="text-muted">There are currently no pending orders requiring review.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle modal-datatable w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Farmer</th>
                                    <th>Seeds Requested</th>
                                    <th>Order Date</th>
                                    <th>Total Amount</th>
                                    <th>Payment Method</th>
                                    <th class="text-end">Quick Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_orders_detailed as $pord): ?>
                                    <tr>
                                        <td class="fw-semibold">#SH-<?php echo $pord['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($pord['first_name'] . ' ' . $pord['last_name']); ?></strong>
                                            <small class="d-block text-muted"><?php echo htmlspecialchars($pord['farmer_phone']); ?></small>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($pord['items_summary'] ?? 'N/A'); ?></small></td>
                                        <td><small><?php echo date('d M Y, h:i A', strtotime($pord['created_at'])); ?></small></td>
                                        <td class="fw-bold text-danger"><?php echo format_price($pord['total_amount']); ?></td>
                                        <td><span class="badge bg-secondary"><?php echo htmlspecialchars($pord['pay_method'] ?? 'N/A'); ?></span></td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                <a href="index.php?approve=<?php echo $pord['id']; ?>" class="btn btn-success" onclick="return confirm('Approve order #SH-<?php echo $pord['id']; ?> and deduct stock?')" title="Approve">
                                                    <i class="fa-solid fa-check me-1"></i>Approve
                                                </a>
                                                <a href="index.php?reject=<?php echo $pord['id']; ?>" class="btn btn-outline-danger" onclick="return confirm('Are you sure you want to reject order #SH-<?php echo $pord['id']; ?>?')" title="Reject">
                                                    <i class="fa-solid fa-ban me-1"></i>Reject
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="manage_orders.php?status=Pending" class="btn btn-warning text-dark fw-bold btn-sm"><i class="fa-solid fa-filter me-1"></i>View All Pending in Orders Page</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 5. DELIVERED ORDERS DETAIL MODAL -->
<div class="modal fade modal-dashboard" id="deliveredOrdersModal" tabindex="-1" aria-labelledby="deliveredOrdersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #0f766e, #14b8a6);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-truck-fast fs-3 me-3 text-white"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="deliveredOrdersModalLabel">Completed Deliveries</h5>
                        <small class="text-white-50">Total <?php echo count($delivered_orders_detailed); ?> successfully fulfilled shipments</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php if (empty($delivered_orders_detailed)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-truck text-muted display-4 mb-3"></i>
                        <p class="text-muted">No orders marked as Delivered yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle modal-datatable w-100">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Farmer</th>
                                    <th>Seeds Delivered</th>
                                    <th>Total Value</th>
                                    <th>Order Date</th>
                                    <th>Delivered Date</th>
                                    <th>Logistics Notes</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($delivered_orders_detailed as $dord): ?>
                                    <tr>
                                        <td class="fw-semibold">#SH-<?php echo $dord['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($dord['first_name'] . ' ' . $dord['last_name']); ?></strong>
                                            <small class="d-block text-muted"><?php echo htmlspecialchars($dord['farmer_phone']); ?></small>
                                        </td>
                                        <td><small><?php echo htmlspecialchars($dord['items_summary'] ?? 'N/A'); ?></small></td>
                                        <td class="fw-bold text-success"><?php echo format_price($dord['total_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo date('d M Y', strtotime($dord['created_at'])); ?></small></td>
                                        <td>
                                            <span class="badge bg-success">
                                                <i class="fa-solid fa-calendar-check me-1"></i><?php echo !empty($dord['delivery_date']) ? date('d M Y', strtotime($dord['delivery_date'])) : 'Delivered'; ?>
                                            </span>
                                        </td>
                                        <td><small class="text-muted"><?php echo htmlspecialchars($dord['tracker_notes'] ?? 'Standard delivery'); ?></small></td>
                                        <td class="text-end">
                                            <a href="manage_orders.php" class="btn btn-outline-success btn-sm py-1 px-2" title="View in Orders">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="manage_orders.php?status=Delivered" class="btn btn-success btn-sm"><i class="fa-solid fa-truck-ramp-box me-1"></i>View All Delivered in Orders Page</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 6. REVENUE & FINANCIAL BREAKDOWN MODAL -->
<div class="modal fade modal-dashboard" id="revenueModal" tabindex="-1" aria-labelledby="revenueModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header text-white" style="background: linear-gradient(135deg, #dc3545, #ea868f);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-indian-rupee-sign fs-3 me-3 text-white"></i>
                    <div>
                        <h5 class="modal-title fw-bold text-white mb-0" id="revenueModalLabel">Revenue & Financial Settlement Ledger</h5>
                        <small class="text-white-50">Detailed collection records, breakdown by payment method & orders</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <!-- Summary Metrics Ribbon -->
                <div class="row g-3 mb-4">
                    <div class="col-md-3 col-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold">Total Revenue</small>
                            <h4 class="fw-bold text-danger mb-0 mt-1"><?php echo format_price($total_revenue); ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-money-bill-wave text-success me-1"></i>Cash / COD</small>
                            <h4 class="fw-bold text-success mb-0 mt-1"><?php echo format_price($cash_revenue); ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-qrcode text-info me-1"></i>UPI / QR</small>
                            <h4 class="fw-bold text-info mb-0 mt-1"><?php echo format_price($upi_revenue); ?></h4>
                        </div>
                    </div>
                    <div class="col-md-3 col-6">
                        <div class="summary-pill-box text-center">
                            <small class="text-muted text-uppercase fw-bold"><i class="fa-solid fa-credit-card text-primary me-1"></i>Card / NetBanking</small>
                            <h4 class="fw-bold text-primary mb-0 mt-1"><?php echo format_price($card_revenue); ?></h4>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle modal-datatable w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Payment ID</th>
                                <th>Order Ref</th>
                                <th>Farmer Name</th>
                                <th>Payment Method</th>
                                <th>Amount Collected</th>
                                <th>Payment Status</th>
                                <th>Transaction Ref</th>
                                <th>Settled Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($revenue_detailed as $rev): ?>
                                <tr>
                                    <td class="fw-semibold">#PAY-<?php echo $rev['id']; ?></td>
                                    <td><span class="badge bg-light text-dark border">#SH-<?php echo $rev['order_id']; ?></span></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']); ?></strong>
                                        <small class="d-block text-muted"><?php echo htmlspecialchars($rev['farmer_phone']); ?></small>
                                    </td>
                                    <td>
                                        <?php 
                                        $method_icon = 'fa-money-bill';
                                        if ($rev['method'] === 'UPI') $method_icon = 'fa-qrcode';
                                        elseif ($rev['method'] === 'Card') $method_icon = 'fa-credit-card';
                                        ?>
                                        <span class="badge bg-secondary"><i class="fa-solid <?php echo $method_icon; ?> me-1"></i><?php echo htmlspecialchars($rev['method']); ?></span>
                                    </td>
                                    <td class="fw-bold text-success"><?php echo format_price($rev['amount']); ?></td>
                                    <td>
                                        <span class="badge <?php echo $rev['status'] === 'Completed' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                                            <?php echo htmlspecialchars($rev['status']); ?>
                                        </span>
                                    </td>
                                    <td><small class="font-monospace text-muted"><?php echo !empty($rev['transaction_id']) ? htmlspecialchars($rev['transaction_id']) : 'TXN-' . str_pad($rev['id'], 6, '0', STR_PAD_LEFT); ?></small></td>
                                    <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($rev['created_at'])); ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light d-flex justify-content-between">
                <a href="reports.php?type=payments" class="btn btn-danger btn-sm"><i class="fa-solid fa-file-invoice-dollar me-1"></i>Open Full Revenue & Payments Report</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Chart JS Library & Modal DataTables Integration -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    <?php
    // Fetch count of seeds per category for chart
    try {
        $stmt = $pdo->query("SELECT category, COUNT(id) AS seed_count FROM seeds GROUP BY category");
        $chart_data = $stmt->fetchAll();
        
        $labels = [];
        $counts = [];
        foreach ($chart_data as $data) {
            $labels[] = $data['category'];
            $counts[] = $data['seed_count'];
        }
    } catch (PDOException $e) {
        $labels = [];
        $counts = [];
    }
    ?>
    
    const chartElem = document.getElementById('categoryChart');
    if (chartElem) {
        const ctx = chartElem.getContext('2d');
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode($labels); ?>,
                datasets: [{
                    data: <?php echo json_encode($counts); ?>,
                    backgroundColor: [
                        '#1e4620',
                        '#d68c2d',
                        '#dc3545',
                        '#17a2b8',
                        '#0f766e',
                        '#6f42c1'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    }
                }
            }
        });
    }

    // Initialize DataTables on on-page explorer tabs
    $('.datatable-init').each(function() {
        if (!$.fn.DataTable.isDataTable(this)) {
            $(this).DataTable({
                pageLength: 5,
                lengthMenu: [5, 10, 25, 50],
                order: [[ 0, "desc" ]],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search records..."
                }
            });
        }
    });

    // Re-adjust columns when tabs switch
    $('button[data-bs-toggle="pill"]').on('shown.bs.tab', function (e) {
        $.fn.dataTable.tables({ visible: true, api: true }).columns.adjust().responsive.recalc();
    });

    // Initialize DataTables on Modals with automatic column width adjustment
    $('.modal').on('shown.bs.modal', function () {
        $(this).find('.modal-datatable').each(function() {
            if ($.fn.DataTable.isDataTable(this)) {
                $(this).DataTable().columns.adjust().responsive.recalc();
            } else {
                $(this).DataTable({
                    pageLength: 5,
                    lengthMenu: [5, 10, 25, 50],
                    order: [[ 0, "desc" ]],
                    language: {
                        search: "_INPUT_",
                        searchPlaceholder: "Search records..."
                    }
                });
            }
        });
    });

    // Card click: Also activates tab when user clicks card
    $('.clickable-card').on('click', function(e) {
        const tabTarget = $(this).data('tab-target');
        if (tabTarget) {
            const tabBtnId = tabTarget.replace('#tab-', '#pills-') + '-tab';
            const tabBtn = document.querySelector(tabBtnId);
            if (tabBtn) {
                const tab = new bootstrap.Tab(tabBtn);
                tab.show();
            }
        }
    });

    // Deep Linking: Auto-activate Tab or Modal from URL (?view=... or #...)
    const urlParams = new URLSearchParams(window.location.search);
    const viewParam = urlParams.get('view') || window.location.hash.replace('#', '');
    
    if (viewParam) {
        const viewMap = {
            'farmers': { tab: '#pills-farmers-tab', modal: '#farmersModal' },
            'farmer': { tab: '#pills-farmers-tab', modal: '#farmersModal' },
            'seeds': { tab: '#pills-seeds-tab', modal: '#seedsModal' },
            'catalog': { tab: '#pills-seeds-tab', modal: '#seedsModal' },
            'orders': { tab: '#pills-orders-tab', modal: '#ordersModal' },
            'order': { tab: '#pills-orders-tab', modal: '#ordersModal' },
            'pending': { tab: '#pills-pending-tab', modal: '#pendingOrdersModal' },
            'delivered': { tab: '#pills-delivered-tab', modal: '#deliveredOrdersModal' },
            'delivery': { tab: '#pills-delivered-tab', modal: '#deliveredOrdersModal' },
            'revenue': { tab: '#pills-revenue-tab', modal: '#revenueModal' }
        };

        const target = viewMap[viewParam.toLowerCase()];
        if (target) {
            // Activate the corresponding tab
            const tabBtn = document.querySelector(target.tab);
            if (tabBtn) {
                const tab = new bootstrap.Tab(tabBtn);
                tab.show();
                tabBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    }
});
</script>

<?php include_once '../includes/footer.php'; ?>
