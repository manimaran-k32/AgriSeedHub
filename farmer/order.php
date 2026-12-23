<?php
$page_title = "Checkout & Confirm Order";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login check
check_farmer();

$farmer_id = $_SESSION['farmer_id'];

// Check if placing the final order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $payment_method = sanitize($_POST['payment_method'] ?? '');
    $delivery_address = sanitize($_POST['delivery_address'] ?? '');
    $delivery_phone = sanitize($_POST['delivery_phone'] ?? '');

    if (empty($payment_method) || empty($delivery_address) || empty($delivery_phone)) {
        flash('error', 'All contact, address, and payment fields are required.', 'alert-danger');
        redirect('order.php');
    }

    // Get checkout items from cart
    $cart_data = get_cart_details($pdo);
    $items = $cart_data['items'];
    $total_amount = $cart_data['subtotal'];

    if (empty($items)) {
        flash('error', 'Your cart is empty. Please add seeds before checking out.', 'alert-warning');
        redirect('seeds.php');
    }

    try {
        // 1. Verify stock availability for ALL items before modifying anything
        foreach ($items as $item) {
            $stmt = $pdo->prepare("SELECT s.*, st.current_stock FROM seeds s LEFT JOIN stock st ON s.id = st.seed_id WHERE s.id = ?");
            $stmt->execute([$item['seed_id']]);
            $seed_row = $stmt->fetch();

            $avail = intval($seed_row['current_stock'] ?? $seed_row['quantity']);
            if ($item['quantity'] > $avail) {
                flash('error', "Sorry! Insufficient stock for '{$item['name']}'. Available: {$avail} units.", 'alert-danger');
                redirect('cart.php');
            }
        }

        // 2. Begin atomic transaction
        $pdo->beginTransaction();

        // 3. Insert into orders table
        $stmt = $pdo->prepare("INSERT INTO orders (farmer_id, total_amount, status) VALUES (?, ?, 'Pending')");
        $stmt->execute([$farmer_id, $total_amount]);
        $order_id = $pdo->lastInsertId();

        // 4. Insert each order item and decrement stock
        $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, seed_id, quantity, price) VALUES (?, ?, ?, ?)");
        $stmt_stock_stock = $pdo->prepare("UPDATE stock SET current_stock = current_stock - ? WHERE seed_id = ?");
        $stmt_stock_seeds = $pdo->prepare("UPDATE seeds SET quantity = quantity - ? WHERE id = ?");
        $stmt_status_update = $pdo->prepare("UPDATE seeds SET status = 'Out of Stock' WHERE id = ? AND quantity <= 0");

        foreach ($items as $item) {
            // Insert item
            $stmt_item->execute([$order_id, $item['seed_id'], $item['quantity'], $item['unit_price']]);

            // Deduct stock
            $stmt_stock_stock->execute([$item['quantity'], $item['seed_id']]);
            $stmt_stock_seeds->execute([$item['quantity'], $item['seed_id']]);
            $stmt_status_update->execute([$item['seed_id']]);
        }

        // 5. Insert Payment record
        $payment_status = ($payment_method === 'Cash') ? 'Pending' : 'Pending';
        $stmt_payment = $pdo->prepare("INSERT INTO payments (order_id, method, amount, status) VALUES (?, ?, ?, ?)");
        $stmt_payment->execute([$order_id, $payment_method, $total_amount, $payment_status]);
        $payment_id = $pdo->lastInsertId();

        // 6. Create Delivery record
        $stmt_delivery = $pdo->prepare("INSERT INTO deliveries (order_id, status) VALUES (?, 'Pending')");
        $stmt_delivery->execute([$order_id]);

        // 7. Commit transaction
        $pdo->commit();

        // 8. Clear the cart upon successful order creation
        clear_cart();

        // 9. Redirect based on payment type
        if ($payment_method === 'Cash') {
            redirect("order_success.php?order_id={$order_id}&type=cash");
        } else {
            $_SESSION['pending_payment'] = [
                'order_id' => $order_id,
                'payment_id' => $payment_id,
                'method' => $payment_method,
                'amount' => $total_amount
            ];
            redirect('payment.php');
        }

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('error', 'Error placing order: ' . $e->getMessage(), 'alert-danger');
        redirect('cart.php');
    }
}

// Prepare order summary display for checkout
$cart_data = get_cart_details($pdo);
$items = $cart_data['items'];
$total_amount = $cart_data['subtotal'];
$total_items = $cart_data['total_items'];

if (empty($items)) {
    flash('error', 'Your cart is empty. Please add seeds from catalog to proceed to checkout.', 'alert-warning');
    redirect('seeds.php');
}

