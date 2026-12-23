<?php
$page_title = "Seed Catalog";
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login check
check_farmer();

// Filters and Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$type = isset($_GET['type']) ? sanitize($_GET['type']) : '';

// Build Query
$query = "SELECT s.*, st.current_stock, st.low_stock_threshold 
          FROM seeds s 
          LEFT JOIN stock st ON s.id = st.seed_id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (s.name LIKE ? OR s.variety LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($category)) {
    $query .= " AND s.category = ?";
    $params[] = $category;
}

if (!empty($type)) {
    $query .= " AND s.type = ?";
    $params[] = $type;
}

$query .= " ORDER BY s.name ASC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $seeds = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

include_once '../includes/header.php';
?>

<div class="row mb-4 align-items-center">
    <div class="col-md-6">
        <h2 class="mb-1 text-primary"><i class="fa-solid fa-leaf me-2"></i>Seed Catalog</h2>
        <p class="text-muted">Browse and book high-quality certified seeds</p>
    </div>
    <div class="col-md-6">
        <form action="seeds.php" method="GET" class="row g-2">
            <div class="col-sm-8 col-9">
                <div class="input-group">
                    <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                    <input type="text" class="form-control" name="search" placeholder="Search seed or variety..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
            </div>
            <div class="col-sm-4 col-3">
                <button type="submit" class="btn btn-primary-custom w-100">Search</button>
            </div>
        </form>
    </div>
</div>

<!-- Filters Bar -->
<div class="card card-custom mb-5 bg-white border-0">
    <div class="card-body py-3">
        <div class="d-flex flex-wrap gap-3 align-items-center">
            <span class="fw-bold text-muted small"><i class="fa-solid fa-filter me-1"></i>Filters:</span>
            
            <!-- Category Filter -->
            <div>
                <a href="seeds.php?category=&type=<?php echo urlencode($type); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo empty($category) ? 'btn-success' : 'btn-outline-success'; ?> px-3">All Categories</a>
                <a href="seeds.php?category=Hybrid&type=<?php echo urlencode($type); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $category === 'Hybrid' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Hybrid</a>
                <a href="seeds.php?category=Organic&type=<?php echo urlencode($type); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $category === 'Organic' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Organic</a>
                <a href="seeds.php?category=Open-pollinated&type=<?php echo urlencode($type); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $category === 'Open-pollinated' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Open Pollinated</a>
            </div>

            <div class="vr d-none d-md-block h-25"></div>

            <!-- Type Filter -->
            <div>
                <a href="seeds.php?type=&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo empty($type) ? 'btn-success' : 'btn-outline-success'; ?> px-3">All Types</a>
                <a href="seeds.php?type=Cereal&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $type === 'Cereal' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Cereals</a>
                <a href="seeds.php?type=Vegetable&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $type === 'Vegetable' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Vegetables</a>
                <a href="seeds.php?type=Fruit&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $type === 'Fruit' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Fruits</a>
                <a href="seeds.php?type=Oil+Seeds&category=<?php echo urlencode($category); ?>&search=<?php echo urlencode($search); ?>" class="btn btn-sm <?php echo $type === 'Oil Seeds' ? 'btn-success' : 'btn-outline-success'; ?> px-3">Oil Seeds</a>
            </div>
        </div>
    </div>
</div>

