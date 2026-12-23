<?php
// Sanitize Input Data
function sanitize($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

// Redirect Helper
function redirect($url) {
    header("Location: " . $url);
    exit;
}

// Set or Get Flash Message
function flash($name = '', $message = '', $class = 'alert-success') {
    if (!empty($name)) {
        if (!empty($message)) {
            $_SESSION['flash'][$name] = [
                'message' => $message,
                'class' => $class
            ];
        } else {
            if (isset($_SESSION['flash'][$name])) {
                $flash = $_SESSION['flash'][$name];
                unset($_SESSION['flash'][$name]);
                return '<div class="alert ' . $flash['class'] . ' alert-dismissible fade show" role="alert">'
                    . $flash['message'] .
                    '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>';
            }
        }
    }
    return '';
}

// Check if Flash Message exists
function has_flash($name) {
    return isset($_SESSION['flash'][$name]);
}

// Check Admin Authentication
function check_admin() {
    if (!isset($_SESSION['admin_id'])) {
        flash('error', 'Please login to access the admin panel.', 'alert-danger');
        redirect('../admin/login.php');
    }
}

// Check Farmer Authentication
function check_farmer() {
    if (!isset($_SESSION['farmer_id'])) {
        flash('error', 'Please login to access your dashboard.', 'alert-danger');
        redirect('../farmer/login.php');
    }
}

// Format currency
function format_price($amount) {
    return '₹' . number_like_currency(floatval($amount));
}

function number_like_currency($number) {
    return number_format($number, 2, '.', ',');
}

// Get Stock Alert Status for a Seed
function get_stock_status($current_stock, $threshold = 10) {
    if ($current_stock <= 0) {
        return '<span class="badge bg-danger">Out of Stock</span>';
    } elseif ($current_stock <= $threshold) {
        return '<span class="badge bg-warning text-dark">Low Stock</span>';
    } else {
        return '<span class="badge bg-success">In Stock</span>';
    }
}

// Log actions / activities (e.g. for reports)
function log_report($pdo, $report_name, $report_type, $generated_by) {
    $stmt = $pdo->prepare("INSERT INTO reports (report_name, report_type, generated_by) VALUES (?, ?, ?)");
    $stmt->execute([$report_name, $report_type, $generated_by]);
}

// ----------------------------------------------------
// Shopping Cart Helper Functions
// ----------------------------------------------------

// Get cart array from session
function get_cart() {
    if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    return $_SESSION['cart'];
}

// Get total count of items or units in cart
function get_cart_count() {
    $cart = get_cart();
    $count = 0;
    foreach ($cart as $qty) {
        $count += intval($qty);
    }
    return $count;
}

// Get distinct number of products in cart
function get_cart_distinct_count() {
    return count(get_cart());
}

// Add item to cart with stock validation
function add_to_cart($seed_id, $quantity, $pdo) {
    $seed_id = intval($seed_id);
    $quantity = max(1, intval($quantity));
    
    // Check available stock
    $stmt = $pdo->prepare("SELECT s.*, st.current_stock FROM seeds s LEFT JOIN stock st ON s.id = st.seed_id WHERE s.id = ?");
    $stmt->execute([$seed_id]);
    $seed = $stmt->fetch();

    if (!$seed) {
        return ['success' => false, 'message' => 'Seed not found.'];
    }

    $available_stock = intval($seed['current_stock'] ?? $seed['quantity']);
    if ($available_stock <= 0) {
        return ['success' => false, 'message' => 'Sorry, this seed is currently out of stock.'];
    }

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    $current_in_cart = isset($_SESSION['cart'][$seed_id]) ? intval($_SESSION['cart'][$seed_id]) : 0;
    $new_qty = $current_in_cart + $quantity;

    if ($new_qty > $available_stock) {
        $_SESSION['cart'][$seed_id] = $available_stock;
        return [
            'success' => true,
            'message' => "Added maximum available stock ({$available_stock} units) of {$seed['name']} to cart.",
            'cart_count' => get_cart_count(),
            'capped' => true
        ];
    }

    $_SESSION['cart'][$seed_id] = $new_qty;
    return [
        'success' => true,
        'message' => "Added {$quantity} unit(s) of {$seed['name']} to your cart.",
        'cart_count' => get_cart_count(),
        'capped' => false
    ];
}

// Update quantity for a specific item in cart
function update_cart_qty($seed_id, $quantity, $pdo) {
    $seed_id = intval($seed_id);
    $quantity = intval($quantity);

    if ($quantity <= 0) {
        remove_from_cart($seed_id);
        return ['success' => true, 'message' => 'Item removed from cart.', 'cart_count' => get_cart_count()];
    }

    // Check stock
    $stmt = $pdo->prepare("SELECT s.*, st.current_stock FROM seeds s LEFT JOIN stock st ON s.id = st.seed_id WHERE s.id = ?");
    $stmt->execute([$seed_id]);
    $seed = $stmt->fetch();

    if (!$seed) {
        remove_from_cart($seed_id);
        return ['success' => false, 'message' => 'Seed not found.'];
    }

    $available_stock = intval($seed['current_stock'] ?? $seed['quantity']);
    if ($quantity > $available_stock) {
        $_SESSION['cart'][$seed_id] = $available_stock;
        return [
            'success' => true,
            'message' => "Stock limited to {$available_stock} units for {$seed['name']}.",
            'cart_count' => get_cart_count(),
            'adjusted_qty' => $available_stock
        ];
    }

    $_SESSION['cart'][$seed_id] = $quantity;
    return ['success' => true, 'message' => 'Cart updated.', 'cart_count' => get_cart_count()];
}

// Remove single item from cart
function remove_from_cart($seed_id) {
    $seed_id = intval($seed_id);
    if (isset($_SESSION['cart'][$seed_id])) {
        unset($_SESSION['cart'][$seed_id]);
    }
}

// Clear all items in cart
function clear_cart() {
    $_SESSION['cart'] = [];
}

// Retrieve detailed cart items list with current pricing and stock
function get_cart_details($pdo) {
    $cart = get_cart();
    if (empty($cart)) {
        return [
            'items' => [],
            'subtotal' => 0,
            'total_items' => 0,
            'has_stock_issues' => false
        ];
    }

    $seed_ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($seed_ids), '?'));

    $stmt = $pdo->prepare("SELECT s.*, st.current_stock, st.low_stock_threshold 
                           FROM seeds s 
                           LEFT JOIN stock st ON s.id = st.seed_id 
                           WHERE s.id IN ($placeholders)");
    $stmt->execute($seed_ids);
    $seeds = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $items = [];
    $subtotal = 0;
    $total_items = 0;
    $has_stock_issues = false;

    foreach ($seeds as $seed) {
        $id = $seed['id'];
        $qty = isset($cart[$id]) ? intval($cart[$id]) : 1;
        $stock = intval($seed['current_stock'] ?? $seed['quantity']);
        $is_out_of_stock = ($stock <= 0);
        $exceeds_stock = ($qty > $stock);

        if ($is_out_of_stock || $exceeds_stock) {
            $has_stock_issues = true;
        }

        $item_subtotal = $seed['unit_price'] * $qty;
        $subtotal += $item_subtotal;
        $total_items += $qty;

        $items[] = [
            'seed_id' => $id,
            'name' => $seed['name'],
            'variety' => $seed['variety'],
            'category' => $seed['category'],
            'type' => $seed['type'],
            'image' => $seed['image'],
            'unit_price' => floatval($seed['unit_price']),
            'quantity' => $qty,
            'current_stock' => $stock,
            'subtotal' => $item_subtotal,
            'is_out_of_stock' => $is_out_of_stock,
            'exceeds_stock' => $exceeds_stock
        ];
    }

    return [
        'items' => $items,
        'subtotal' => $subtotal,
        'total_items' => $total_items,
        'has_stock_issues' => $has_stock_issues
    ];
}
?>
