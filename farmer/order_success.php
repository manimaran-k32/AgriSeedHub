<?php
$page_title = "Order & Payment Confirmation";
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Force farmer login
check_farmer();

$farmer_id = $_SESSION['farmer_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
$is_cash = isset($_GET['type']) && $_GET['type'] === 'cash';

if ($order_id <= 0) {
    flash('error', 'Invalid order reference.', 'alert-danger');
    redirect('history.php');
}

try {
    // Fetch Order details with Farmer and Payment info
    $stmt = $pdo->prepare("SELECT o.*, f.first_name, f.last_name, f.phone AS farmer_phone, f.address AS farmer_address,
                                  p.id AS payment_id, p.method AS pay_method, p.status AS pay_status, p.transaction_id, p.amount AS pay_amount, p.created_at AS payment_time,
                                  d.status AS del_status, d.delivery_date, d.tracker_notes
                           FROM orders o
                           JOIN farmers f ON o.farmer_id = f.id
                           LEFT JOIN payments p ON o.id = p.order_id
                           LEFT JOIN deliveries d ON o.id = d.order_id
                           WHERE o.id = ? AND o.farmer_id = ?");
    $stmt->execute([$order_id, $farmer_id]);
    $order = $stmt->fetch();

    if (!$order) {
        flash('error', 'Order not found or access denied.', 'alert-danger');
        redirect('history.php');
    }

    // Fetch line items for this order
    $stmt_items = $pdo->prepare("SELECT oi.*, s.name AS seed_name, s.variety AS seed_variety, s.category AS seed_category, s.type AS seed_type, s.image AS seed_image
                                 FROM order_items oi
                                 JOIN seeds s ON oi.seed_id = s.id
                                 WHERE oi.order_id = ?");
    $stmt_items->execute([$order_id]);
    $order_items = $stmt_items->fetchAll();

} catch (PDOException $e) {
    flash('error', 'Database error: ' . $e->getMessage(), 'alert-danger');
    redirect('history.php');
}

$pay_method = $order['pay_method'] ?? ($is_cash ? 'Cash' : 'UPI');
$pay_status = $order['pay_status'] ?? ($is_cash ? 'Pending' : 'Completed');
$is_paid = ($pay_status === 'Completed');

include_once __DIR__ . '/../includes/header.php';
?>

<style>
/* Success Page Aesthetics */
.success-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.08);
    border: none;
    overflow: hidden;
}

.success-header-banner {
    background: linear-gradient(135deg, #1e4620 0%, #2d6632 100%);
    color: #ffffff;
    padding: 3rem 1.5rem 2.5rem;
    position: relative;
    text-align: center;
}

.success-header-banner::after {
    content: '';
    position: absolute;
    bottom: -15px;
    left: 0;
    right: 0;
    height: 30px;
    background: #ffffff;
    border-radius: 24px 24px 0 0;
}

/* Animated Checkmark Circle */
.success-icon-wrapper {
    width: 90px;
    height: 90px;
    margin: 0 auto 1.25rem;
    background: #ffffff;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
    animation: bounceIn 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}

.success-icon-wrapper i {
    font-size: 3rem;
    color: #28a745;
}

@keyframes bounceIn {
    0% { transform: scale(0.3); opacity: 0; }
    50% { transform: scale(1.1); }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); opacity: 1; }
}

.receipt-box {
    background: #f8faf8;
    border: 2px dashed #c8dec8;
    border-radius: 12px;
    padding: 1.5rem;
}

.badge-paid {
    background-color: #d1e7dd;
    color: #0f5132;
    border: 1px solid #badbcc;
    font-weight: 600;
}

.badge-cod {
    background-color: #fff3cd;
    color: #664d03;
    border: 1px solid #ffecb5;
    font-weight: 600;
}

.copy-btn {
    cursor: pointer;
    transition: all 0.2s;
}
.copy-btn:hover {
    color: #1e4620;
}

/* Confetti canvas */
#confetti-canvas {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    z-index: 9999;
}

@media print {
    body * {
        visibility: hidden;
    }
    #printable-receipt, #printable-receipt * {
        visibility: visible;
    }
    #printable-receipt {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .no-print {
        display: none !important;
    }
}
</style>

<!-- Canvas for celebratory confetti -->
<canvas id="confetti-canvas"></canvas>

