<?php
$page_title = "Manage Bookings & Orders";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force admin login
check_admin();

$errors = [];
$success_msg = '';

// Handle Order Approval
if (isset($_GET['approve'])) {
    $order_id = intval($_GET['approve']);
    
    try {
        $pdo->beginTransaction();

        // Update Order Status to Approved
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Approved' WHERE id = ?");
        $stmt->execute([$order_id]);

        // Update Delivery status to Packed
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
        flash('success', 'Order #' . $order_id . ' approved successfully. Delivery marked as Packed.', 'alert-success');
        redirect('manage_orders.php');

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Approval failed: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_orders.php');
    }
}

// Handle Direct Mark as Delivered
if (isset($_GET['deliver'])) {
    $order_id = intval($_GET['deliver']);

    try {
        $pdo->beginTransaction();

        // Update Order Status to Delivered
        $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE id = ?");
        $stmt->execute([$order_id]);

        // Update Delivery status to Delivered and set delivery date if not set
        $stmt = $pdo->prepare("UPDATE deliveries SET status = 'Delivered', delivery_date = COALESCE(delivery_date, CURDATE()) WHERE order_id = ?");
        $stmt->execute([$order_id]);

        // Mark payment as Completed (Cash received on delivery or online settled)
        $stmt = $pdo->prepare("UPDATE payments SET status = 'Completed' WHERE order_id = ?");
        $stmt->execute([$order_id]);

        $pdo->commit();
        flash('success', 'Order #' . $order_id . ' marked as Delivered and Payment completed.', 'alert-success');
        redirect('manage_orders.php');

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Failed to mark as delivered: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_orders.php');
    }
}

// Handle Direct Payment Status Updates
if (isset($_GET['mark_paid'])) {
    $order_id = intval($_GET['mark_paid']);
    try {
        $stmt = $pdo->prepare("UPDATE payments SET status = 'Completed' WHERE order_id = ?");
        $stmt->execute([$order_id]);
        flash('success', 'Payment for Order #' . $order_id . ' marked as Paid.', 'alert-success');
        redirect('manage_orders.php');
    } catch (PDOException $e) {
        flash('error', 'Payment update failed: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_orders.php');
    }
}

if (isset($_GET['mark_pending'])) {
    $order_id = intval($_GET['mark_pending']);
    try {
        $stmt = $pdo->prepare("UPDATE payments SET status = 'Pending' WHERE order_id = ?");
        $stmt->execute([$order_id]);
        flash('success', 'Payment for Order #' . $order_id . ' marked as Pending.', 'alert-warning');
        redirect('manage_orders.php');
    } catch (PDOException $e) {
        flash('error', 'Payment update failed: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_orders.php');
    }
}

