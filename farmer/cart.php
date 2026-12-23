<?php
$page_title = "Shopping Cart";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login check
check_farmer();

// Get detailed cart data
$cart_data = get_cart_details($pdo);
$items = $cart_data['items'];
$subtotal = $cart_data['subtotal'];
$total_items = $cart_data['total_items'];
$has_stock_issues = $cart_data['has_stock_issues'];

include_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-cart-shopping me-2"></i>My Seed Cart</h2>
        <p class="text-muted mb-0">Review your selected seed varieties before placing booking</p>
    </div>
    <div class="col-md-6 text-md-end mt-3 mt-md-0">
        <a href="seeds.php" class="btn btn-outline-success">
            <i class="fa-solid fa-arrow-left me-1"></i> Continue Shopping
        </a>
    </div>
</div>

<?php if (empty($items)): ?>
    <!-- Empty Cart State -->
    <div class="card card-custom border-0 py-5 text-center my-4">
        <div class="card-body">
            <div class="mb-4">
                <div class="d-inline-flex align-items-center justify-content-center bg-light rounded-circle" style="width: 120px; height: 120px;">
                    <i class="fa-solid fa-basket-shopping text-muted" style="font-size: 3.5rem;"></i>
                </div>
            </div>
            <h3 class="fw-bold mb-2">Your Cart is Empty</h3>
            <p class="text-muted mb-4 max-w-md mx-auto" style="max-width: 450px;">
                You haven't added any seed varieties to your cart yet. Explore our catalog of certified high-yield hybrid and organic seeds.
            </p>
            <a href="seeds.php" class="btn btn-primary-custom px-4 py-2 fs-6">
                <i class="fa-solid fa-leaf me-2"></i> Browse Seed Catalog
            </a>
        </div>
    </div>