<!-- Seeds Grid -->
<?php if (empty($seeds)): ?>
    <div class="text-center py-5">
        <i class="fa-solid fa-seedling text-muted display-3 mb-3"></i>
        <h4>No seeds found matching your criteria.</h4>
        <p class="text-muted">Try clearing filters or search terms.</p>
        <a href="seeds.php" class="btn btn-secondary-custom">Reset All Filters</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($seeds as $seed): ?>
            <div class="col-lg-4 col-md-6">
                <div class="card card-custom h-100 d-flex flex-column">
                    <!-- Seed Image representation -->
                    <div class="text-center py-0 bg-light border-bottom position-relative d-flex align-items-center justify-content-center" style="height: 220px; overflow: hidden;">
                        <?php if ($seed['image'] && file_exists('../' . $seed['image'])): ?>
                            <img src="../<?php echo htmlspecialchars($seed['image']); ?>" class="img-fluid w-100 h-100" style="object-fit: cover;">
                        <?php else: ?>
                            <div class="py-5 text-center w-100">
                                <i class="fa-solid fa-leaf text-success display-2"></i>
                            </div>
                        <?php endif; ?>
                        <span class="position-absolute top-0 end-0 m-3 badge bg-dark"><?php echo htmlspecialchars($seed['type']); ?></span>
                    </div>
                    <div class="card-body p-4 d-flex flex-column flex-grow-1">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h4 class="card-title mb-0"><?php echo htmlspecialchars($seed['name']); ?></h4>
                            <span class="badge bg-secondary"><?php echo htmlspecialchars($seed['category']); ?></span>
                        </div>
                        <p class="text-muted small mb-3">Variety: <span class="fw-semibold text-dark"><?php echo htmlspecialchars($seed['variety']); ?></span></p>
                        
                        <div class="row g-2 mb-4 bg-light p-3 rounded-3 small">
                            <div class="col-6">
                                <span class="text-muted d-block">MFG Date:</span>
                                <span class="fw-bold"><?php echo date('d M Y', strtotime($seed['mfg_date'])); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block">EXP Date:</span>
                                <span class="fw-bold text-danger"><?php echo date('d M Y', strtotime($seed['exp_date'])); ?></span>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-auto">
                            <div>
                                <span class="text-muted small d-block">Price / unit</span>
                                <span class="fs-4 fw-bold text-primary"><?php echo format_price($seed['unit_price']); ?></span>
                            </div>
                            <div class="text-end">
                                <span class="d-block mb-1"><?php echo get_stock_status($seed['current_stock'], $seed['low_stock_threshold']); ?></span>
                                <span class="small text-muted d-block">Available: <?php echo $seed['current_stock']; ?> units</span>
                            </div>
                        </div>

                        <?php if ($seed['current_stock'] > 0): ?>
                            <div class="row g-2 mt-4">
                                <div class="col-7">
                                    <button type="button" class="btn btn-outline-success w-100 py-2 btn-add-cart" 
                                            data-seed-id="<?php echo $seed['id']; ?>"
                                            data-seed-name="<?php echo htmlspecialchars($seed['name']); ?>">
                                        <i class="fa-solid fa-cart-plus me-1"></i> Add to Cart
                                    </button>
                                </div>
                                <div class="col-5">
                                    <button type="button" class="btn btn-primary-custom w-100 py-2 px-1" data-bs-toggle="modal" data-bs-target="#bookModal<?php echo $seed['id']; ?>">
                                        <i class="fa-solid fa-bolt me-1"></i> Buy Now
                                    </button>
                                </div>
                            </div>
                        <?php else: ?>
                            <button class="btn btn-secondary w-100 mt-4 py-2" disabled>
                                <i class="fa-solid fa-ban me-2"></i>Out of Stock
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Booking & Custom Quantity Modal for each seed -->
            <div class="modal fade" id="bookModal<?php echo $seed['id']; ?>" tabindex="-1" aria-labelledby="bookModalLabel<?php echo $seed['id']; ?>" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content border-0 shadow">
                        <div class="modal-header bg-primary text-white" style="background: var(--primary) !important;">
                            <h5 class="modal-title text-white" id="bookModalLabel<?php echo $seed['id']; ?>">
                                <i class="fa-solid fa-seedling me-2 text-warning"></i>Select Quantity - <?php echo htmlspecialchars($seed['name']); ?>
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <form action="cart_action.php" method="POST" class="needs-validation" novalidate>
                            <input type="hidden" name="seed_id" value="<?php echo $seed['id']; ?>">
                            <div class="modal-body p-4">
                                <div class="mb-3">
                                    <label class="form-label text-muted small d-block">Seed Variety Details</label>
                                    <h5><?php echo htmlspecialchars($seed['name']); ?> (<small class="text-muted"><?php echo htmlspecialchars($seed['variety']); ?></small>)</h5>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label text-muted small d-block">Unit Price</label>
                                    <p class="fs-5 fw-bold text-success mb-0"><?php echo format_price($seed['unit_price']); ?></p>
                                </div>
                                <div class="mb-3">
                                    <label for="quantity<?php echo $seed['id']; ?>" class="form-label fw-bold">Quantity (Units)</label>
                                    <div class="input-group">
                                        <button class="btn btn-outline-secondary" type="button" onclick="const q=document.getElementById('quantity<?php echo $seed['id']; ?>'); if(q.value>1) q.value--;">
                                            <i class="fa-solid fa-minus"></i>
                                        </button>
                                        <input type="number" class="form-control text-center fw-bold" name="quantity" id="quantity<?php echo $seed['id']; ?>" min="1" max="<?php echo $seed['current_stock']; ?>" value="1" required>
                                        <button class="btn btn-outline-secondary" type="button" onclick="const q=document.getElementById('quantity<?php echo $seed['id']; ?>'); if(q.value < <?php echo $seed['current_stock']; ?>) q.value++;">
                                            <i class="fa-solid fa-plus"></i>
                                        </button>
                                    </div>
                                    <div class="form-text">Available Stock: <strong><?php echo $seed['current_stock']; ?> units</strong></div>
                                    <div class="invalid-feedback">Please select quantity between 1 and <?php echo $seed['current_stock']; ?>.</div>
                                </div>
                            </div>
                            <div class="modal-footer bg-light d-flex justify-content-between">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <div class="d-flex gap-2">
                                    <button type="submit" name="action" value="add" class="btn btn-outline-success">
                                        <i class="fa-solid fa-cart-plus me-1"></i> Add to Cart
                                    </button>
                                    <button type="submit" name="action" value="buy_now" class="btn btn-primary-custom">
                                        <i class="fa-solid fa-bolt me-1"></i> Buy & Checkout
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Toast Notification Container for Quick Add to Cart -->
<div class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index: 1090;">
    <div id="cartToast" class="toast align-items-center text-white bg-success border-0 shadow" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body d-flex align-items-center fs-6">
                <i class="fa-solid fa-circle-check me-2 fs-5"></i>
                <span id="cartToastMessage">Item added to cart!</span>
            </div>
            <a href="cart.php" class="btn btn-warning btn-sm my-auto me-2 text-dark fw-bold">View Cart</a>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const toastEl = document.getElementById('cartToast');
    const toast = new bootstrap.Toast(toastEl, { delay: 4000 });
    const toastMessage = document.getElementById('cartToastMessage');
    const navBadge = document.getElementById('nav-cart-badge');

    document.querySelectorAll('.btn-add-cart').forEach(button => {
        button.addEventListener('click', function() {
            const seedId = this.getAttribute('data-seed-id');
            const seedName = this.getAttribute('data-seed-name');
            const originalHtml = this.innerHTML;

            this.disabled = true;
            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Adding...';

            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('seed_id', seedId);
            formData.append('quantity', 1);

            fetch('cart_action.php', {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                this.disabled = false;
                this.innerHTML = '<i class="fa-solid fa-check text-success"></i> Added!';
                setTimeout(() => {
                    this.innerHTML = originalHtml;
                }, 1500);

                if (data.success) {
                    toastMessage.textContent = data.message;
                    toast.show();

                    // Update navbar cart badge
                    if (navBadge) {
                        navBadge.textContent = data.cart_count;
                        navBadge.style.display = data.cart_count > 0 ? 'inline-block' : 'none';
                    }
                } else {
                    alert(data.message || 'Error adding to cart.');
                }
            })
            .catch(err => {
                this.disabled = false;
                this.innerHTML = originalHtml;
                console.error(err);
            });
        });
    });
});
</script>

<?php include_once '../includes/footer.php'; ?>