// Fetch farmer profile for auto-filling address & phone
try {
    $stmt = $pdo->prepare("SELECT phone, address FROM farmers WHERE id = ?");
    $stmt->execute([$farmer_id]);
    $farmer = $stmt->fetch();
} catch (PDOException $e) {
    die($e->getMessage());
}

include_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-cart-shopping me-2"></i>Order Checkout</h2>
        <p class="text-muted mb-0">Review items, provide delivery details, and choose payment method</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <a href="cart.php" class="btn btn-outline-secondary">
            <i class="fa-solid fa-pen-to-square me-1"></i> Edit Cart (<?php echo count($items); ?> Items)
        </a>
    </div>
</div>

<div class="row g-4">
    <!-- Order Summary Table -->
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-basket-shopping text-warning me-2"></i>Order Summary (<?php echo count($items); ?> Items)</h5>
            </div>
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-3">
                            <thead class="table-light small">
                                <tr>
                                    <th>Seed Item</th>
                                    <th class="text-center">Qty</th>
                                    <th class="text-end">Price</th>
                                    <th class="text-end">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-bold"><?php echo htmlspecialchars($item['name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($item['variety']); ?> (<?php echo htmlspecialchars($item['category']); ?>)</small>
                                        </td>
                                        <td class="text-center fw-semibold"><?php echo $item['quantity']; ?></td>
                                        <td class="text-end small"><?php echo format_price($item['unit_price']); ?></td>
                                        <td class="text-end fw-bold text-dark"><?php echo format_price($item['subtotal']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="border-top">
                                    <td colspan="3" class="text-muted pt-3">Delivery & Packaging:</td>
                                    <td class="text-end text-success fw-bold pt-3">FREE</td>
                                </tr>
                                <tr>
                                    <td colspan="3" class="fs-5 fw-bold text-primary pt-2">Grand Total:</td>
                                    <td class="fs-5 fw-bold text-primary text-end pt-2"><?php echo format_price($total_amount); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <div class="alert alert-warning mb-0 small" role="alert">
                    <i class="fa-solid fa-info-circle me-1"></i>
                    <strong>Important Note:</strong> Stock will be officially reserved once order is placed. Orders are processed on priority for active certified farmers.
                </div>
            </div>
        </div>
    </div>

    <!-- Delivery & Payment Form -->
    <div class="col-lg-6">
        <div class="card card-custom h-100">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fa-solid fa-truck-fast text-warning me-2"></i>Shipping & Payment Details</h5>
            </div>
            <div class="card-body p-4">
                <form action="order.php" method="POST" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="delivery_phone" class="form-label fw-bold">Contact Phone Number <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-phone"></i></span>
                            <input type="tel" class="form-control" name="delivery_phone" id="delivery_phone" value="<?php echo htmlspecialchars($farmer['phone'] ?? ''); ?>" placeholder="10-digit mobile number" required>
                        </div>
                        <div class="invalid-feedback">Please enter contact phone number.</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="delivery_address" class="form-label fw-bold">Delivery Farm / House Address <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-location-dot"></i></span>
                            <textarea class="form-control" name="delivery_address" id="delivery_address" rows="3" placeholder="Farm address, village, district, state, pincode" required><?php echo htmlspecialchars($farmer['address'] ?? ''); ?></textarea>
                        </div>
                        <div class="invalid-feedback">Please enter delivery address.</div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">Select Payment Mode <span class="text-danger">*</span></label>
                        <div class="row g-2">
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_cash" value="Cash" checked>
                                <label class="btn btn-outline-success w-100 py-3" for="pay_cash">
                                    <i class="fa-solid fa-money-bill-wave d-block fs-3 mb-1"></i>
                                    <span class="fw-bold">Cash</span>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_upi" value="UPI">
                                <label class="btn btn-outline-success w-100 py-3" for="pay_upi">
                                    <i class="fa-solid fa-qrcode d-block fs-3 mb-1"></i>
                                    <span class="fw-bold">UPI Scan</span>
                                </label>
                            </div>
                            <div class="col-4">
                                <input type="radio" class="btn-check" name="payment_method" id="pay_card" value="Card">
                                <label class="btn btn-outline-success w-100 py-3" for="pay_card">
                                    <i class="fa-solid fa-credit-card d-block fs-3 mb-1"></i>
                                    <span class="fw-bold">Card</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="place_order" class="btn btn-primary-custom w-100 py-3 fs-5 fw-bold shadow-sm">
                        <i class="fa-solid fa-check-circle me-2"></i> Confirm & Place Order (<?php echo format_price($total_amount); ?>)
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include_once '../includes/footer.php'; ?>
