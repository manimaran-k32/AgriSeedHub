<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login check
check_admin();

$report_type = isset($_GET['type']) ? sanitize($_GET['type']) : 'orders';

// Handle Excel / CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Agri_Seed_Hub_' . ucfirst($report_type) . '_Report_' . date('Ymd') . '.csv');
    
    $output = fopen('php://output', 'w');
    
    // Add columns based on type
    if ($report_type === 'farmers') {
        fputcsv($output, ['Farmer ID', 'First Name', 'Last Name', 'Email', 'Phone', 'Address', 'Status', 'Date Registered']);
        $stmt = $pdo->query("SELECT id, first_name, last_name, email, phone, address, status, created_at FROM farmers ORDER BY id DESC");
        while ($row = $stmt->fetch()) {
            fputcsv($output, $row);
        }
    } elseif ($report_type === 'seeds') {
        fputcsv($output, ['Seed ID', 'Seed Name', 'Type', 'Category', 'Variety', 'Quantity Available', 'Unit Price', 'MFG Date', 'EXP Date', 'Status']);
        $stmt = $pdo->query("SELECT id, name, type, category, variety, quantity, unit_price, mfg_date, exp_date, status FROM seeds ORDER BY id DESC");
        while ($row = $stmt->fetch()) {
            fputcsv($output, $row);
        }
    } elseif ($report_type === 'stock') {
        fputcsv($output, ['Stock ID', 'Seed Name', 'Variety', 'Current Stock Level', 'Warning Threshold', 'Stock Status']);
        $stmt = $pdo->query("SELECT st.id, s.name, s.variety, st.current_stock, st.low_stock_threshold, 
                                   IF(st.current_stock<=0, 'Out of Stock', IF(st.current_stock<=st.low_stock_threshold, 'Low Stock', 'In Stock')) AS status
                            FROM stock st JOIN seeds s ON st.seed_id = s.id");
        while ($row = $stmt->fetch()) {
            fputcsv($output, $row);
        }
    } elseif ($report_type === 'orders') {
        fputcsv($output, ['Order ID', 'Farmer Name', 'Seed Varieties Ordered', 'Order Date', 'Total Cost', 'Approval Status', 'Delivery Status']);
        $stmt = $pdo->query("SELECT o.id, CONCAT(f.first_name, ' ', f.last_name) AS farmer_name, 
                                   (SELECT GROUP_CONCAT(CONCAT(s.name, ' (', s.variety, ' - Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                    FROM order_items oi 
                                    JOIN seeds s ON oi.seed_id = s.id 
                                    WHERE oi.order_id = o.id) AS seed_variety, 
                                   o.created_at, o.total_amount, o.status, d.status AS del_status
                            FROM orders o
                            JOIN farmers f ON o.farmer_id = f.id
                            LEFT JOIN deliveries d ON o.id = d.order_id
                            ORDER BY o.created_at DESC");
        while ($row = $stmt->fetch()) {
            fputcsv($output, $row);
        }
    } elseif ($report_type === 'payments') {
        fputcsv($output, ['Payment ID', 'Order Ref', 'Method', 'Amount', 'Payment Status', 'Transaction ID', 'Payment Date']);
        $stmt = $pdo->query("SELECT id, order_id, method, amount, status, transaction_id, created_at FROM payments ORDER BY id DESC");
        while ($row = $stmt->fetch()) {
            fputcsv($output, $row);
        }
    }
    
    // Log report generation activity
    log_report($pdo, ucfirst($report_type) . " Report CSV Export", $report_type, $_SESSION['admin_username']);
    
    fclose($output);
    exit;
}

// Fetch report data for rendering in HTML tables
$report_title = "Logistics Bookings & Orders Report";
$data = [];

try {
    if ($report_type === 'farmers') {
        $report_title = "Registered Farmers Report";
        $data = $pdo->query("SELECT * FROM farmers ORDER BY created_at DESC")->fetchAll();
    } elseif ($report_type === 'seeds') {
        $report_title = "Seed Stock Inventory Report";
        $data = $pdo->query("SELECT * FROM seeds ORDER BY name ASC")->fetchAll();
    } elseif ($report_type === 'stock') {
        $report_title = "Low Stock Alerts & Warning Ledger";
        $data = $pdo->query("SELECT st.*, s.name, s.variety, s.type, s.category 
                             FROM stock st JOIN seeds s ON st.seed_id = s.id 
                             ORDER BY st.current_stock ASC")->fetchAll();
    } elseif ($report_type === 'orders') {
        $report_title = "Seed Bookings & Order Placements Report";
        $data = $pdo->query("SELECT o.*, CONCAT(f.first_name, ' ', f.last_name) AS farmer_name, f.phone AS farmer_phone,
                                    (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR ', ') 
                                     FROM order_items oi 
                                     JOIN seeds s ON oi.seed_id = s.id 
                                     WHERE oi.order_id = o.id) AS seed_name,
                                    (SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.order_id = o.id) AS quantity,
                                    d.status AS del_status
                             FROM orders o
                             JOIN farmers f ON o.farmer_id = f.id
                             LEFT JOIN deliveries d ON o.id = d.order_id
                             ORDER BY o.created_at DESC")->fetchAll();
    } elseif ($report_type === 'payments') {
        $report_title = "Platform Payments Ledger Report";
        $data = $pdo->query("SELECT p.*, o.farmer_id, CONCAT(f.first_name, ' ', f.last_name) AS farmer_name
                             FROM payments p
                             JOIN orders o ON p.order_id = o.id
                             JOIN farmers f ON o.farmer_id = f.id
                             ORDER BY p.created_at DESC")->fetchAll();
    }
} catch (PDOException $e) {
    die($e->getMessage());
}

$page_title = $report_title;
include_once '../includes/header.php';
?>

<!-- Print-only styling -->
<style>
    @media print {
        .navbar, .btn, .d-print-none, hr, .card-header {
            display: none !important;
        }
        body {
            background-color: #fff;
            color: #000;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        #print-report-area {
            width: 100%;
        }
    }
</style>

<div class="row mb-4 align-items-center d-print-none">
    <div class="col-md-7">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Reports & Ledger Analytics</h2>
        <p class="text-muted">Generate, print, and export CSV/Excel formatted reports</p>
    </div>
    <div class="col-md-5 text-md-end">
        <button onclick="window.print()" class="btn btn-primary-custom px-4"><i class="fa-solid fa-print me-2"></i>Print PDF</button>
        <a href="reports.php?type=<?php echo $report_type; ?>&export=csv" class="btn btn-secondary-custom px-4 ms-2"><i class="fa-solid fa-file-excel me-2"></i>Export Excel (CSV)</a>
    </div>
</div>

<!-- Tabs selector (d-print-none) -->
<ul class="nav nav-pills mb-4 d-print-none bg-white p-2 rounded shadow-sm border">
    <li class="nav-item">
        <a class="nav-link text-success <?php echo $report_type === 'orders' ? 'active bg-success text-white fw-bold' : ''; ?>" href="reports.php?type=orders"><i class="fa-solid fa-cart-shopping me-1"></i>Orders Report</a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-success <?php echo $report_type === 'farmers' ? 'active bg-success text-white fw-bold' : ''; ?>" href="reports.php?type=farmers"><i class="fa-solid fa-users me-1"></i>Farmers Report</a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-success <?php echo $report_type === 'seeds' ? 'active bg-success text-white fw-bold' : ''; ?>" href="reports.php?type=seeds"><i class="fa-solid fa-leaf me-1"></i>Seeds Report</a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-success <?php echo $report_type === 'stock' ? 'active bg-success text-white fw-bold' : ''; ?>" href="reports.php?type=stock"><i class="fa-solid fa-warehouse me-1"></i>Stock Report</a>
    </li>
    <li class="nav-item">
        <a class="nav-link text-success <?php echo $report_type === 'payments' ? 'active bg-success text-white fw-bold' : ''; ?>" href="reports.php?type=payments"><i class="fa-solid fa-indian-rupee-sign me-1"></i>Payments Report</a>
    </li>
</ul>

<!-- Report content container -->
<div class="card card-custom p-4 bg-white mb-5" id="print-report-area">
    <!-- Printable Header Info -->
    <div class="d-none d-print-block text-center mb-4">
        <h3 class="text-success"><i class="fa-solid fa-seedling me-2"></i>Agri Seed Hub System</h3>
        <p class="mb-0">123 Agriculture Way, Villupuram, Tamil Nadu, India | Ph: +91 9342778523 | support@agriseedhub.com</p>
        <hr class="my-3">
        <h4 class="text-uppercase text-decoration-underline"><?php echo $report_title; ?></h4>
        <small class="text-muted">Generated on: <?php echo date('d M Y, h:i A'); ?> by <?php echo htmlspecialchars($_SESSION['admin_username']); ?></small>
    </div>

    <div class="card-header bg-transparent d-print-none pb-3 border-bottom mb-3">
        <h4 class="mb-0 text-success"><?php echo $report_title; ?></h4>
    </div>

    <!-- Farmer Report Table -->
    <?php if ($report_type === 'farmers'): ?>
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Farmer ID</th>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Delivery Address</th>
                    <th>Status</th>
                    <th>Registered Date</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $f): ?>
                    <tr>
                        <td>#F-<?php echo $f['id']; ?></td>
                        <td class="fw-bold"><?php echo htmlspecialchars($f['first_name'] . ' ' . $f['last_name']); ?></td>
                        <td><?php echo htmlspecialchars($f['email']); ?></td>
                        <td><?php echo htmlspecialchars($f['phone']); ?></td>
                        <td class="small"><?php echo htmlspecialchars($f['address']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo ($f['status'] === 'Active') ? 'success' : 'danger'; ?>"><?php echo $f['status']; ?></span>
                        </td>
                        <td><?php echo date('d M Y', strtotime($f['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <!-- Seeds Report Table -->
    <?php elseif ($report_type === 'seeds'): ?>
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Seed ID</th>
                    <th>Seed Name</th>
                    <th>Category</th>
                    <th>Variety</th>
                    <th>Quantity (Units)</th>
                    <th>Unit Price</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $s): ?>
                    <tr>
                        <td>#SD-<?php echo $s['id']; ?></td>
                        <td class="fw-bold"><?php echo htmlspecialchars($s['name']); ?></td>
                        <td><?php echo htmlspecialchars($s['category']); ?></td>
                        <td><?php echo htmlspecialchars($s['variety']); ?></td>
                        <td><?php echo $s['quantity']; ?></td>
                        <td><?php echo format_price($s['unit_price']); ?></td>
                        <td class="text-danger fw-semibold"><?php echo date('d M Y', strtotime($s['exp_date'])); ?></td>
                        <td>
                            <span class="badge bg-<?php echo ($s['quantity'] > 0) ? 'success' : 'danger'; ?>"><?php echo $s['status']; ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <!-- Stock Report Table -->
    <?php elseif ($report_type === 'stock'): ?>
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Stock ID</th>
                    <th>Seed Name</th>
                    <th>Variety</th>
                    <th>Type / Category</th>
                    <th>Current Stock</th>
                    <th>Warning Threshold</th>
                    <th>Status Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($data as $st): ?>
                    <tr>
                        <td>#STK-<?php echo $st['id']; ?></td>
                        <td class="fw-bold"><?php echo htmlspecialchars($st['name']); ?></td>
                        <td><?php echo htmlspecialchars($st['variety']); ?></td>
                        <td><?php echo htmlspecialchars($st['type']); ?> / <?php echo htmlspecialchars($st['category']); ?></td>
                        <td class="fw-bold <?php echo ($st['current_stock'] <= $st['low_stock_threshold']) ? 'text-danger' : ''; ?>"><?php echo $st['current_stock']; ?> units</td>
                        <td><?php echo $st['low_stock_threshold']; ?> units</td>
                        <td>
                            <?php echo get_stock_status($st['current_stock'], $st['low_stock_threshold']); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <!-- Orders Report Table -->
    <?php elseif ($report_type === 'orders'): ?>
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Order ID</th>
                    <th>Farmer</th>
                    <th>Seed Variety</th>
                    <th>Order Date</th>
                    <th>Total Amount</th>
                    <th>Approval Status</th>
                    <th>Delivery Status</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $revenue = 0;
                foreach ($data as $o): 
                    if ($o['status'] !== 'Rejected') {
                        $revenue += $o['total_amount'];
                    }
                ?>
                    <tr>
                        <td>#SH-<?php echo $o['id']; ?></td>
                        <td class="fw-bold"><?php echo htmlspecialchars($o['farmer_name']); ?></td>
                        <td><?php echo htmlspecialchars($o['seed_name'] . ' (' . $o['seed_variety'] . ')'); ?> | Qty: <?php echo $o['quantity']; ?></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></td>
                        <td class="fw-bold"><?php echo format_price($o['total_amount']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo ($o['status'] === 'Approved' || $o['status'] === 'Delivered') ? 'success' : (($o['status'] === 'Pending') ? 'warning text-dark' : 'danger'); ?>"><?php echo $o['status']; ?></span>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo ($o['del_status'] === 'Delivered') ? 'success' : (($o['del_status'] === 'Pending') ? 'warning text-dark' : 'primary'); ?>"><?php echo $o['del_status']; ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <tr class="table-success fw-bold fs-5">
                    <td colspan="4" class="text-end">Total Approved/Delivered Revenue:</td>
                    <td colspan="3"><?php echo format_price($revenue); ?></td>
                </tr>
            </tbody>
        </table>

    <!-- Payments Report Table -->
    <?php elseif ($report_type === 'payments'): ?>
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Payment ID</th>
                    <th>Order Ref</th>
                    <th>Farmer</th>
                    <th>Payment Method</th>
                    <th>Transaction ID</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Payment Date</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_paid = 0;
                foreach ($data as $p): 
                    if ($p['status'] === 'Completed') {
                        $total_paid += $p['amount'];
                    }
                ?>
                    <tr>
                        <td>#PAY-<?php echo $p['id']; ?></td>
                        <td>#SH-<?php echo $p['order_id']; ?></td>
                        <td class="fw-semibold"><?php echo htmlspecialchars($p['farmer_name']); ?></td>
                        <td><?php echo htmlspecialchars($p['method']); ?></td>
                        <td class="fw-mono small"><?php echo htmlspecialchars($p['transaction_id'] ?? 'N/A'); ?></td>
                        <td class="fw-bold"><?php echo format_price($p['amount']); ?></td>
                        <td>
                            <span class="badge bg-<?php echo ($p['status'] === 'Completed') ? 'success' : 'warning text-dark'; ?>"><?php echo $p['status']; ?></span>
                        </td>
                        <td><?php echo date('d M Y, h:i A', strtotime($p['created_at'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="table-success fw-bold fs-5">
                    <td colspan="5" class="text-end">Total Successfully Received Payments:</td>
                    <td colspan="3"><?php echo format_price($total_paid); ?></td>
                </tr>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php include_once '../includes/footer.php'; ?>