<?php else: ?>

    <?php if ($has_stock_issues): ?>
        <div class="alert alert-warning d-flex align-items-center mb-4" role="alert">
            <i class="fa-solid fa-triangle-exclamation fs-4 me-3"></i>
            <div>
                <strong>Stock Notice:</strong> Some items in your cart exceed currently available inventory or are out of stock. Please adjust quantities before checking out.
            </div>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Cart Items List -->
        <div class="col-lg-8">
            <div class="card card-custom mb-4">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-list-check text-warning me-2"></i>Selected Seeds (<?php echo count($items); ?> Varieties, <?php echo $total_items; ?> Units)</h5>
                    <a href="cart_action.php?action=clear" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to empty your entire cart?')">
                        <i class="fa-solid fa-trash-can me-1"></i> Clear Cart
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4">Seed Variety</th>
                                    <th>Price / Unit</th>
                                    <th class="text-center" style="width: 180px;">Quantity</th>
                                    <th class="text-end">Subtotal</th>
                                    <th class="text-center pe-4" style="width: 80px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr class="<?php echo ($item['is_out_of_stock'] || $item['exceeds_stock']) ? 'table-warning' : ''; ?>">
                                        <td class="ps-4 py-3">
                                            <div class="d-flex align-items-center">
                                                <div class="me-3 rounded bg-light d-flex align-items-center justify-content-center overflow-hidden border" style="width: 65px; height: 65px; min-width: 65px;">
                                                    <?php if ($item['image'] && file_exists('../' . $item['image'])): ?>
                                                        <img src="../<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="img-fluid w-100 h-100" style="object-fit: cover;">
                                                    <?php else: ?>
                                                        <i class="fa-solid fa-leaf text-success fs-3"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1 fw-bold"><?php echo htmlspecialchars($item['name']); ?></h6>
                                                    <div class="d-flex flex-wrap gap-1 align-items-center">
                                                        <span class="badge bg-secondary small"><?php echo htmlspecialchars($item['category']); ?></span>
                                                        <span class="badge bg-light text-dark border small"><?php echo htmlspecialchars($item['type']); ?></span>
                                                        <span class="text-muted small ms-1">Variety: <strong><?php echo htmlspecialchars($item['variety']); ?></strong></span>
                                                    </div>
                                                    <?php if ($item['is_out_of_stock']): ?>
                                                        <span class="text-danger small fw-bold d-block mt-1"><i class="fa-solid fa-circle-xmark me-1"></i>Out of Stock</span>
                                                    <?php elseif ($item['exceeds_stock']): ?>
                                                        <span class="text-danger small fw-bold d-block mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Only <?php echo $item['current_stock']; ?> units available!</span>
                                                    <?php else: ?>
                                                        <span class="text-muted small d-block mt-1">Available in stock: <?php echo $item['current_stock']; ?> units</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="fw-semibold">
                                            <?php echo format_price($item['unit_price']); ?>
                                        </td>
                                        <td class="text-center">
                                            <form action="cart_action.php" method="POST" class="d-inline-flex align-items-center justify-content-center">
                                                <input type="hidden" name="action" value="update">
                                                <input type="hidden" name="seed_id" value="<?php echo $item['seed_id']; ?>">
                                                
                                                <div class="input-group input-group-sm" style="max-width: 140px;">
                                                    <button class="btn btn-outline-secondary px-2" type="button" onclick="adjustCartQty(this, -1, <?php echo $item['seed_id']; ?>)">
                                                        <i class="fa-solid fa-minus"></i>
                                                    </button>
                                                    <input type="number" name="quantity" class="form-control text-center cart-qty-input fw-bold" 
                                                           value="<?php echo $item['quantity']; ?>" min="1" max="<?php echo $item['current_stock']; ?>"
                                                           onchange="this.form.submit()">
                                                    <button class="btn btn-outline-secondary px-2" type="button" onclick="adjustCartQty(this, 1, <?php echo $item['seed_id']; ?>, <?php echo $item['current_stock']; ?>)">
                                                        <i class="fa-solid fa-plus"></i>
                                                    </button>
                                                </div>
                                            </form>
                                        </td>
                                        <td class="text-end fw-bold text-primary fs-6">
                                            <?php echo format_price($item['subtotal']); ?>
                                        </td>
                                        <td class="text-center pe-4">
                                            <a href="cart_action.php?action=remove&seed_id=<?php echo $item['seed_id']; ?>" class="btn btn-outline-danger btn-sm rounded-circle p-2" title="Remove Item" style="width: 34px; height: 34px; line-height: 1;">
                                                <i class="fa-solid fa-trash"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Value Benefits Info Bar -->
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="card bg-white border-0 p-3 h-100 text-center shadow-sm">
                        <i class="fa-solid fa-certificate text-success fs-3 mb-2"></i>
                        <h6 class="fw-bold mb-1">100% Certified</h6>
                        <small class="text-muted">High germination rate tested seeds</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-white border-0 p-3 h-100 text-center shadow-sm">
                        <i class="fa-solid fa-truck-fast text-warning fs-3 mb-2"></i>
                        <h6 class="fw-bold mb-1">Direct Hub Delivery</h6>
                        <small class="text-muted">Safe packaging & express dispatch</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card bg-white border-0 p-3 h-100 text-center shadow-sm">
                        <i class="fa-solid fa-shield-halved text-info fs-3 mb-2"></i>
                        <h6 class="fw-bold mb-1">Govt Backed</h6>
                        <small class="text-muted">Fair price and transparent subsidies</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order Summary Card -->
        <div class="col-lg-4">
            <div class="card card-custom sticky-top" style="top: 90px;">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="fa-solid fa-receipt text-warning me-2"></i>Price Summary</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Total Seed Units:</span>
                        <span class="fw-bold"><?php echo $total_items; ?> Units</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal:</span>
                        <span class="fw-semibold"><?php echo format_price($subtotal); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Govt Subsidy / Handling:</span>
                        <span class="text-success fw-semibold">FREE</span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="text-muted">Packaging & Logistics:</span>
                        <span class="text-success fw-semibold">FREE</span>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="fs-5 fw-bold text-dark">Estimated Total:</span>
                        <span class="fs-4 fw-bold text-primary"><?php echo format_price($subtotal); ?></span>
                    </div>

                    <?php if ($has_stock_issues): ?>
                        <button class="btn btn-secondary w-100 py-3 fw-bold disabled" disabled>
                            <i class="fa-solid fa-ban me-2"></i>Resolve Stock Issues
                        </button>
                    <?php else: ?>
                        <a href="order.php" class="btn btn-primary-custom w-100 py-3 fs-5 fw-bold text-center d-block">
                            <i class="fa-solid fa-credit-card me-2"></i>Proceed to Checkout
                        </a>
                    <?php endif; ?>

                    <div class="mt-3 text-center">
                        <small class="text-muted">
                            <i class="fa-solid fa-lock me-1"></i>Safe & Secure Multi-Item Checkout
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

<?php endif; ?>

<script>
function adjustCartQty(btn, change, seedId, maxStock = 9999) {
    const input = btn.closest('.input-group').querySelector('.cart-qty-input');
    let currentVal = parseInt(input.value) || 1;
    let newVal = currentVal + change;
    
    if (newVal < 1) newVal = 1;
    if (newVal > maxStock) newVal = maxStock;
    
    if (newVal !== currentVal) {
        input.value = newVal;
        input.form.submit();
    }
}
</script>

<?php include_once '../includes/footer.php'; ?>
