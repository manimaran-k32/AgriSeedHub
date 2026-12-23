<?php
$page_title = "Farmer Dashboard";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login check
check_farmer();

$farmer_id = $_SESSION['farmer_id'];

// Fetch Summary Stats & Detailed Data
try {
    // 1. Total Orders Booked
    $stmt = $pdo->prepare("SELECT COUNT(id) AS total_orders FROM orders WHERE farmer_id = ?");
    $stmt->execute([$farmer_id]);
    $total_orders = $stmt->fetch()['total_orders'] ?? 0;

    // 2. Total Spendings (Non-rejected orders)
    $stmt = $pdo->prepare("SELECT SUM(total_amount) AS total_spent FROM orders WHERE farmer_id = ? AND status != 'Rejected'");
    $stmt->execute([$farmer_id]);
    $total_spent = $stmt->fetch()['total_spent'] ?? 0;

    // 3. Pending Approvals
    $stmt = $pdo->prepare("SELECT COUNT(id) AS pending FROM orders WHERE farmer_id = ? AND status = 'Pending'");
    $stmt->execute([$farmer_id]);
    $pending_orders = $stmt->fetch()['pending'] ?? 0;

    // 4. Delivered
    $stmt = $pdo->prepare("SELECT COUNT(id) AS delivered FROM orders WHERE farmer_id = ? AND status = 'Delivered'");
    $stmt->execute([$farmer_id]);
    $delivered_orders = $stmt->fetch()['delivered'] ?? 0;

    // 5. Total Catalog Seeds Available
    $stmt = $pdo->query("SELECT COUNT(id) AS total_seeds FROM seeds WHERE status = 'Available'");
    $total_seeds = $stmt->fetch()['total_seeds'] ?? 0;

    // 6. Recent Orders (limit 5)
    $stmt = $pdo->prepare("SELECT o.*, 
                                  p.method AS pay_method, p.status AS pay_status,
                                  d.status AS del_status,
                                  (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_name,
                                  (SELECT GROUP_CONCAT(s.variety SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_variety,
                                  (SELECT SUM(oi.quantity) 
                                   FROM order_items oi 
                                   WHERE oi.order_id = o.id) AS quantity
                           FROM orders o 
                           LEFT JOIN payments p ON o.id = p.order_id 
                           LEFT JOIN deliveries d ON o.id = d.order_id
                           WHERE o.farmer_id = ? 
                           ORDER BY o.created_at DESC LIMIT 5");
    $stmt->execute([$farmer_id]);
    $recent_orders = $stmt->fetchAll();

    // ================= Detailed Datasets for Modals & Interactive Tabs =================

    // 1. Detailed All Orders List (with items, payment, and delivery)
    $stmt = $pdo->prepare("SELECT o.*, 
                                  p.method AS pay_method, p.status AS pay_status, p.transaction_id,
                                  d.status AS del_status, d.delivery_date, d.tracker_notes,
                                  (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_name,
                                  (SELECT GROUP_CONCAT(s.variety SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_variety,
                                  (SELECT SUM(oi.quantity) 
                                   FROM order_items oi 
                                   WHERE oi.order_id = o.id) AS quantity
                           FROM orders o
                           LEFT JOIN payments p ON o.id = p.order_id
                           LEFT JOIN deliveries d ON o.id = d.order_id
                           WHERE o.farmer_id = ?
                           ORDER BY o.created_at DESC");
    $stmt->execute([$farmer_id]);
    $all_orders_detailed = $stmt->fetchAll();

    // 2. Detailed Total Spent / Expenditure Breakdown (Non-rejected orders)
    $stmt = $pdo->prepare("SELECT o.*, 
                                  p.method AS pay_method, p.status AS pay_status, p.transaction_id,
                                  d.status AS del_status,
                                  (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_name,
                                  (SELECT GROUP_CONCAT(s.variety SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_variety,
                                  (SELECT SUM(oi.quantity) 
                                   FROM order_items oi 
                                   WHERE oi.order_id = o.id) AS quantity
                           FROM orders o
                           LEFT JOIN payments p ON o.id = p.order_id
                           LEFT JOIN deliveries d ON o.id = d.order_id
                           WHERE o.farmer_id = ? AND o.status != 'Rejected'
                           ORDER BY o.created_at DESC");
    $stmt->execute([$farmer_id]);
    $spent_orders_detailed = $stmt->fetchAll();

    // 3. Detailed Pending Orders List
    $stmt = $pdo->prepare("SELECT o.*, 
                                  p.method AS pay_method, p.status AS pay_status,
                                  d.status AS del_status,
                                  (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_name,
                                  (SELECT GROUP_CONCAT(s.variety SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_variety,
                                  (SELECT SUM(oi.quantity) 
                                   FROM order_items oi 
                                   WHERE oi.order_id = o.id) AS quantity
                           FROM orders o
                           LEFT JOIN payments p ON o.id = p.order_id
                           LEFT JOIN deliveries d ON o.id = d.order_id
                           WHERE o.farmer_id = ? AND o.status = 'Pending'
                           ORDER BY o.created_at DESC");
    $stmt->execute([$farmer_id]);
    $pending_orders_detailed = $stmt->fetchAll();

    // 4. Detailed Delivered Orders List
    $stmt = $pdo->prepare("SELECT o.*, 
                                  p.method AS pay_method, p.status AS pay_status,
                                  d.status AS del_status, d.delivery_date, d.tracker_notes,
                                  (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_name,
                                  (SELECT GROUP_CONCAT(s.variety SEPARATOR ', ') 
                                   FROM order_items oi 
                                   JOIN seeds s ON oi.seed_id = s.id 
                                   WHERE oi.order_id = o.id) AS seed_variety,
                                  (SELECT SUM(oi.quantity) 
                                   FROM order_items oi 
                                   WHERE oi.order_id = o.id) AS quantity
                           FROM orders o
                           LEFT JOIN payments p ON o.id = p.order_id
                           LEFT JOIN deliveries d ON o.id = d.order_id
                           WHERE o.farmer_id = ? AND o.status = 'Delivered'
                           ORDER BY o.created_at DESC");
    $stmt->execute([$farmer_id]);
    $delivered_orders_detailed = $stmt->fetchAll();

    // 5. Seed Catalog (Available Seeds with Stock)
    $stmt = $pdo->query("SELECT s.*, st.current_stock, st.low_stock_threshold 
                         FROM seeds s 
                         LEFT JOIN stock st ON s.id = st.seed_id 
                         WHERE s.status = 'Available'
                         ORDER BY s.name ASC");
    $catalog_seeds_detailed = $stmt->fetchAll();

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

include_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-8">
        <div class="d-flex align-items-center">
            <div class="avatar-badge me-3 fs-4" style="width: 48px; height: 48px;">
                <i class="fa-solid fa-user"></i>
            </div>
            <div>
                <h2 class="mb-0 text-primary fw-bold">
                    Welcome, <?php echo htmlspecialchars($_SESSION['farmer_name'] ?? 'Farmer'); ?>!
                </h2>
                <p class="text-muted mb-0">Overview of your activity, orders, and seed catalog in Agri Seed Hub System</p>
            </div>
        </div>
    </div>
    <div class="col-md-4 text-md-end mt-3 mt-md-0">
        <a href="seeds.php" class="btn btn-primary-custom shadow-sm"><i class="fa-solid fa-leaf me-2"></i>Book New Seeds</a>
        <a href="history.php" class="btn btn-outline-success ms-1 shadow-sm"><i class="fa-solid fa-receipt me-1"></i>All Orders</a>
    </div>
</div>

<!-- Clickable Stats Cards Grid -->
<div class="row g-3 mb-4">
    <!-- 1. Total Orders Card -->
    <div class="col-xl-3 col-sm-6">
        <div class="dashboard-card clickable-card card-primary-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#ordersModal" data-tab-target="#tab-orders" role="button" tabindex="0" title="Click to view all your Orders">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Total Orders</h6>
                <span class="badge bg-light text-success fw-bold">All Bookings</span>
            </div>
            <h2 class="display-6 fw-bold mb-0 text-white"><?php echo $total_orders; ?></h2>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="card-click-hint"><i class="fa-solid fa-cart-shopping me-1"></i>Click to View Details</span>
            </div>
            <i class="fa-solid fa-cart-shopping card-icon"></i>
        </div>
    </div>

    <!-- 2. Total Spent Card -->
    <div class="col-xl-3 col-sm-6">
        <div class="dashboard-card clickable-card card-success-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#spentModal" data-tab-target="#tab-spent" role="button" tabindex="0" title="Click to view Spending & Payment details">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Total Spent</h6>
                <span class="badge bg-light text-success fw-bold">Expenditure</span>
            </div>
            <h2 class="display-6 fw-bold mb-0 text-white"><?php echo format_price($total_spent); ?></h2>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="card-click-hint"><i class="fa-solid fa-indian-rupee-sign me-1"></i>Click to View Ledger</span>
            </div>
            <i class="fa-solid fa-indian-rupee-sign card-icon"></i>
        </div>
    </div>

    <!-- 3. Pending Orders Card -->
    <div class="col-xl-3 col-sm-6">
        <div class="dashboard-card clickable-card card-amber-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#pendingOrdersModal" data-tab-target="#tab-pending" role="button" tabindex="0" title="Click to view Pending Orders">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Pending Orders</h6>
                <?php if ($pending_orders > 0): ?>
                    <span class="badge bg-danger pulse-badge fw-bold">In Progress</span>
                <?php else: ?>
                    <span class="badge bg-light text-dark fw-bold">0 Pending</span>
                <?php endif; ?>
            </div>
            <h2 class="display-6 fw-bold mb-0 text-white"><?php echo $pending_orders; ?></h2>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="card-click-hint"><i class="fa-solid fa-clock me-1"></i>Click to View Pending</span>
            </div>
            <i class="fa-solid fa-clock card-icon"></i>
        </div>
    </div>

    <!-- 4. Delivered Orders Card -->
    <div class="col-xl-3 col-sm-6">
        <div class="dashboard-card clickable-card card-teal-gradient p-3 h-100" data-bs-toggle="modal" data-bs-target="#deliveredOrdersModal" data-tab-target="#tab-delivered" role="button" tabindex="0" title="Click to view Delivered Shipments">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="text-white-50 small text-uppercase mb-1">Delivered</h6>
                <span class="badge bg-light text-teal fw-bold">Completed</span>
            </div>
            <h2 class="display-6 fw-bold mb-0 text-white"><?php echo $delivered_orders; ?></h2>
            <div class="d-flex justify-content-between align-items-center mt-2">
                <span class="card-click-hint"><i class="fa-solid fa-truck-fast me-1"></i>Click to View Delivery</span>
            </div>
            <i class="fa-solid fa-circle-check card-icon"></i>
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
                <h5 class="mb-0 fw-bold">Interactive Dashboard Explorer</h5>
                <small class="text-muted">Click any metric card above or select a tab below to explore full details</small>
            </div>
        </div>
        <div>
            <!-- Navigation Tab Pills -->
            <ul class="nav nav-pills dashboard-nav-pills mb-0" id="farmerExplorerTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="pills-orders-tab" data-bs-toggle="pill" data-bs-target="#tab-orders" type="button" role="tab">
                        <i class="fa-solid fa-cart-shopping me-1"></i>All Orders <span class="badge bg-light text-dark"><?php echo $total_orders; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-spent-tab" data-bs-toggle="pill" data-bs-target="#tab-spent" type="button" role="tab">
                        <i class="fa-solid fa-indian-rupee-sign me-1"></i>Total Spent <span class="badge bg-light text-dark"><?php echo format_price($total_spent); ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-pending-tab" data-bs-toggle="pill" data-bs-target="#tab-pending" type="button" role="tab">
                        <i class="fa-solid fa-clock me-1"></i>Pending <span class="badge bg-warning text-dark"><?php echo $pending_orders; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-delivered-tab" data-bs-toggle="pill" data-bs-target="#tab-delivered" type="button" role="tab">
                        <i class="fa-solid fa-truck-fast me-1"></i>Delivered <span class="badge bg-light text-dark"><?php echo $delivered_orders; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="pills-catalog-tab" data-bs-toggle="pill" data-bs-target="#tab-catalog" type="button" role="tab">
                        <i class="fa-solid fa-seedling me-1"></i>Seed Catalog <span class="badge bg-light text-dark"><?php echo $total_seeds; ?></span>
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <div class="card-body p-4">
        <div class="tab-content" id="farmerExplorerTabContent">

            <!-- ================= TAB 1: ALL ORDERS ================= -->
            <div class="tab-pane fade show active" id="tab-orders" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-cart-shopping me-2"></i>All Your Orders (<?php echo count($all_orders_detailed); ?>)</h6>
                    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#ordersModal">
                        <i class="fa-solid fa-expand me-1"></i>Open in Modal
                    </button>
                </div>

                <?php if (empty($all_orders_detailed)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-basket-shopping text-muted display-4 mb-3"></i>
                        <h6 class="fw-bold text-muted">You have not placed any orders yet.</h6>
                        <p class="small text-muted mb-3">Explore our high-yield certified seed varieties and book your first order today!</p>
                        <a href="seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-leaf me-1"></i>Browse Seed Catalog</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle tab-datatable" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item Details</th>
                                    <th>Quantity</th>
                                    <th>Total Amount</th>
                                    <th>Order Status</th>
                                    <th>Payment Status</th>
                                    <th>Delivery Status</th>
                                    <th>Date</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_orders_detailed as $o): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $o['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($o['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($o['seed_variety'])): ?>
                                                <br><small class="text-muted"><i class="fa-solid fa-tag me-1"></i><?php echo htmlspecialchars($o['seed_variety']); ?> (<?php echo htmlspecialchars($o['seed_category'] ?? ''); ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($o['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($o['total_amount']); ?></td>
                                        <td>
                                            <?php 
                                            $st_badge = 'bg-secondary';
                                            if ($o['status'] === 'Pending') $st_badge = 'bg-warning text-dark';
                                            elseif ($o['status'] === 'Approved') $st_badge = 'bg-info';
                                            elseif ($o['status'] === 'Delivered') $st_badge = 'bg-success';
                                            elseif ($o['status'] === 'Rejected') $st_badge = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $st_badge; ?>"><?php echo htmlspecialchars($o['status']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($o['pay_status'] === 'Completed'): ?>
                                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Paid (<?php echo htmlspecialchars($o['pay_method'] ?? 'Online'); ?>)</span>
                                            <?php elseif ($o['pay_status'] === 'Failed'): ?>
                                                <span class="badge bg-danger">Failed</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pending (<?php echo htmlspecialchars($o['pay_method'] ?? 'Cash'); ?>)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $del_b = 'bg-secondary';
                                            if ($o['del_status'] === 'Pending') $del_b = 'bg-warning text-dark';
                                            elseif ($o['del_status'] === 'Packed') $del_b = 'bg-info';
                                            elseif ($o['del_status'] === 'Shipped') $del_b = 'bg-primary';
                                            elseif ($o['del_status'] === 'Delivered') $del_b = 'bg-success';
                                            ?>
                                            <span class="badge <?php echo $del_b; ?>"><?php echo htmlspecialchars($o['del_status'] ?? 'Pending'); ?></span>
                                        </td>
                                        <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></small></td>
                                        <td class="text-end">
                                            <a href="order_success.php?order_id=<?php echo $o['id']; ?>" class="btn btn-outline-primary btn-sm me-1" title="View Payment & Order Receipt">
                                                <i class="fa-solid fa-circle-check me-1"></i>Receipt
                                            </a>
                                            <a href="history.php?view_order=<?php echo $o['id']; ?>" class="btn btn-outline-success btn-sm" title="View Invoice & Track">
                                                <i class="fa-solid fa-receipt me-1"></i>Details
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================= TAB 2: TOTAL SPENT ================= -->
            <div class="tab-pane fade" id="tab-spent" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-success"><i class="fa-solid fa-wallet me-2"></i>Expenditure Ledger (<?php echo format_price($total_spent); ?>)</h6>
                    <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#spentModal">
                        <i class="fa-solid fa-expand me-1"></i>Open in Modal
                    </button>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="summary-pill-box">
                            <span class="text-muted small text-uppercase">Total Spendings</span>
                            <h4 class="fw-bold text-success mb-0"><?php echo format_price($total_spent); ?></h4>
                            <small class="text-muted">For all confirmed and delivered orders</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-pill-box">
                            <span class="text-muted small text-uppercase">Successful Purchases</span>
                            <h4 class="fw-bold text-primary mb-0"><?php echo count($spent_orders_detailed); ?> Orders</h4>
                            <small class="text-muted">Total active order volume</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-pill-box">
                            <span class="text-muted small text-uppercase">Average Cost Per Order</span>
                            <h4 class="fw-bold text-dark mb-0">
                                <?php echo count($spent_orders_detailed) > 0 ? format_price($total_spent / count($spent_orders_detailed)) : '₹0.00'; ?>
                            </h4>
                            <small class="text-muted">Avg investment per order</small>
                        </div>
                    </div>
                </div>

                <?php if (empty($spent_orders_detailed)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-receipt display-5 mb-2"></i>
                        <p>No confirmed transactions yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle tab-datatable" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Quantity</th>
                                    <th>Amount Paid</th>
                                    <th>Payment Method</th>
                                    <th>Payment Status</th>
                                    <th>Order Status</th>
                                    <th>Transaction Date</th>
                                    <th class="text-end">Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($spent_orders_detailed as $sp): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $sp['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($sp['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($sp['seed_variety'])): ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($sp['seed_variety']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($sp['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($sp['total_amount']); ?></td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <i class="fa-solid fa-credit-card me-1 text-primary"></i><?php echo htmlspecialchars($sp['pay_method'] ?? 'Cash'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($sp['pay_status'] === 'Completed'): ?>
                                                <span class="badge bg-success">Paid</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark"><?php echo htmlspecialchars($sp['pay_status'] ?? 'Pending'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info"><?php echo htmlspecialchars($sp['status']); ?></span>
                                        </td>
                                        <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($sp['created_at'])); ?></small></td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $sp['id']; ?>" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-print me-1"></i>Invoice
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================= TAB 3: PENDING ORDERS ================= -->
            <div class="tab-pane fade" id="tab-pending" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-warning"><i class="fa-solid fa-clock me-2"></i>Pending Orders Awaiting Approval (<?php echo count($pending_orders_detailed); ?>)</h6>
                    <button class="btn btn-outline-warning btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#pendingOrdersModal">
                        <i class="fa-solid fa-expand me-1"></i>Open in Modal
                    </button>
                </div>

                <div class="alert alert-warning border-0 bg-warning-subtle d-flex align-items-center mb-4" role="alert">
                    <i class="fa-solid fa-circle-info fs-4 me-3 text-warning"></i>
                    <div>
                        <strong>Order Verification in Progress:</strong> Orders are verified and approved by the Agricultural Administrator before dispatch. You can track status updates live here.
                    </div>
                </div>

                <?php if (empty($pending_orders_detailed)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-circle-check text-success display-4 mb-3"></i>
                        <h6 class="fw-bold text-dark">No Pending Orders!</h6>
                        <p class="text-muted small">All your orders have been approved or processed.</p>
                        <a href="seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-leaf me-1"></i>Book New Seeds</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle tab-datatable" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Quantity</th>
                                    <th>Total Amount</th>
                                    <th>Booking Date</th>
                                    <th>Payment Mode</th>
                                    <th>Current Stage</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_orders_detailed as $po): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $po['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($po['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($po['seed_variety'])): ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($po['seed_variety']); ?> (<?php echo htmlspecialchars($po['seed_category'] ?? ''); ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($po['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($po['total_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($po['created_at'])); ?></small></td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($po['pay_method'] ?? 'Cash'); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-hourglass-half me-1"></i>Awaiting Admin Approval</span>
                                        </td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $po['id']; ?>" class="btn btn-outline-warning btn-sm text-dark">
                                                <i class="fa-solid fa-eye me-1"></i>Track Details
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================= TAB 4: DELIVERED ORDERS ================= -->
            <div class="tab-pane fade" id="tab-delivered" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-success"><i class="fa-solid fa-truck-fast me-2"></i>Completed Deliveries (<?php echo count($delivered_orders_detailed); ?>)</h6>
                    <button class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#deliveredOrdersModal">
                        <i class="fa-solid fa-expand me-1"></i>Open in Modal
                    </button>
                </div>

                <?php if (empty($delivered_orders_detailed)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-truck-ramp-box display-4 mb-3"></i>
                        <h6 class="fw-bold">No Completed Deliveries Yet</h6>
                        <p class="small">Once your seeds are dispatched and delivered to your farm, they will be listed here.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle tab-datatable" style="width:100%">
                            <thead class="table-light">
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Quantity</th>
                                    <th>Total Amount</th>
                                    <th>Order Date</th>
                                    <th>Delivered On</th>
                                    <th>Logistics / Notes</th>
                                    <th>Status</th>
                                    <th class="text-end">Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($delivered_orders_detailed as $del): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $del['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($del['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($del['seed_variety'])): ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($del['seed_variety']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($del['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($del['total_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo date('d M Y', strtotime($del['created_at'])); ?></small></td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="fa-solid fa-calendar-check me-1"></i>
                                                <?php echo !empty($del['delivery_date']) ? date('d M Y', strtotime($del['delivery_date'])) : 'Delivered'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted"><?php echo !empty($del['tracker_notes']) ? htmlspecialchars($del['tracker_notes']) : 'Delivered to farm'; ?></small>
                                        </td>
                                        <td><span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Fulfilled</span></td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $del['id']; ?>" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-print me-1"></i>Invoice
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ================= TAB 5: SEED CATALOG ================= -->
            <div class="tab-pane fade" id="tab-catalog" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="fw-bold mb-0 text-primary"><i class="fa-solid fa-seedling me-2"></i>Certified Seed Catalog (<?php echo count($catalog_seeds_detailed); ?> Available)</h6>
                    <div>
                        <button class="btn btn-outline-primary btn-sm me-2" data-bs-toggle="modal" data-bs-target="#catalogModal">
                            <i class="fa-solid fa-expand me-1"></i>Open in Modal
                        </button>
                        <a href="seeds.php" class="btn btn-primary-custom btn-sm">
                            <i class="fa-solid fa-arrow-up-right-from-square me-1"></i>Full Catalog Page
                        </a>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle tab-datatable" style="width:100%">
                        <thead class="table-light">
                            <tr>
                                <th>Seed Variety</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Unit Price</th>
                                <th>Available Stock</th>
                                <th>Mfg / Exp Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($catalog_seeds_detailed as $seed): ?>
                                <tr>
                                    <td>
                                        <strong class="text-primary"><?php echo htmlspecialchars($seed['name']); ?></strong>
                                        <br><small class="text-muted"><i class="fa-solid fa-tag me-1"></i>Variety: <?php echo htmlspecialchars($seed['variety']); ?></small>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($seed['category']); ?></span></td>
                                    <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo htmlspecialchars($seed['type']); ?></span></td>
                                    <td class="fw-bold text-success"><?php echo format_price($seed['unit_price']); ?> / unit</td>
                                    <td>
                                        <?php if (($seed['current_stock'] ?? 0) <= ($seed['low_stock_threshold'] ?? 10)): ?>
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i><?php echo intval($seed['current_stock'] ?? 0); ?> left</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fa-solid fa-boxes-stacked me-1"></i><?php echo intval($seed['current_stock'] ?? 0); ?> in Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted">Exp: <?php echo date('M Y', strtotime($seed['exp_date'])); ?></small>
                                    </td>
                                    <td class="text-end">
                                        <a href="seeds.php" class="btn btn-sm btn-primary-custom">
                                            <i class="fa-solid fa-cart-plus me-1"></i>Book Now
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Quick Navigation / Info Box -->
<div class="row g-4 mb-4">
    <div class="col-lg-8">
        <div class="card card-custom h-100 shadow-sm border-0">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-history me-2 text-warning"></i>Recent Bookings Summary</h5>
                <a href="history.php" class="small text-success text-decoration-none fw-bold">View All History <i class="fa-solid fa-arrow-right ms-1"></i></a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recent_orders)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-basket-shopping text-muted display-4 mb-3"></i>
                        <p class="text-muted">You have not placed any orders yet.</p>
                        <a href="seeds.php" class="btn btn-primary-custom btn-sm">Browse Seed Catalog</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Date</th>
                                    <th>Total Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th class="pe-4 text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_orders as $order): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold text-primary">#SH-<?php echo $order['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($order['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($order['seed_variety'])): ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($order['seed_variety']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></td>
                                        <td class="fw-bold text-success"><?php echo format_price($order['total_amount']); ?></td>
                                        <td>
                                            <?php 
                                            $badge_class = 'bg-secondary';
                                            if ($order['status'] === 'Pending') $badge_class = 'bg-warning text-dark';
                                            elseif ($order['status'] === 'Approved') $badge_class = 'bg-info';
                                            elseif ($order['status'] === 'Delivered') $badge_class = 'bg-success';
                                            elseif ($order['status'] === 'Rejected') $badge_class = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($order['status']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($order['pay_status'] === 'Completed'): ?>
                                                <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i>Paid</span>
                                            <?php elseif ($order['pay_status'] === 'Failed'): ?>
                                                <span class="badge bg-danger">Failed</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="pe-4 text-end">
                                            <a href="history.php?view_order=<?php echo $order['id']; ?>" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-eye me-1"></i>Details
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

    <!-- Quick Navigation / Sowing Advice -->
    <div class="col-lg-4">
        <div class="card card-custom h-100 bg-white border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-compass me-2 text-warning"></i>Quick Farmer Hub</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush bg-transparent">
                    <a href="profile.php" class="list-group-item list-group-item-action bg-transparent py-3 border-0 d-flex align-items-center">
                        <i class="fa-solid fa-user-circle text-success fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold">My Profile</h6>
                            <small class="text-muted">Update phone and delivery address</small>
                        </div>
                    </a>
                    <a href="seeds.php" class="list-group-item list-group-item-action bg-transparent py-3 border-0 d-flex align-items-center">
                        <i class="fa-solid fa-seedling text-success fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold">Seed Catalog</h6>
                            <small class="text-muted">Explore fresh hybrid & organic stocks</small>
                        </div>
                    </a>
                    <a href="history.php" class="list-group-item list-group-item-action bg-transparent py-3 border-0 d-flex align-items-center">
                        <i class="fa-solid fa-truck text-success fs-3 me-3"></i>
                        <div>
                            <h6 class="mb-0 fw-bold">Track Shipments</h6>
                            <small class="text-muted">Live delivery status & digital invoice</small>
                        </div>
                    </a>
                </div>
                <div class="alert alert-success mt-4 mb-0 small" role="alert">
                    <h6 class="alert-heading fw-bold mb-1"><i class="fa-solid fa-circle-info me-1"></i>Seed Sowing Tips</h6>
                    Before sowing your seeds, ensure the nursery bed has been prepared with organic compost. Maintain optimal moisture levels during initial germination!
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================================================================= -->
<!-- ======================= MODAL POPUPS ============================= -->
<!-- ================================================================= -->

<!-- 1. TOTAL ORDERS MODAL -->
<div class="modal fade modal-dashboard" id="ordersModal" tabindex="-1" aria-labelledby="ordersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-cart-shopping fs-4 me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="ordersModalLabel">Total Orders Summary</h5>
                        <small class="text-white-50">Complete itemized list of all orders booked by you</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-sm-3 col-6">
                        <div class="summary-pill-box text-center">
                            <span class="text-muted small text-uppercase">Total Orders</span>
                            <h4 class="fw-bold text-primary mb-0"><?php echo $total_orders; ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="summary-pill-box text-center">
                            <span class="text-muted small text-uppercase">Delivered</span>
                            <h4 class="fw-bold text-success mb-0"><?php echo $delivered_orders; ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="summary-pill-box text-center">
                            <span class="text-muted small text-uppercase">Pending</span>
                            <h4 class="fw-bold text-warning mb-0"><?php echo $pending_orders; ?></h4>
                        </div>
                    </div>
                    <div class="col-sm-3 col-6">
                        <div class="summary-pill-box text-center">
                            <span class="text-muted small text-uppercase">Total Spent</span>
                            <h4 class="fw-bold text-success mb-0"><?php echo format_price($total_spent); ?></h4>
                        </div>
                    </div>
                </div>

                <?php if (empty($all_orders_detailed)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-basket-shopping text-muted display-4 mb-3"></i>
                        <h5 class="text-muted">No orders found</h5>
                        <a href="seeds.php" class="btn btn-primary-custom btn-sm mt-2">Browse Seeds</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle modal-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Category & Variety</th>
                                    <th>Quantity</th>
                                    <th>Total Price</th>
                                    <th>Order Status</th>
                                    <th>Payment</th>
                                    <th>Delivery</th>
                                    <th>Booking Date</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_orders_detailed as $o): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $o['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($o['seed_name'] ?? 'Seed Item'); ?></strong></td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($o['seed_category'] ?? 'General'); ?></span>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($o['seed_variety'] ?? ''); ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($o['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($o['total_amount']); ?></td>
                                        <td>
                                            <?php 
                                            $st_badge = 'bg-secondary';
                                            if ($o['status'] === 'Pending') $st_badge = 'bg-warning text-dark';
                                            elseif ($o['status'] === 'Approved') $st_badge = 'bg-info';
                                            elseif ($o['status'] === 'Delivered') $st_badge = 'bg-success';
                                            elseif ($o['status'] === 'Rejected') $st_badge = 'bg-danger';
                                            ?>
                                            <span class="badge <?php echo $st_badge; ?>"><?php echo htmlspecialchars($o['status']); ?></span>
                                        </td>
                                        <td>
                                            <?php if ($o['pay_status'] === 'Completed'): ?>
                                                <span class="badge bg-success">Paid (<?php echo htmlspecialchars($o['pay_method'] ?? ''); ?>)</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-info-subtle text-info border"><?php echo htmlspecialchars($o['del_status'] ?? 'Pending'); ?></span>
                                        </td>
                                        <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></small></td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $o['id']; ?>" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-receipt me-1"></i>Invoice
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="history.php" class="btn btn-primary-custom">Full History Page</a>
            </div>
        </div>
    </div>
</div>

<!-- 2. TOTAL SPENT MODAL -->
<div class="modal fade modal-dashboard" id="spentModal" tabindex="-1" aria-labelledby="spentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-success text-white">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-indian-rupee-sign fs-4 me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="spentModalLabel">Total Spendings & Ledger</h5>
                        <small class="text-white-50">Detailed breakdown of confirmed orders and expenses</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="summary-pill-box">
                            <span class="text-muted small text-uppercase">Total Expenditure</span>
                            <h3 class="fw-bold text-success mb-0"><?php echo format_price($total_spent); ?></h3>
                            <small class="text-muted">Total amount across confirmed orders</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-pill-box">
                            <span class="text-muted small text-uppercase">Total Orders</span>
                            <h3 class="fw-bold text-primary mb-0"><?php echo count($spent_orders_detailed); ?> Orders</h3>
                            <small class="text-muted">Non-rejected order count</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="summary-pill-box">
                            <span class="text-muted small text-uppercase">Average Cost per Order</span>
                            <h3 class="fw-bold text-dark mb-0">
                                <?php echo count($spent_orders_detailed) > 0 ? format_price($total_spent / count($spent_orders_detailed)) : '₹0.00'; ?>
                            </h3>
                            <small class="text-muted">Investment average</small>
                        </div>
                    </div>
                </div>

                <?php if (empty($spent_orders_detailed)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-receipt display-4 mb-3"></i>
                        <p>No confirmed transactions yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle modal-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Quantity</th>
                                    <th>Total Amount</th>
                                    <th>Payment Method</th>
                                    <th>Payment Status</th>
                                    <th>Date</th>
                                    <th class="text-end">Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($spent_orders_detailed as $sp): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $sp['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($sp['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($sp['seed_variety'])): ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($sp['seed_variety']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($sp['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($sp['total_amount']); ?></td>
                                        <td>
                                            <span class="badge bg-light text-dark border">
                                                <i class="fa-solid fa-credit-card me-1 text-primary"></i><?php echo htmlspecialchars($sp['pay_method'] ?? 'Cash'); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($sp['pay_status'] === 'Completed'): ?>
                                                <span class="badge bg-success">Paid</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">Pending</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($sp['created_at'])); ?></small></td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $sp['id']; ?>" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-print me-1"></i>Invoice
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 3. PENDING ORDERS MODAL -->
<div class="modal fade modal-dashboard" id="pendingOrdersModal" tabindex="-1" aria-labelledby="pendingOrdersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-warning text-dark">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-clock fs-4 me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="pendingOrdersModalLabel">Pending Orders Review</h5>
                        <small class="text-dark">Orders submitted and currently awaiting administrator approval</small>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-warning border-0 bg-warning-subtle d-flex align-items-center mb-4" role="alert">
                    <i class="fa-solid fa-circle-info fs-4 me-3 text-warning"></i>
                    <div>
                        <strong>What happens next?</strong> The system administrator reviews seed availability and processes your booking. Once approved, the seeds are packed and shipped to your farm address.
                    </div>
                </div>

                <?php if (empty($pending_orders_detailed)): ?>
                    <div class="text-center py-5">
                        <i class="fa-solid fa-circle-check text-success display-4 mb-3"></i>
                        <h5 class="fw-bold">No Pending Orders</h5>
                        <p class="text-muted small">You do not have any orders awaiting approval.</p>
                        <a href="seeds.php" class="btn btn-primary-custom btn-sm">Book New Seeds</a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle modal-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Variety & Category</th>
                                    <th>Quantity</th>
                                    <th>Total Amount</th>
                                    <th>Booking Date</th>
                                    <th>Payment Mode</th>
                                    <th>Status</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pending_orders_detailed as $po): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $po['id']; ?></td>
                                        <td><strong><?php echo htmlspecialchars($po['seed_name'] ?? 'Seed Item'); ?></strong></td>
                                        <td>
                                            <span class="badge bg-light text-dark border"><?php echo htmlspecialchars($po['seed_category'] ?? ''); ?></span>
                                            <small class="text-muted d-block"><?php echo htmlspecialchars($po['seed_variety'] ?? ''); ?></small>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($po['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($po['total_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($po['created_at'])); ?></small></td>
                                        <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($po['pay_method'] ?? 'Cash'); ?></span></td>
                                        <td><span class="badge bg-warning text-dark"><i class="fa-solid fa-hourglass-half me-1"></i>Awaiting Approval</span></td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $po['id']; ?>" class="btn btn-outline-warning btn-sm text-dark">
                                                <i class="fa-solid fa-eye me-1"></i>Track Details
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 4. DELIVERED ORDERS MODAL -->
<div class="modal fade modal-dashboard" id="deliveredOrdersModal" tabindex="-1" aria-labelledby="deliveredOrdersModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-teal-gradient text-white" style="background: linear-gradient(135deg, #0f766e, #14b8a6);">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-truck-fast fs-4 me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="deliveredOrdersModalLabel">Delivered Orders & Fulfillment</h5>
                        <small class="text-white-50">List of all orders successfully delivered to your farm</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <?php if (empty($delivered_orders_detailed)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="fa-solid fa-truck-ramp-box display-4 mb-3"></i>
                        <h5 class="fw-bold">No Delivered Orders Yet</h5>
                        <p class="small">When your ordered seeds reach your delivery address, they will appear here with delivery timestamps.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle modal-datatable" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Seed Item</th>
                                    <th>Quantity</th>
                                    <th>Total Amount</th>
                                    <th>Booking Date</th>
                                    <th>Delivered On</th>
                                    <th>Logistics Notes</th>
                                    <th>Status</th>
                                    <th class="text-end">Invoice</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($delivered_orders_detailed as $del): ?>
                                    <tr>
                                        <td class="fw-bold text-primary">#SH-<?php echo $del['id']; ?></td>
                                        <td>
                                            <strong><?php echo htmlspecialchars($del['seed_name'] ?? 'Seed Item'); ?></strong>
                                            <?php if (!empty($del['seed_variety'])): ?>
                                                <small class="text-muted d-block"><?php echo htmlspecialchars($del['seed_variety']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?php echo intval($del['quantity'] ?? 1); ?> Units</span></td>
                                        <td class="fw-bold text-success"><?php echo format_price($del['total_amount']); ?></td>
                                        <td><small class="text-muted"><?php echo date('d M Y', strtotime($del['created_at'])); ?></small></td>
                                        <td>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="fa-solid fa-calendar-check me-1"></i>
                                                <?php echo !empty($del['delivery_date']) ? date('d M Y', strtotime($del['delivery_date'])) : 'Delivered'; ?>
                                            </span>
                                        </td>
                                        <td><small class="text-muted"><?php echo !empty($del['tracker_notes']) ? htmlspecialchars($del['tracker_notes']) : 'Delivered'; ?></small></td>
                                        <td><span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Delivered</span></td>
                                        <td class="text-end">
                                            <a href="history.php?view_order=<?php echo $del['id']; ?>" class="btn btn-outline-success btn-sm">
                                                <i class="fa-solid fa-print me-1"></i>Invoice
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- 5. SEED CATALOG MODAL -->
<div class="modal fade modal-dashboard" id="catalogModal" tabindex="-1" aria-labelledby="catalogModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow-lg">
            <div class="modal-header bg-primary text-white">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-leaf fs-4 me-2"></i>
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="catalogModalLabel">Seed Catalog & Booking</h5>
                        <small class="text-white-50">Browse available certified varieties and book directly</small>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle modal-datatable" style="width:100%">
                        <thead>
                            <tr>
                                <th>Seed Variety</th>
                                <th>Category</th>
                                <th>Type</th>
                                <th>Unit Price</th>
                                <th>Available Stock</th>
                                <th>Expiry Date</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($catalog_seeds_detailed as $seed): ?>
                                <tr>
                                    <td>
                                        <strong class="text-primary"><?php echo htmlspecialchars($seed['name']); ?></strong>
                                        <br><small class="text-muted"><i class="fa-solid fa-tag me-1"></i>Variety: <?php echo htmlspecialchars($seed['variety']); ?></small>
                                    </td>
                                    <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($seed['category']); ?></span></td>
                                    <td><span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo htmlspecialchars($seed['type']); ?></span></td>
                                    <td class="fw-bold text-success"><?php echo format_price($seed['unit_price']); ?> / unit</td>
                                    <td>
                                        <?php if (($seed['current_stock'] ?? 0) <= ($seed['low_stock_threshold'] ?? 10)): ?>
                                            <span class="badge bg-warning text-dark"><i class="fa-solid fa-triangle-exclamation me-1"></i><?php echo intval($seed['current_stock'] ?? 0); ?> left</span>
                                        <?php else: ?>
                                            <span class="badge bg-success"><i class="fa-solid fa-boxes-stacked me-1"></i><?php echo intval($seed['current_stock'] ?? 0); ?> in Stock</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><small class="text-muted"><?php echo date('M Y', strtotime($seed['exp_date'])); ?></small></td>
                                    <td class="text-end">
                                        <a href="seeds.php" class="btn btn-sm btn-primary-custom">
                                            <i class="fa-solid fa-cart-plus me-1"></i>Book Now
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <a href="seeds.php" class="btn btn-primary-custom">Full Catalog Page</a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialize DataTables on on-page tab tables
    $('.tab-datatable').each(function() {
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

    // Card click: Also activates on-page tab when user clicks card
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
            'orders': { tab: '#pills-orders-tab', modal: '#ordersModal' },
            'order': { tab: '#pills-orders-tab', modal: '#ordersModal' },
            'all': { tab: '#pills-orders-tab', modal: '#ordersModal' },
            'spent': { tab: '#pills-spent-tab', modal: '#spentModal' },
            'spend': { tab: '#pills-spent-tab', modal: '#spentModal' },
            'spending': { tab: '#pills-spent-tab', modal: '#spentModal' },
            'pending': { tab: '#pills-pending-tab', modal: '#pendingOrdersModal' },
            'delivered': { tab: '#pills-delivered-tab', modal: '#deliveredOrdersModal' },
            'delivery': { tab: '#pills-delivered-tab', modal: '#deliveredOrdersModal' },
            'catalog': { tab: '#pills-catalog-tab', modal: '#catalogModal' },
            'seeds': { tab: '#pills-catalog-tab', modal: '#catalogModal' }
        };

        const target = viewMap[viewParam.toLowerCase()];
        if (target) {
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
