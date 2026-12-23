<?php
$page_title = "UPI Payment Gateway";
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

// Force farmer login
check_farmer();

if (!isset($_SESSION['pending_payment'])) {
    flash('error', 'No pending payment found.', 'alert-danger');
    redirect('history.php');
}

$payment_info = $_SESSION['pending_payment'];
$order_id = $payment_info['order_id'];
$payment_id = $payment_info['payment_id'];
$method = $payment_info['method'];
$amount = floatval($payment_info['amount']);

$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['process_simulated_payment'])) {
    // Generate realistic transaction ID (TXN- followed by 10 alphanumeric characters)
    $transaction_id = 'TXN-' . strtoupper(bin2hex(random_bytes(6)));

    try {
        // Update payment status to Completed
        $stmt = $pdo->prepare("UPDATE payments SET status = 'Completed', transaction_id = ? WHERE id = ?");
        $stmt->execute([$transaction_id, $payment_id]);

        // Clean up payment session
        unset($_SESSION['pending_payment']);

        // Redirect directly to the farmer Order & Payment Success page
        redirect("order_success.php?order_id={$order_id}&txn={$transaction_id}");
    } catch (PDOException $e) {
        $errors[] = "Payment processing failed: " . $e->getMessage();
    }
}

// Generate standard NPCI UPI Payment URI
$upi_vpa = "agriseedhub@upi";
$upi_payee_name = "AgriSeedHub System";
$upi_amount_formatted = number_format($amount, 2, '.', '');
$upi_note = "SeedOrder_SH-" . $order_id;
$upi_uri = "upi://pay?pa=" . urlencode($upi_vpa) . "&pn=" . urlencode($upi_payee_name) . "&am=" . $upi_amount_formatted . "&cu=INR&tn=" . urlencode($upi_note);

include_once __DIR__ . '/../includes/header.php';
?>

<style>
.gateway-card {
    border-radius: 16px;
    box-shadow: 0 10px 35px rgba(0, 0, 0, 0.1);
    overflow: hidden;
    border: none;
    background: #ffffff;
}

