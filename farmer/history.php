<?php
$page_title = "Order History";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login
check_farmer();

$farmer_id = $_SESSION['farmer_id'];

// Details view
$view_order_id = isset($_GET['view_order']) ? intval($_GET['view_order']) : 0;

if ($view_order_id > 0) {
    try {
        // Fetch Order, Payment, and Delivery details
        $stmt = $pdo->prepare("SELECT o.*, f.phone AS farmer_phone, f.address AS farmer_address,
                                      p.method AS pay_method, p.status AS pay_status, p.transaction_id,
                                      d.status AS del_status, d.delivery_date, d.tracker_notes
                               FROM orders o
                               JOIN farmers f ON o.farmer_id = f.id
                               LEFT JOIN payments p ON o.id = p.order_id
                               LEFT JOIN deliveries d ON o.id = d.order_id
                               WHERE o.id = ? AND o.farmer_id = ?");
        $stmt->execute([$view_order_id, $farmer_id]);
        $order = $stmt->fetch();

        if (!$order) {
            flash('error', 'Order not found.', 'alert-danger');
            redirect('history.php');
        }

        // Fetch all line items for this order
        $stmt_items = $pdo->prepare("SELECT oi.*, s.name AS seed_name, s.variety AS seed_variety, s.category AS seed_category, s.type AS seed_type, s.image AS seed_image
                                     FROM order_items oi
                                     JOIN seeds s ON oi.seed_id = s.id
                                     WHERE oi.order_id = ?");
        $stmt_items->execute([$view_order_id]);
        $order_items = $stmt_items->fetchAll();

    } catch (PDOException $e) {
        die($e->getMessage());
    }
} else {
    // Filter parameter
    $filter = isset($_GET['filter']) ? sanitize($_GET['filter']) : 'all';
    $valid_filters = ['Pending', 'Approved', 'Delivered', 'Rejected'];

    // List view with group concat for multiple items
    try {
        $sql = "SELECT o.*, 
                       p.method AS pay_method, p.status AS pay_status, 
                       d.status AS del_status,
                       (SELECT GROUP_CONCAT(CONCAT(s.name, ' (', oi.quantity, ')') SEPARATOR ', ') 
                        FROM order_items oi 
                        JOIN seeds s ON oi.seed_id = s.id 
                        WHERE oi.order_id = o.id) AS items_summary,
                       (SELECT COUNT(oi.id) FROM order_items oi WHERE oi.order_id = o.id) AS total_varieties,
                       (SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.order_id = o.id) AS total_units
                FROM orders o 
                LEFT JOIN payments p ON o.id = p.order_id 
                LEFT JOIN deliveries d ON o.id = d.order_id
                WHERE o.farmer_id = ?";
        
        $params = [$farmer_id];
        if (in_array($filter, $valid_filters)) {
            $sql .= " AND o.status = ?";
            $params[] = $filter;
        }

        $sql .= " ORDER BY o.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll();

        // Counts for filter badges
        $stmt_counts = $pdo->prepare("SELECT status, COUNT(id) as count FROM orders WHERE farmer_id = ? GROUP BY status");
        $stmt_counts->execute([$farmer_id]);
        $status_counts_raw = $stmt_counts->fetchAll(PDO::FETCH_KEY_PAIR);
        $total_orders_count = array_sum($status_counts_raw);
    } catch (PDOException $e) {
        die($e->getMessage());
    }
}

include_once '../includes/header.php';
?>

<?php if ($view_order_id > 0): ?>
    <!-- Detailed View & Invoice / Tracker -->
    <div class="row g-4">
        <!-- Print styling class: we hide other columns when printing -->
        <div class="col-lg-8" id="invoice-print-area">
            <div class="card card-custom p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div>
                        <h4 class="mb-0 text-success"><i class="fa-solid fa-seedling me-2"></i>Agri Seed Hub System</h4>
                        <small class="text-muted">123 Agriculture Way, Villupuram, Tamil Nadu, India | Ph: +91 9342778523</small>
                    </div>
                    <div class="text-end">
                        <h4 class="mb-0">INVOICE</h4>
                        <small class="text-muted text-uppercase">Order #SH-<?php echo $order['id']; ?></small>
                    </div>
                </div>
                <hr>
                <div class="row mb-4">
                    <div class="col-sm-6">
                        <p class="text-muted mb-1 small text-uppercase">Billed To:</p>
                        <strong><?php echo htmlspecialchars($_SESSION['farmer_name']); ?></strong>
                        <p class="small text-muted mb-0"><?php echo nl2br(htmlspecialchars($order['farmer_address'] ?? 'Farmer Address')); ?></p>
                        <p class="small text-muted">Phone: <?php echo htmlspecialchars($order['farmer_phone'] ?? ''); ?></p>
                    </div>
                    <div class="col-sm-6 text-sm-end">
                        <p class="text-muted mb-1 small text-uppercase">Details:</p>
                        <p class="small mb-0"><strong>Order Date:</strong> <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></p>
                        <p class="small mb-0"><strong>Payment:</strong> <?php echo htmlspecialchars($order['pay_method'] ?? 'Cash'); ?> (<?php echo htmlspecialchars($order['pay_status'] ?? 'Pending'); ?>)</p>
                        <?php if (!empty($order['transaction_id'])): ?>
                            <p class="small mb-0 fw-mono"><strong>Txn ID:</strong> <?php echo htmlspecialchars($order['transaction_id']); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="table-responsive mb-4">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Seed Item Details</th>
                                <th>Category & Variety</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $i = 1;
                            foreach ($order_items as $item): 
                            ?>
                                <tr>
                                    <td><?php echo $i++; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($item['seed_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($item['seed_type']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($item['seed_category']); ?> - <?php echo htmlspecialchars($item['seed_variety']); ?></td>
                                    <td class="text-center"><?php echo $item['quantity']; ?> Units</td>
                                    <td class="text-end"><?php echo format_price($item['price']); ?></td>
                                    <td class="text-end fw-bold"><?php echo format_price($item['quantity'] * $item['price']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="table-light">
                                <td colspan="5" class="text-end fw-bold">Grand Total:</td>
                                <td class="text-end fw-bold text-success fs-5"><?php echo format_price($order['total_amount']); ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="text-muted small">
                    <p class="mb-1"><strong>Terms & Conditions:</strong></p>
                    <ul class="ps-3 mb-0">
                        <li>This is a system-generated digital invoice.</li>
                        <li>Seeds are subject to standard germinating tests as governed by Agri Ministry norms.</li>
                        <li>For returns or concerns, request must be raised within 7 days of delivery.</li>
                    </ul>
                </div>
            </div>

            <!-- Print Actions (hidden on media print) -->
            <div class="mt-4 d-print-none text-center text-sm-start">
                <button onclick="printInvoice()" class="btn btn-primary-custom px-4"><i class="fa-solid fa-print me-2"></i>Print Invoice</button>
                <a href="history.php" class="btn btn-secondary px-4 ms-2">Back to History</a>
            </div>
        </div>

        <!-- Tracking / Shipping timeline -->
        <div class="col-lg-4 d-print-none">
            <div class="card card-custom">
                <div class="card-header bg-white">
                    <h5 class="mb-0"><i class="fa-solid fa-truck-fast text-warning me-2"></i>Delivery Tracking</h5>
                </div>
                <div class="card-body p-4">
                    <p class="small text-muted mb-4">Live tracking of shipment stages</p>

                    <?php if ($order['status'] === 'Rejected' || in_array($order['del_status'], ['Cancelled', 'Failed'])): ?>
                        <div class="alert alert-danger border-0 p-3 rounded-3 text-center mb-0">
                            <i class="fa-solid fa-circle-xmark text-danger display-5 mb-2"></i>
                            <h6 class="fw-bold text-danger mb-1">Order Rejected & Cancelled</h6>
                            <p class="small text-muted mb-0">This booking request was rejected by administration. Seed inventory reservations were released.</p>
                        </div>
                    <?php else: ?>
                        <!-- Stepper Progress Tracker -->
                        <div class="position-relative ps-4">
                            <!-- Vertical line connection -->
                            <div class="position-absolute start-0 top-0 h-100 border-start border-2 border-success" style="left: 10px !important;"></div>
                            
                            <!-- Step 1: Pending / Order Placed -->
                            <div class="mb-4 position-relative">
                                <i class="fa-solid fa-circle-check position-absolute text-success bg-white fs-5" style="left: -29px; top: 2px;"></i>
                                <h6 class="mb-0">Order Placed</h6>
                                <p class="small text-muted mb-0">Your request is logged.</p>
                                <small class="text-muted fw-mono"><?php echo date('d M Y', strtotime($order['created_at'])); ?></small>
                            </div>
                            
                            <!-- Step 2: Packed -->
                            <?php 
                            $packed_done = in_array($order['del_status'], ['Packed', 'Shipped', 'Delivered']); 
                            $step_color = $packed_done ? 'text-success' : 'text-muted';
                            ?>
                            <div class="mb-4 position-relative">
                                <i class="fa-solid <?php echo $packed_done ? 'fa-circle-check text-success' : 'fa-circle text-muted'; ?> position-absolute bg-white fs-5" style="left: -29px; top: 2px;"></i>
                                <h6 class="mb-0 <?php echo $step_color; ?>">Seeds Packed</h6>
                                <p class="small text-muted mb-0">Quality checked & batch certified.</p>
                            </div>

                            <!-- Step 3: Shipped -->
                            <?php 
                            $shipped_done = in_array($order['del_status'], ['Shipped', 'Delivered']); 
                            $step_color = $shipped_done ? 'text-success' : 'text-muted';
                            ?>
                            <div class="mb-4 position-relative">
                                <i class="fa-solid <?php echo $shipped_done ? 'fa-circle-check text-success' : 'fa-circle text-muted'; ?> position-absolute bg-white fs-5" style="left: -29px; top: 2px;"></i>
                                <h6 class="mb-0 <?php echo $step_color; ?>">Shipped Out</h6>
                                <p class="small text-muted mb-0">Dispatched from primary central warehouse.</p>
                            </div>

                            <!-- Step 4: Delivered -->
                            <?php 
                            $delivered_done = ($order['del_status'] === 'Delivered'); 
                            $step_color = $delivered_done ? 'text-success' : 'text-muted';
                            ?>
                            <div class="position-relative">
                                <i class="fa-solid <?php echo $delivered_done ? 'fa-circle-check text-success' : 'fa-circle text-muted'; ?> position-absolute bg-white fs-5" style="left: -29px; top: 2px;"></i>
                                <h6 class="mb-0 <?php echo $step_color; ?>">Delivered</h6>
                                <p class="small text-muted mb-0">Handed over to farm address.</p>
                                <?php if (!empty($order['delivery_date'])): ?>
                                    <small class="text-muted fw-mono">Delivered on: <?php echo date('d M Y', strtotime($order['delivery_date'])); ?></small>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($order['tracker_notes'])): ?>
                        <div class="mt-4 p-3 bg-light rounded small text-muted">
                            <strong>Logistics Notes:</strong><br>
                            <?php echo htmlspecialchars($order['tracker_notes']); ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Print css inclusion to print invoice cleanly -->
    <style>
        @media print {
            body * {
                visibility: hidden;
            }
            #invoice-print-area, #invoice-print-area * {
                visibility: visible;
            }
            #invoice-print-area {
                position: absolute;
                left: 0;
                top: 0;
                width: 100%;
            }
        }
    </style>

    <script>
    function printInvoice() {
        window.print();
    }
    </script>

<?php else: ?>
    <!-- Orders List View -->
    <div class="card card-custom shadow-sm border-0 mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div>
                <h5 class="mb-0 fw-bold text-primary"><i class="fa-solid fa-list-check me-2 text-warning"></i>Your Bookings & Orders</h5>
                <small class="text-muted">Review, filter, and track all your seed purchases and deliveries</small>
            </div>
            <div>
                <a href="seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-leaf me-1"></i>Book More Seeds</a>
            </div>
        </div>

        <!-- Status Filter Pills -->
        <div class="px-3 pt-3 pb-2 bg-light border-bottom">
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <span class="small fw-bold text-muted me-1"><i class="fa-solid fa-filter me-1"></i>Filter by Status:</span>
                <a href="history.php" class="btn btn-sm <?php echo $filter === 'all' ? 'btn-success' : 'btn-outline-secondary bg-white'; ?>">
                    All Orders <span class="badge <?php echo $filter === 'all' ? 'bg-light text-success' : 'bg-secondary'; ?> ms-1"><?php echo $total_orders_count; ?></span>
                </a>
                <a href="history.php?filter=Pending" class="btn btn-sm <?php echo $filter === 'Pending' ? 'btn-warning text-dark' : 'btn-outline-secondary bg-white'; ?>">
                    Pending <span class="badge <?php echo $filter === 'Pending' ? 'bg-dark text-white' : 'bg-secondary'; ?> ms-1"><?php echo $status_counts_raw['Pending'] ?? 0; ?></span>
                </a>
                <a href="history.php?filter=Approved" class="btn btn-sm <?php echo $filter === 'Approved' ? 'btn-info text-white' : 'btn-outline-secondary bg-white'; ?>">
                    Approved <span class="badge <?php echo $filter === 'Approved' ? 'bg-light text-info' : 'bg-secondary'; ?> ms-1"><?php echo $status_counts_raw['Approved'] ?? 0; ?></span>
                </a>
                <a href="history.php?filter=Delivered" class="btn btn-sm <?php echo $filter === 'Delivered' ? 'btn-success' : 'btn-outline-secondary bg-white'; ?>">
                    Delivered <span class="badge <?php echo $filter === 'Delivered' ? 'bg-light text-success' : 'bg-secondary'; ?> ms-1"><?php echo $status_counts_raw['Delivered'] ?? 0; ?></span>
                </a>
                <a href="history.php?filter=Rejected" class="btn btn-sm <?php echo $filter === 'Rejected' ? 'btn-danger' : 'btn-outline-secondary bg-white'; ?>">
                    Rejected <span class="badge <?php echo $filter === 'Rejected' ? 'bg-light text-danger' : 'bg-secondary'; ?> ms-1"><?php echo $status_counts_raw['Rejected'] ?? 0; ?></span>
                </a>
            </div>
        </div>

        <div class="card-body p-0">
            <?php if (empty($orders)): ?>
                <div class="text-center py-5">
                    <i class="fa-solid fa-receipt text-muted display-4 mb-3"></i>
                    <h6 class="fw-bold text-muted">No orders found <?php echo $filter !== 'all' ? 'for status "' . htmlspecialchars($filter) . '"' : ''; ?>.</h6>
                    <p class="text-muted small">You can browse the seed catalog and place your booking anytime.</p>
                    <a href="seeds.php" class="btn btn-primary-custom btn-sm"><i class="fa-solid fa-leaf me-1"></i>Browse Seeds</a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="historyOrdersTable">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Order ID</th>
                                <th>Seed Item Details</th>
                                <th>Items / Quantity</th>
                                <th>Date Booked</th>
                                <th>Total Amount</th>
                                <th>Order Status</th>
                                <th>Payment</th>
                                <th>Delivery</th>
                                <th class="pe-4 text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold text-primary">#SH-<?php echo $o['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($o['items_summary'] ?? 'Seeds Order'); ?></strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo intval($o['total_varieties'] ?? 1); ?> Varieties (<?php echo intval($o['total_units'] ?? 1); ?> Units)
                                        </span>
                                    </td>
                                    <td><small class="text-muted"><?php echo date('d M Y, h:i A', strtotime($o['created_at'])); ?></small></td>
                                    <td class="fw-bold text-success"><?php echo format_price($o['total_amount']); ?></td>
                                    <td>
                                        <?php 
                                        $badge = 'bg-secondary';
                                        if ($o['status'] === 'Pending') $badge = 'bg-warning text-dark';
                                        elseif ($o['status'] === 'Approved') $badge = 'bg-info';
                                        elseif ($o['status'] === 'Delivered') $badge = 'bg-success';
                                        elseif ($o['status'] === 'Rejected') $badge = 'bg-danger';
                                        ?>
                                        <span class="badge <?php echo $badge; ?>"><?php echo htmlspecialchars($o['status']); ?></span>
                                    </td>
                                    <td>
                                        <span class="d-block small text-muted"><?php echo htmlspecialchars($o['pay_method'] ?? 'Cash'); ?></span>
                                        <?php if ($o['status'] === 'Rejected' || $o['pay_status'] === 'Failed'): ?>
                                             <span class="badge bg-danger">Failed</span>
                                        <?php elseif ($o['pay_status'] === 'Completed'): ?>
                                             <span class="badge bg-success">Paid</span>
                                        <?php else: ?>
                                             <span class="badge bg-warning text-dark">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $del_badge = 'bg-secondary';
                                        $del_label = htmlspecialchars($o['del_status'] ?? 'Pending');
                                        if ($o['status'] === 'Rejected' || in_array($o['del_status'], ['Cancelled', 'Failed'])) {
                                            $del_badge = 'bg-danger';
                                            $del_label = 'Cancelled';
                                        } elseif ($o['del_status'] === 'Pending') {
                                            $del_badge = 'bg-warning text-dark';
                                            $del_label = 'Pending';
                                        } elseif ($o['del_status'] === 'Packed') {
                                            $del_badge = 'bg-info';
                                            $del_label = 'Packed';
                                        } elseif ($o['del_status'] === 'Shipped') {
                                            $del_badge = 'bg-primary';
                                            $del_label = 'Shipped';
                                        } elseif ($o['del_status'] === 'Delivered') {
                                            $del_badge = 'bg-success';
                                            $del_label = 'Delivered';
                                        }
                                        ?>
                                        <span class="badge <?php echo $del_badge; ?>"><?php echo $del_label; ?></span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        <a href="order_success.php?order_id=<?php echo $o['id']; ?>" class="btn btn-outline-primary btn-sm me-1" title="View Order & Payment Confirmation">
                                            <i class="fa-solid fa-circle-check me-1"></i>Receipt
                                        </a>
                                        <a href="history.php?view_order=<?php echo $o['id']; ?>" class="btn btn-outline-success btn-sm">
                                            <i class="fa-solid fa-receipt me-1"></i>Invoice & Track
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

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        if ($('#historyOrdersTable').length && !$.fn.DataTable.isDataTable('#historyOrdersTable')) {
            $('#historyOrdersTable').DataTable({
                pageLength: 10,
                lengthMenu: [10, 25, 50],
                order: [[ 0, "desc" ]],
                language: {
                    search: "_INPUT_",
                    searchPlaceholder: "Search orders..."
                }
            });
        }
    });
    </script>
<?php endif; ?>

<?php include_once '../includes/footer.php'; ?>