// Handle Order Rejection (Restores stock units back to inventory)
if (isset($_GET['reject'])) {
    $order_id = intval($_GET['reject']);

    try {
        $pdo->beginTransaction();

        // Check if order was already rejected to prevent duplicate restore
        $stmt = $pdo->prepare("SELECT status FROM orders WHERE id = ?");
        $stmt->execute([$order_id]);
        $curr_status = $stmt->fetchColumn();

        if ($curr_status && $curr_status !== 'Rejected') {
            // Retrieve order items to restore stock
            $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
            $stmt->execute([$order_id]);
            $items = $stmt->fetchAll();

            foreach ($items as $item) {
                // Restore into stock table
                $stmt = $pdo->prepare("UPDATE stock SET current_stock = current_stock + ? WHERE seed_id = ?");
                $stmt->execute([$item['quantity'], $item['seed_id']]);

                // Restore into seeds table quantity
                $stmt = $pdo->prepare("UPDATE seeds SET quantity = quantity + ? WHERE id = ?");
                $stmt->execute([$item['quantity'], $item['seed_id']]);

                // Update seed status to Available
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
        flash('success', 'Order #' . $order_id . ' has been rejected, payment & delivery marked as Failed/Cancelled, and reserved stock units restored.', 'alert-success');
        redirect('manage_orders.php');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Rejection failed: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_orders.php');
    }
}

// Handle Delivery & Payment Status Update via Modal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_delivery'])) {
    $order_id = intval($_POST['order_id']);
    $del_status = sanitize($_POST['delivery_status']);
    $pay_status = isset($_POST['payment_status']) ? sanitize($_POST['payment_status']) : '';
    $notes = sanitize($_POST['tracker_notes']);
    $delivery_date = !empty($_POST['delivery_date']) ? sanitize($_POST['delivery_date']) : null;

    try {
        $pdo->beginTransaction();

        // Update deliveries table
        $stmt = $pdo->prepare("UPDATE deliveries SET status = ?, tracker_notes = ?, delivery_date = ? WHERE order_id = ?");
        $stmt->execute([$del_status, $notes, $delivery_date, $order_id]);

        // Synchronize Order status based on Delivery status
        if ($del_status === 'Delivered') {
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Delivered' WHERE id = ?");
            $stmt->execute([$order_id]);

            // When delivered, auto-mark payment as Completed if not rejected
            if (empty($pay_status) || $pay_status === 'Completed') {
                $stmt = $pdo->prepare("UPDATE payments SET status = 'Completed' WHERE order_id = ?");
                $stmt->execute([$order_id]);
            }
            if (empty($delivery_date)) {
                $stmt = $pdo->prepare("UPDATE deliveries SET delivery_date = CURDATE() WHERE order_id = ?");
                $stmt->execute([$order_id]);
            }
        } elseif (in_array($del_status, ['Packed', 'Shipped'])) {
            // Keep or move order to Approved status
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Approved' WHERE id = ? AND status != 'Rejected'");
            $stmt->execute([$order_id]);
        } elseif ($del_status === 'Cancelled' || $del_status === 'Failed') {
            // Cancelled delivery syncs order to Rejected and payment to Failed
            $stmt = $pdo->prepare("UPDATE orders SET status = 'Rejected' WHERE id = ?");
            $stmt->execute([$order_id]);
            $stmt = $pdo->prepare("UPDATE payments SET status = 'Failed' WHERE order_id = ?");
            $stmt->execute([$order_id]);
        } elseif ($del_status === 'Pending') {
            // If delivery is reverted to Pending, update order status appropriately
            $stmt_curr = $pdo->prepare("SELECT o.status, p.status as p_status FROM orders o LEFT JOIN payments p ON o.id = p.order_id WHERE o.id = ?");
            $stmt_curr->execute([$order_id]);
            $curr_order = $stmt_curr->fetch();
            
            if ($curr_order && $curr_order['status'] === 'Delivered') {
                // Revert from Delivered to Pending or Approved
                $new_order_status = ($curr_order['p_status'] === 'Completed') ? 'Approved' : 'Pending';
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->execute([$new_order_status, $order_id]);
            }
        }

        // Update explicit payment status if selected in modal
        if (!empty($pay_status) && in_array($pay_status, ['Pending', 'Completed', 'Failed'])) {
            $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE order_id = ?");
            $stmt->execute([$pay_status, $order_id]);
        }

        $pdo->commit();
        flash('success', 'Order #' . $order_id . ' logistics and payment details updated successfully.', 'alert-success');
        redirect('manage_orders.php');
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Failed to update tracking: ' . $e->getMessage(), 'alert-danger');
        redirect('manage_orders.php');
    }
}

// Filter status support
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Counts for filter pills
try {
    $counts_raw = $pdo->query("SELECT status, COUNT(id) as cnt FROM orders GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
    $total_all_orders = array_sum($counts_raw);
    $cnt_pending = $counts_raw['Pending'] ?? 0;
    $cnt_approved = $counts_raw['Approved'] ?? 0;
    $cnt_delivered = $counts_raw['Delivered'] ?? 0;
    $cnt_rejected = $counts_raw['Rejected'] ?? 0;
} catch (PDOException $e) {
    $total_all_orders = $cnt_pending = $cnt_approved = $cnt_delivered = $cnt_rejected = 0;
}

// Fetch orders with details
try {
    $where_clause = "";
    $params = [];
    if (!empty($status_filter) && in_array($status_filter, ['Pending', 'Approved', 'Delivered', 'Rejected'])) {
        $where_clause = "WHERE o.status = :status";
        $params[':status'] = $status_filter;
    }

    $query = "SELECT o.*, 
                     f.first_name, f.last_name, f.email AS farmer_email, f.phone AS farmer_phone, f.address AS farmer_address,
                     p.method AS pay_method, p.status AS pay_status, p.transaction_id,
                     d.status AS del_status, d.delivery_date, d.tracker_notes,
                     (SELECT GROUP_CONCAT(CONCAT(s.name, ' (Qty: ', oi.quantity, ')') SEPARATOR '<br>') 
                      FROM order_items oi 
                      JOIN seeds s ON oi.seed_id = s.id 
                      WHERE oi.order_id = o.id) AS seed_summary,
                     (SELECT SUM(oi.quantity) FROM order_items oi WHERE oi.order_id = o.id) AS total_qty,
                     (SELECT COUNT(oi.id) FROM order_items oi WHERE oi.order_id = o.id) AS total_varieties
              FROM orders o
              JOIN farmers f ON o.farmer_id = f.id
              LEFT JOIN payments p ON o.id = p.order_id
              LEFT JOIN deliveries d ON o.id = d.order_id
              $where_clause
              ORDER BY o.created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die($e->getMessage());
}

include_once '../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-cart-flatbed-suitcases me-2"></i>Order & Logistics Management</h2>
        <p class="text-muted mb-0">Track customer orders, approve stocks, and manage dispatch logistics</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="manage_orders.php" class="btn btn-sm <?php echo empty($status_filter) ? 'btn-success' : 'btn-outline-secondary'; ?>">
            All Orders <span class="badge bg-light text-dark ms-1"><?php echo $total_all_orders; ?></span>
        </a>
        <a href="manage_orders.php?status=Pending" class="btn btn-sm <?php echo $status_filter === 'Pending' ? 'btn-warning text-dark fw-bold' : 'btn-outline-warning text-dark'; ?>">
            <i class="fa-solid fa-clock me-1"></i>Pending <span class="badge bg-warning text-dark border ms-1"><?php echo $cnt_pending; ?></span>
        </a>
        <a href="manage_orders.php?status=Approved" class="btn btn-sm <?php echo $status_filter === 'Approved' ? 'btn-info text-white' : 'btn-outline-info'; ?>">
            <i class="fa-solid fa-check me-1"></i>Approved <span class="badge bg-info text-white ms-1"><?php echo $cnt_approved; ?></span>
        </a>
        <a href="manage_orders.php?status=Delivered" class="btn btn-sm <?php echo $status_filter === 'Delivered' ? 'btn-success' : 'btn-outline-success'; ?>">
            <i class="fa-solid fa-truck-fast me-1"></i>Delivered <span class="badge bg-success text-white ms-1"><?php echo $cnt_delivered; ?></span>
        </a>
        <a href="manage_orders.php?status=Rejected" class="btn btn-sm <?php echo $status_filter === 'Rejected' ? 'btn-danger' : 'btn-outline-danger'; ?>">
            <i class="fa-solid fa-ban me-1"></i>Rejected (Failed) <span class="badge bg-danger text-white ms-1"><?php echo $cnt_rejected; ?></span>
        </a>
    </div>
</div>

<div class="card card-custom shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table id="ordersTable" class="table table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Farmer</th>
                        <th>Seed Items</th>
                        <th>Date</th>
                        <th>Total Amount</th>
                        <th>Payment</th>
                        <th>Delivery Status</th>
                        <th>Order Status</th>
                        <th class="text-end pe-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): 
                        $is_rejected = ($order['status'] === 'Rejected');
                    ?>
                        <tr class="<?php echo $is_rejected ? 'table-light' : ''; ?>">
                            <td class="fw-bold text-primary">#SH-<?php echo $order['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></strong>
                                <span class="d-block small text-muted"><i class="fa-solid fa-phone me-1 small"></i><?php echo htmlspecialchars($order['farmer_phone']); ?></span>
                            </td>
                            <td>
                                <div class="small fw-semibold">
                                    <?php echo !empty($order['seed_summary']) ? $order['seed_summary'] : '<span class="text-muted">No items</span>'; ?>
                                </div>
                                <span class="badge bg-light text-dark border small mt-1">
                                    <?php echo intval($order['total_varieties'] ?? 1); ?> Varieties (<?php echo intval($order['total_qty'] ?? 1); ?> Total Units)
                                </span>
                            </td>
                            <td><small class="text-muted"><?php echo date('d M Y', strtotime($order['created_at'])); ?></small></td>
                            <td class="fw-bold text-success fs-6"><?php echo format_price($order['total_amount']); ?></td>
                            <td>
                                <span class="d-block small text-muted fw-semibold mb-1">
                                    <?php 
                                    $pay_icon = 'fa-money-bill';
                                    if ($order['pay_method'] === 'UPI') $pay_icon = 'fa-qrcode';
                                    elseif ($order['pay_method'] === 'Card') $pay_icon = 'fa-credit-card';
                                    ?>
                                    <i class="fa-solid <?php echo $pay_icon; ?> me-1"></i><?php echo htmlspecialchars($order['pay_method'] ?? 'Cash'); ?>
                                </span>
                                <?php if ($is_rejected || $order['pay_status'] === 'Failed'): ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Failed</span>
                                <?php elseif ($order['pay_status'] === 'Completed'): ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Paid</span>
                                <?php else: ?>
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                if ($is_rejected || in_array($order['del_status'], ['Cancelled', 'Failed'])) {
                                    $del_badge = 'bg-danger text-white';
                                    $del_icon = 'fa-ban';
                                    $del_label = 'Cancelled (Failed)';
                                } elseif ($order['del_status'] === 'Pending') {
                                    $del_badge = 'bg-warning text-dark';
                                    $del_icon = 'fa-clock';
                                    $del_label = 'Pending';
                                } elseif ($order['del_status'] === 'Packed') {
                                    $del_badge = 'bg-info text-white';
                                    $del_icon = 'fa-box-archive';
                                    $del_label = 'Packed';
                                } elseif ($order['del_status'] === 'Shipped') {
                                    $del_badge = 'bg-primary text-white';
                                    $del_icon = 'fa-truck-ramp-box';
                                    $del_label = 'Shipped';
                                } elseif ($order['del_status'] === 'Delivered') {
                                    $del_badge = 'bg-success text-white';
                                    $del_icon = 'fa-truck-fast';
                                    $del_label = 'Delivered';
                                } else {
                                    $del_badge = 'bg-secondary';
                                    $del_icon = 'fa-box';
                                    $del_label = htmlspecialchars($order['del_status'] ?? 'Pending');
                                }
                                ?>
                                <span class="badge <?php echo $del_badge; ?>"><i class="fa-solid <?php echo $del_icon; ?> me-1"></i><?php echo $del_label; ?></span>
                                <?php if (!empty($order['delivery_date'])): ?>
                                    <span class="d-block small text-muted mt-1"><i class="fa-regular fa-calendar-check me-1"></i><?php echo date('d M Y', strtotime($order['delivery_date'])); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($order['status'] === 'Pending'): ?>
                                    <span class="badge bg-warning text-dark"><i class="fa-solid fa-clock me-1"></i>Pending</span>
                                <?php elseif ($order['status'] === 'Approved'): ?>
                                    <span class="badge bg-info text-white"><i class="fa-solid fa-check me-1"></i>Approved</span>
                                <?php elseif ($order['status'] === 'Delivered'): ?>
                                    <span class="badge bg-success"><i class="fa-solid fa-circle-check me-1"></i>Delivered</span>
                                <?php elseif ($order['status'] === 'Rejected'): ?>
                                    <span class="badge bg-danger"><i class="fa-solid fa-circle-xmark me-1"></i>Rejected (Failed)</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-3">
                                <div class="dropdown">
                                    <button class="btn btn-outline-success btn-sm dropdown-toggle shadow-sm" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        Action
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end border-0 shadow">
                                        <?php if ($order['status'] === 'Pending'): ?>
                                            <li><a class="dropdown-item py-2 text-success fw-semibold" href="manage_orders.php?approve=<?php echo $order['id']; ?>" onclick="return confirm('Confirm order approval? This will confirm seed stock booking.')"><i class="fa-solid fa-check me-2"></i>Approve Order</a></li>
                                            <li><a class="dropdown-item py-2 text-danger fw-semibold" href="manage_orders.php?reject=<?php echo $order['id']; ?>" onclick="return confirm('Are you sure you want to reject this order? Seed stock will be restored and all statuses set to Failed.')"><i class="fa-solid fa-ban me-2"></i>Reject Order</a></li>
                                            <li><hr class="dropdown-divider"></li>
                                        <?php endif; ?>

                                        <?php if ($order['status'] !== 'Rejected'): ?>
                                            <li><a class="dropdown-item py-2 text-primary" href="#" data-bs-toggle="modal" data-bs-target="#deliveryModal<?php echo $order['id']; ?>"><i class="fa-solid fa-truck-fast me-2 text-primary"></i>Track & Dispatch</a></li>
                                            
                                            <?php if ($order['status'] !== 'Delivered'): ?>
                                                <li><a class="dropdown-item py-2 text-success" href="manage_orders.php?deliver=<?php echo $order['id']; ?>" onclick="return confirm('Mark Order #SH-<?php echo $order['id']; ?> as Delivered and complete payment?')"><i class="fa-solid fa-box-open me-2 text-success"></i>Mark as Delivered</a></li>
                                            <?php endif; ?>

                                            <?php if ($order['pay_status'] !== 'Completed'): ?>
                                                <li><a class="dropdown-item py-2 text-warning" href="manage_orders.php?mark_paid=<?php echo $order['id']; ?>"><i class="fa-solid fa-hand-holding-dollar me-2 text-warning"></i>Mark Payment as Paid</a></li>
                                            <?php else: ?>
                                                <li><a class="dropdown-item py-2 text-muted" href="manage_orders.php?mark_pending=<?php echo $order['id']; ?>"><i class="fa-solid fa-rotate-left me-2"></i>Revert Payment to Pending</a></li>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <li><span class="dropdown-item py-2 text-danger disabled"><i class="fa-solid fa-ban me-2"></i>Order Rejected & Cancelled</span></li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Delivery & Logistics Modals -->
<?php foreach ($orders as $order): ?>
    <div class="modal fade" id="deliveryModal<?php echo $order['id']; ?>" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                    <h5 class="modal-title text-white"><i class="fa-solid fa-truck-fast me-2 text-warning"></i>Update Logistics & Tracking</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="manage_orders.php" method="POST">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    <div class="modal-body p-4">
                        <!-- Order Summary Card inside Modal -->
                        <div class="card bg-light border-0 mb-3 p-3 small">
                            <div class="d-flex justify-content-between">
                                <span class="fw-bold text-primary">Order #SH-<?php echo $order['id']; ?></span>
                                <span class="fw-bold text-success"><?php echo format_price($order['total_amount']); ?> (<?php echo htmlspecialchars($order['pay_method'] ?? 'Cash'); ?>)</span>
                            </div>
                            <div class="mt-1">
                                <strong>Farmer:</strong> <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?> (<?php echo htmlspecialchars($order['farmer_phone']); ?>)
                            </div>
                            <div class="text-muted mt-1">
                                <strong>Delivery Address:</strong> <?php echo htmlspecialchars($order['farmer_address'] ?? 'Address on file'); ?>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="delivery_status<?php echo $order['id']; ?>" class="form-label fw-bold">Delivery Status</label>
                                <select class="form-select" name="delivery_status" id="delivery_status<?php echo $order['id']; ?>">
                                    <option value="Pending" <?php echo ($order['del_status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Packed" <?php echo ($order['del_status'] === 'Packed') ? 'selected' : ''; ?>>Packed</option>
                                    <option value="Shipped" <?php echo ($order['del_status'] === 'Shipped') ? 'selected' : ''; ?>>Shipped</option>
                                    <option value="Delivered" <?php echo ($order['del_status'] === 'Delivered') ? 'selected' : ''; ?>>Delivered</option>
                                    <option value="Cancelled" <?php echo (in_array($order['del_status'], ['Cancelled', 'Failed'])) ? 'selected' : ''; ?>>Cancelled (Failed)</option>
                                </select>
                                <small class="text-muted">Setting to Delivered updates order to Delivered</small>
                            </div>
                            <div class="col-md-6">
                                <label for="payment_status<?php echo $order['id']; ?>" class="form-label fw-bold">Payment Status</label>
                                <select class="form-select" name="payment_status" id="payment_status<?php echo $order['id']; ?>">
                                    <option value="Pending" <?php echo ($order['pay_status'] === 'Pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="Completed" <?php echo ($order['pay_status'] === 'Completed') ? 'selected' : ''; ?>>Completed (Paid)</option>
                                    <option value="Failed" <?php echo ($order['pay_status'] === 'Failed' || $order['status'] === 'Rejected') ? 'selected' : ''; ?>>Failed</option>
                                </select>
                                <small class="text-muted">Payment status for this order</small>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label for="delivery_date<?php echo $order['id']; ?>" class="form-label fw-bold">Delivery Completion Date</label>
                            <input type="date" class="form-control" name="delivery_date" id="delivery_date<?php echo $order['id']; ?>" value="<?php echo $order['delivery_date'] ?? ''; ?>">
                        </div>

                        <div class="mt-3">
                            <label for="tracker_notes<?php echo $order['id']; ?>" class="form-label fw-bold">Logistics Tracking / Consignment Notes</label>
                            <textarea class="form-control" name="tracker_notes" id="tracker_notes<?php echo $order['id']; ?>" rows="3" placeholder="Courier: BlueDart / SpeedPost. Consignment ID: BD-99482. Dispatched via Hub A."><?php echo htmlspecialchars($order['tracker_notes'] ?? ''); ?></textarea>
                        </div>
                    </div>
                    <div class="modal-footer bg-light">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="update_delivery" class="btn btn-primary-custom">Update Details</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endforeach; ?>

<script>
document.addEventListener("DOMContentLoaded", function() {
    if ($.fn.DataTable.isDataTable('#ordersTable')) {
        $('#ordersTable').DataTable().destroy();
    }
    $('#ordersTable').DataTable({
        "order": [[ 0, "desc" ]]
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