.gateway-header {
    background: linear-gradient(135deg, #1e4620 0%, #2d6632 100%) !important;
    padding: 1.5rem;
    color: #ffffff;
    text-align: center;
}

/* Dynamic QR Container */
.qr-wrapper {
    position: relative;
    display: inline-block;
    padding: 18px;
    background: #ffffff;
    border: 3px solid #1e4620;
    border-radius: 16px;
    box-shadow: 0 8px 25px rgba(30, 70, 32, 0.15);
    transition: transform 0.3s ease;
}

.qr-wrapper:hover {
    transform: scale(1.02);
}

.qr-amount-tag {
    position: absolute;
    bottom: -14px;
    left: 50%;
    transform: translateX(-50%);
    background: #1e4620;
    color: #ffffff;
    font-weight: 700;
    font-size: 0.85rem;
    padding: 3px 14px;
    border-radius: 20px;
    box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
    white-space: nowrap;
}

.upi-app-badge {
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 8px 12px;
    text-decoration: none;
    color: #333;
    font-weight: 600;
    font-size: 0.85rem;
    transition: all 0.2s ease;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
}

.upi-app-badge:hover {
    border-color: #1e4620;
    background: #f4f7f4;
    color: #1e4620;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}

.timer-badge {
    background-color: #fff3cd;
    color: #856404;
    border: 1px solid #ffeeba;
    font-weight: 600;
    border-radius: 20px;
    padding: 4px 12px;
    font-size: 0.82rem;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Processing Modal Animation */
.processing-spinner {
    width: 60px;
    height: 60px;
    border: 4px solid #e2e8f0;
    border-top: 4px solid #28a745;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    margin: 0 auto 1.5rem;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.success-animated-tick {
    width: 65px;
    height: 65px;
    border-radius: 50%;
    background: #d4edda;
    color: #28a745;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2.2rem;
    margin: 0 auto 1.5rem;
    animation: popIn 0.4s ease-out;
}

@keyframes popIn {
    0% { transform: scale(0.4); opacity: 0; }
    80% { transform: scale(1.15); }
    100% { transform: scale(1); opacity: 1; }
}
</style>

<div class="row justify-content-center my-4">
    <div class="col-md-7 col-lg-6 col-xl-5">
        <div class="card gateway-card">
            <!-- Header -->
            <div class="gateway-header">
                <div class="d-flex align-items-center justify-content-center mb-1">
                    <i class="fa-solid fa-building-columns text-warning fs-4 me-2"></i>
                    <h4 class="mb-0 text-white fw-bold">AgriSeedHub Payment Portal</h4>
                </div>
                <p class="small mb-0 text-white-50">
                    Order Ref: <span class="badge bg-warning text-dark fw-bold">#SH-<?php echo $order_id; ?></span> &bull; 
                    Total Amount: <span class="fw-bold text-white fs-6"><?php echo format_price($amount); ?></span>
                </p>
            </div>

            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($errors[0]); ?>
                    </div>
                <?php endif; ?>

                <form id="paymentForm" action="payment.php" method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="process_simulated_payment" value="1">
                    
                    <?php if ($method === 'UPI'): ?>
                        <!-- UPI Live Dynamic QR Code Section -->
                        <div class="text-center mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 small">
                                    <i class="fa-solid fa-bolt me-1"></i> Instant UPI
                                </span>
                                <div class="timer-badge" id="countdown-badge">
                                    <i class="fa-regular fa-clock"></i> Expires in <span id="timer-text">05:00</span>
                                </div>
                            </div>

                            <p class="text-muted small mb-3">
                                Scan the dynamic QR code with any UPI app on your mobile phone to complete payment.
                            </p>

                            <!-- Dynamic QR Code Container -->
                            <div class="qr-wrapper mb-4">
                                <div id="qrcode-display" style="width: 210px; height: 210px; margin: 0 auto; display: flex; align-items: center; justify-content: center;">
                                    <!-- QR Code canvas/image will be generated here -->
                                </div>
                                <div class="qr-amount-tag">
                                    <i class="fa-solid fa-indian-rupee-sign me-1"></i><?php echo $upi_amount_formatted; ?>
                                </div>
                            </div>

                            <!-- UPI Payee VPA Box with 1-Click Copy -->
                            <div class="input-group input-group-sm mb-3 shadow-sm">
                                <span class="input-group-text bg-light fw-semibold text-muted">
                                    <i class="fa-solid fa-at text-success me-1"></i> UPI ID
                                </span>
                                <input type="text" class="form-control text-center fw-bold fw-mono text-dark bg-white" id="vpa-field" value="<?php echo htmlspecialchars($upi_vpa); ?>" readonly>
                                <button type="button" class="btn btn-outline-success fw-semibold" id="btn-copy-vpa" onclick="copyVpa()">
                                    <i class="fa-regular fa-copy me-1" id="copy-vpa-icon"></i> <span id="copy-vpa-text">Copy</span>
                                </button>
                            </div>

                            <!-- Quick UPI App Shortcuts -->
                            <div class="mb-3">
                                <small class="text-muted d-block mb-2 fw-semibold">Supported UPI Payment Apps:</small>
                                <div class="row g-2">
                                    <div class="col-3">
                                        <a href="<?php echo htmlspecialchars($upi_uri); ?>" class="upi-app-badge" title="Pay with Google Pay">
                                            <i class="fa-brands fa-google text-primary"></i> GPay
                                        </a>
                                    </div>
                                    <div class="col-3">
                                        <a href="<?php echo htmlspecialchars($upi_uri); ?>" class="upi-app-badge" title="Pay with PhonePe">
                                            <i class="fa-solid fa-mobile-screen text-indigo" style="color: #5f259f;"></i> PhonePe
                                        </a>
                                    </div>
                                    <div class="col-3">
                                        <a href="<?php echo htmlspecialchars($upi_uri); ?>" class="upi-app-badge" title="Pay with Paytm">
                                            <i class="fa-solid fa-wallet text-info"></i> Paytm
                                        </a>
                                    </div>
                                    <div class="col-3">
                                        <a href="<?php echo htmlspecialchars($upi_uri); ?>" class="upi-app-badge" title="Pay with BHIM">
                                            <i class="fa-solid fa-shield-halved text-success"></i> BHIM
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Farmer UPI ID Input / Verification -->
                        <div class="mb-3">
                            <label for="upi_id" class="form-label fw-semibold small text-muted">Your Farmer UPI ID (For payment confirmation)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-user-check text-muted"></i></span>
                                <input type="text" class="form-control" id="upi_id" name="upi_id" value="farmer@upi" placeholder="example@okhdfcbank" required>
                                <div class="invalid-feedback">UPI ID is required for verification.</div>
                            </div>
                        </div>

                    <?php elseif ($method === 'Card'): ?>
                        <!-- Credit / Debit Card Simulation Form -->
                        <div class="mb-3">
                            <label for="card_name" class="form-label fw-semibold small text-muted">Cardholder Name</label>
                            <input type="text" class="form-control" id="card_name" value="<?php echo htmlspecialchars($_SESSION['farmer_name'] ?? 'Mani Maran'); ?>" placeholder="Name on card" required>
                            <div class="invalid-feedback">Cardholder name is required.</div>
                        </div>
                        <div class="mb-3">
                            <label for="card_number" class="form-label fw-semibold small text-muted">Card Number</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-credit-card"></i></span>
                                <input type="text" class="form-control" id="card_number" placeholder="4111 2222 3333 4444" value="4111 2222 3333 4444" pattern="\d{4}\s?\d{4}\s?\d{4}\s?\d{4}" maxlength="19" required>
                            </div>
                            <div class="invalid-feedback">Enter a valid 16-digit card number.</div>
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-6">
                                <label for="card_exp" class="form-label fw-semibold small text-muted">Expiry Date</label>
                                <input type="text" class="form-control" id="card_exp" placeholder="MM/YY" value="12/28" pattern="(0[1-9]|1[0-2])\/?([0-9]{2})" required>
                                <div class="invalid-feedback">Format: MM/YY</div>
                            </div>
                            <div class="col-6">
                                <label for="card_cvv" class="form-label fw-semibold small text-muted">CVV</label>
                                <input type="password" class="form-control" id="card_cvv" placeholder="123" value="789" pattern="\d{3}" maxlength="3" required>
                                <div class="invalid-feedback">3-digit CVV</div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="alert alert-light border small text-muted mb-4 p-2 d-flex align-items-center">
                        <i class="fa-solid fa-shield-halved text-success fs-5 me-2"></i>
                        <div>
                            <strong>256-bit Secure Gateway:</strong> All payments are processed through simulated certified agricultural banking servers.
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="d-grid gap-2">
                        <button type="button" id="btnPayTrigger" class="btn btn-primary-custom py-3 fs-5 fw-bold shadow-sm" onclick="triggerSimulatedPayment()">
                            <i class="fa-solid fa-shield-halved me-2"></i>Verify & Pay <?php echo format_price($amount); ?>
                        </button>
                        <button type="submit" class="btn btn-link text-decoration-none text-muted small py-1">
                            <i class="fa-solid fa-forward me-1"></i> Quick Pay (Skip Animation)
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="card-footer bg-light text-center py-3 border-top-0">
                <a href="cart.php" class="text-muted small text-decoration-none">
                    <i class="fa-solid fa-arrow-left me-1"></i> Cancel & Return to Cart
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Simulated Payment Verification Processing -->
<div class="modal fade" id="paymentProcessModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg text-center p-4" style="border-radius: 16px;">
            <div class="modal-body py-4">
                <!-- Step 1: Processing spinner -->
                <div id="modal-spinner-section">
                    <div class="processing-spinner"></div>
                    <h5 class="fw-bold mb-2" id="modal-status-heading">Connecting to UPI Payment Gateway...</h5>
                    <p class="text-muted small mb-0" id="modal-status-subtext">Verifying transaction of <strong><?php echo format_price($amount); ?></strong> with bank server.</p>
                </div>

                <!-- Step 2: Animated Success Checkmark -->
                <div id="modal-success-section" style="display: none;">
                    <div class="success-animated-tick">
                        <i class="fa-solid fa-check"></i>
                    </div>
                    <h4 class="fw-bold text-success mb-2">Payment Received Successfully!</h4>
                    <p class="text-muted small mb-0">Order confirmed. Generating your digital payment receipt...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Load local qrcode.min.js with automatic remote fallback -->
<script src="../js/qrcode.min.js"></script>
<script>
// UPI Details & Dynamic QR Code Generation
const upiUri = <?php echo json_encode($upi_uri); ?>;
const upiAmount = "<?php echo $upi_amount_formatted; ?>";

document.addEventListener("DOMContentLoaded", function() {
    const qrContainer = document.getElementById("qrcode-display");
    if (qrContainer) {
        try {
            if (typeof QRCode !== 'undefined') {
                // Generate QR Code dynamically using local qrcode.min.js
                new QRCode(qrContainer, {
                    text: upiUri,
                    width: 210,
                    height: 210,
                    colorDark: "#1e4620",
                    colorLight: "#ffffff",
                    correctLevel: QRCode.CorrectLevel.M
                });
            } else {
                renderFallbackQR(qrContainer);
            }
        } catch (e) {
            console.error("QRCode library error, falling back to API:", e);
            renderFallbackQR(qrContainer);
        }
    }

    // Initialize 5-minute countdown timer
    startCountdown(300);
});

// Fallback to QR Server API if local library isn't loaded
function renderFallbackQR(container) {
    const encoded = encodeURIComponent(upiUri);
    container.innerHTML = `<img src="https://api.qrserver.com/v1/create-qr-code/?size=210x210&data=${encoded}" alt="UPI QR Code" style="width:210px;height:210px;display:block;border-radius:8px;">`;
}

// Copy UPI VPA to clipboard
function copyVpa() {
    const vpa = document.getElementById("vpa-field").value;
    navigator.clipboard.writeText(vpa).then(function() {
        const text = document.getElementById("copy-vpa-text");
        const icon = document.getElementById("copy-vpa-icon");
        text.innerText = "Copied!";
        icon.className = "fa-solid fa-check text-success me-1";
        setTimeout(function() {
            text.innerText = "Copy";
            icon.className = "fa-regular fa-copy me-1";
        }, 2000);
    });
}

// 5-Minute Expiry Countdown Timer
function startCountdown(durationSeconds) {
    let timer = durationSeconds;
    const timerText = document.getElementById("timer-text");
    const badge = document.getElementById("countdown-badge");
    if (!timerText) return;

    const interval = setInterval(function() {
        let minutes = parseInt(timer / 60, 10);
        let seconds = parseInt(timer % 60, 10);

        minutes = minutes < 10 ? "0" + minutes : minutes;
        seconds = seconds < 10 ? "0" + seconds : seconds;

        timerText.textContent = minutes + ":" + seconds;

        if (--timer < 0) {
            clearInterval(interval);
            timerText.textContent = "Expired";
            badge.className = "timer-badge bg-danger text-white border-danger";
            badge.innerHTML = '<i class="fa-solid fa-triangle-exclamation"></i> QR Expired - <a href="payment.php" class="text-white text-decoration-underline ms-1">Refresh</a>';
        }
    }, 1000);
}

// Interactive Simulated Payment Trigger
function triggerSimulatedPayment() {
    const form = document.getElementById("paymentForm");
    if (!form.checkValidity()) {
        form.classList.add("was-validated");
        return;
    }

    const modalElement = document.getElementById("paymentProcessModal");
    const modal = new bootstrap.Modal(modalElement);
    modal.show();

    const heading = document.getElementById("modal-status-heading");
    const subtext = document.getElementById("modal-status-subtext");
    const spinnerSection = document.getElementById("modal-spinner-section");
    const successSection = document.getElementById("modal-success-section");

    // Sequence realistic transaction feedback
    setTimeout(function() {
        heading.innerText = "Authorizing UPI Transaction...";
        subtext.innerHTML = "Authenticating with <strong><?php echo htmlspecialchars($upi_vpa); ?></strong>";
    }, 900);

    setTimeout(function() {
        spinnerSection.style.display = "none";
        successSection.style.display = "block";
    }, 1800);

    // Form submit after showing success
    setTimeout(function() {
        form.submit();
    }, 2800);
}
</script>

<?php include_once __DIR__ . '/../includes/footer.php'; ?>