<div class="row justify-content-center my-4" id="printable-receipt">
    <div class="col-lg-9 col-xl-8">
        <div class="card success-card">
            <!-- Header Banner -->
            <div class="success-header-banner">
                <div class="success-icon-wrapper">
                    <?php if ($is_paid): ?>
                        <i class="fa-solid fa-circle-check text-success"></i>
                    <?php else: ?>
                        <i class="fa-solid fa-hand-holding-dollar text-warning"></i>
                    <?php endif; ?>
                </div>

                <?php if ($is_paid): ?>
                    <h2 class="fw-bold mb-1 text-white">Payment Successful!</h2>
                    <p class="text-white-50 mb-0 fs-6">
                        Thank you, <strong><?php echo htmlspecialchars($_SESSION['farmer_name']); ?></strong>! Your seed order has been paid and confirmed.
                    </p>
                <?php else: ?>
                    <h2 class="fw-bold mb-1 text-white">Cash Order Confirmed!</h2>
                    <p class="text-white-50 mb-0 fs-6">
                        Thank you, <strong><?php echo htmlspecialchars($_SESSION['farmer_name']); ?></strong>! Your seeds are reserved. Please keep exact cash ready upon delivery.
                    </p>
                <?php endif; ?>
            </div>

            <div class="card-body p-4 p-md-5 pt-3">
                <!-- Receipt Summary Cards -->
                <div class="row g-3 mb-4 text-center">
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.75rem;">Order Ref</small>
                            <span class="fs-5 fw-bold text-primary">#SH-<?php echo $order['id']; ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.75rem;">Amount <?php echo $is_paid ? 'Paid' : 'Payable'; ?></small>
                            <span class="fs-5 fw-bold text-success"><?php echo format_price($order['total_amount']); ?></span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.75rem;">Payment Mode</small>
                            <span class="fs-6 fw-bold text-dark">
                                <?php if ($pay_method === 'UPI'): ?>
                                    <i class="fa-solid fa-qrcode text-success me-1"></i> UPI Transfer
                                <?php elseif ($pay_method === 'Card'): ?>
                                    <i class="fa-solid fa-credit-card text-info me-1"></i> Card
                                <?php else: ?>
                                    <i class="fa-solid fa-money-bill-wave text-warning me-1"></i> Cash on Delivery
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <div class="col-sm-6 col-md-3">
                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.75rem;">Status</small>
                            <?php if ($is_paid): ?>
                                <span class="badge badge-paid px-3 py-2"><i class="fa-solid fa-check me-1"></i> Paid & Verified</span>
                            <?php else: ?>
                                <span class="badge badge-cod px-3 py-2"><i class="fa-solid fa-clock me-1"></i> Pay on Delivery</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Transaction Details Box -->
                <div class="receipt-box mb-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-receipt me-2"></i>Payment Details</h6>
                            <ul class="list-unstyled small mb-0 text-muted">
                                <li class="mb-1"><strong>Payment Status:</strong> 
                                    <?php if ($is_paid): ?>
                                        <span class="text-success fw-bold"><i class="fa-solid fa-circle-check"></i> Completed</span>
                                    <?php else: ?>
                                        <span class="text-warning fw-bold"><i class="fa-solid fa-hourglass-half"></i> Cash on Delivery (Pending)</span>
                                    <?php endif; ?>
                                </li>
                                <?php if (!empty($order['transaction_id'])): ?>
                                    <li class="mb-1">
                                        <strong>Transaction ID:</strong> 
                                        <span class="badge bg-white text-dark border fw-mono ms-1" id="txn-id-text"><?php echo htmlspecialchars($order['transaction_id']); ?></span>
                                        <button type="button" class="btn btn-sm btn-link p-0 ms-1 copy-btn text-decoration-none" onclick="copyTxnId()" title="Copy Transaction ID">
                                            <i class="fa-regular fa-copy" id="copy-icon"></i> <span id="copy-text">Copy</span>
                                        </button>
                                    </li>
                                <?php endif; ?>
                                <li class="mb-1"><strong>Order Placed Date:</strong> <?php echo date('d M Y, h:i A', strtotime($order['created_at'])); ?></li>
                                <li><strong>Order Approval:</strong> <span class="badge bg-warning text-dark">Pending Admin Approval</span></li>
                            </ul>
                        </div>
                        <div class="col-md-6 border-start-md">
                            <h6 class="fw-bold text-primary mb-2"><i class="fa-solid fa-truck-fast me-2"></i>Delivery Farm Address</h6>
                            <p class="small text-muted mb-1">
                                <strong>Recipient:</strong> <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?><br>
                                <strong>Phone:</strong> <?php echo htmlspecialchars($order['farmer_phone']); ?><br>
                                <strong>Address:</strong> <?php echo nl2br(htmlspecialchars($order['farmer_address'])); ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Items Ordered Table -->
                <h6 class="fw-bold text-primary mb-3"><i class="fa-solid fa-leaf me-2 text-success"></i>Reserved Seed Items</h6>
                <div class="table-responsive mb-4">
                    <table class="table table-bordered align-middle mb-0">
                        <thead class="table-light small">
                            <tr>
                                <th>#</th>
                                <th>Seed Item</th>
                                <th>Category & Variety</th>
                                <th class="text-center">Quantity</th>
                                <th class="text-end">Unit Price</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $idx = 1;
                            foreach ($order_items as $item): 
                            ?>
                                <tr>
                                    <td><?php echo $idx++; ?></td>
                                    <td>
                                        <div class="fw-bold text-dark"><?php echo htmlspecialchars($item['seed_name']); ?></div>
                                        <small class="text-muted"><?php echo htmlspecialchars($item['seed_type']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">
                                            <?php echo htmlspecialchars($item['seed_category']); ?> &bull; <?php echo htmlspecialchars($item['seed_variety']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center fw-semibold"><?php echo $item['quantity']; ?> Units</td>
                                    <td class="text-end"><?php echo format_price($item['price']); ?></td>
                                    <td class="text-end fw-bold text-success"><?php echo format_price($item['quantity'] * $item['price']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="5" class="text-end text-muted">Packaging & Delivery Charges:</td>
                                <td class="text-end text-success fw-bold">FREE</td>
                            </tr>
                            <tr class="fs-6">
                                <td colspan="5" class="text-end fw-bold text-primary">Grand Total:</td>
                                <td class="text-end fw-bold text-primary fs-5"><?php echo format_price($order['total_amount']); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Next Steps Info Alert -->
                <div class="alert alert-success border-0 bg-opacity-10 bg-success p-3 rounded-3 mb-4">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-circle-info fs-3 text-success me-3"></i>
                        <div>
                            <h6 class="fw-bold mb-1 text-success">What happens next?</h6>
                            <p class="small text-muted mb-0">
                                Your seed order is in queue. The system administrator will verify seed stock quality and approve the batch. You can track packing and shipping progress live in your <a href="history.php?view_order=<?php echo $order['id']; ?>" class="fw-bold text-success">Order Tracking History</a>.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons (Hidden when printing) -->
                <div class="d-flex flex-wrap gap-2 justify-content-center justify-content-md-between align-items-center no-print">
                    <div class="d-flex gap-2">
                        <button type="button" onclick="window.print()" class="btn btn-outline-secondary">
                            <i class="fa-solid fa-print me-1"></i> Print Receipt
                        </button>
                        <a href="history.php?view_order=<?php echo $order['id']; ?>" class="btn btn-outline-primary">
                            <i class="fa-solid fa-file-lines me-1"></i> View Full Invoice
                        </a>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="history.php" class="btn btn-primary-custom">
                            <i class="fa-solid fa-clock-rotate-left me-1"></i> Order History
                        </a>
                        <a href="seeds.php" class="btn btn-secondary-custom">
                            <i class="fa-solid fa-leaf me-1"></i> Order More Seeds
                        </a>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
// Copy Transaction ID to clipboard
function copyTxnId() {
    const txn = document.getElementById('txn-id-text').innerText.trim();
    navigator.clipboard.writeText(txn).then(() => {
        const copyText = document.getElementById('copy-text');
        const copyIcon = document.getElementById('copy-icon');
        copyText.innerText = 'Copied!';
        copyIcon.className = 'fa-solid fa-check text-success';
        setTimeout(() => {
            copyText.innerText = 'Copy';
            copyIcon.className = 'fa-regular fa-copy';
        }, 2000);
    });
}

// Confetti Particle Celebration Animation
(function() {
    const canvas = document.getElementById('confetti-canvas');
    if (!canvas) return;
    const ctx = canvas.getContext('2d');
    let width = canvas.width = window.innerWidth;
    let height = canvas.height = window.innerHeight;

    window.addEventListener('resize', function() {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
    });

    const particles = [];
    const colors = ['#28a745', '#1e4620', '#d68c2d', '#20c997', '#ffc107', '#17a2b8'];

    for (let i = 0; i < 90; i++) {
        particles.push({
            x: Math.random() * width,
            y: Math.random() * (height / 2),
            r: Math.random() * 6 + 3,
            d: Math.random() * 50,
            color: colors[Math.floor(Math.random() * colors.length)],
            tilt: Math.floor(Math.random() * 10) - 10,
            tiltAngleIncremental: (Math.random() * 0.07) + 0.05,
            tiltAngle: 0
        });
    }

    let animationFrame;
    let duration = 3000; // run for 3 seconds then gently stop
    let startTime = Date.now();

    function render() {
        ctx.clearRect(0, 0, width, height);
        let remaining = Math.max(0, 1 - (Date.now() - startTime) / duration);

        for (let i = 0; i < particles.length; i++) {
            let p = particles[i];
            p.tiltAngle += p.tiltAngleIncremental;
            p.y += (Math.cos(p.d) + 3 + p.r / 2) * 0.8;
            p.x += Math.sin(p.d);
            p.tilt = Math.sin(p.tiltAngle - (i / 3)) * 15;

            ctx.beginPath();
            ctx.lineWidth = p.r;
            ctx.strokeStyle = p.color;
            ctx.globalAlpha = remaining;
            ctx.moveTo(p.x + p.tilt + (p.r / 2), p.y);
            ctx.lineTo(p.x + p.tilt, p.y + p.tilt + (p.r / 2));
            ctx.stroke();
        }

        if (remaining > 0) {
            animationFrame = requestAnimationFrame(render);
        } else {
            ctx.clearRect(0, 0, width, height);
            cancelAnimationFrame(animationFrame);
        }
    }

    render();
})();
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
