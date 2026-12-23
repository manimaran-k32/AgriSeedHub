<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Force farmer login check
check_farmer();

$action = isset($_REQUEST['action']) ? sanitize($_REQUEST['action']) : '';
$is_ajax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

// Response array for AJAX
$response = ['success' => false, 'message' => 'Invalid action.', 'cart_count' => get_cart_count()];

switch ($action) {
    case 'add':
        $seed_id = isset($_POST['seed_id']) ? intval($_POST['seed_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        $redirect_to = isset($_POST['redirect']) ? sanitize($_POST['redirect']) : 'seeds.php';

        if ($seed_id > 0 && $quantity > 0) {
            $result = add_to_cart($seed_id, $quantity, $pdo);
            $response = $result;
            if (!$is_ajax) {
                if ($result['success']) {
                    flash('success', $result['message'], 'alert-success');
                } else {
                    flash('error', $result['message'], 'alert-danger');
                }
                redirect($redirect_to);
            }
        } else {
            $response = ['success' => false, 'message' => 'Invalid seed or quantity.', 'cart_count' => get_cart_count()];
            if (!$is_ajax) {
                flash('error', 'Invalid seed or quantity.', 'alert-danger');
                redirect('seeds.php');
            }
        }
        break;

    case 'buy_now':
        $seed_id = isset($_POST['seed_id']) ? intval($_POST['seed_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

        if ($seed_id > 0 && $quantity > 0) {
            // Set or add seed to cart
            update_cart_qty($seed_id, $quantity, $pdo);
            redirect('order.php');
        } else {
            flash('error', 'Invalid seed selection.', 'alert-danger');
            redirect('seeds.php');
        }
        break;

    case 'update':
        $seed_id = isset($_POST['seed_id']) ? intval($_POST['seed_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 0;

        if ($seed_id > 0) {
            $result = update_cart_qty($seed_id, $quantity, $pdo);
            $response = $result;
            if (!$is_ajax) {
                if ($result['success']) {
                    flash('success', $result['message'], 'alert-success');
                } else {
                    flash('error', $result['message'], 'alert-danger');
                }
                redirect('cart.php');
            }
        }
        break;

    case 'remove':
        $seed_id = isset($_REQUEST['seed_id']) ? intval($_REQUEST['seed_id']) : 0;
        if ($seed_id > 0) {
            remove_from_cart($seed_id);
            $response = ['success' => true, 'message' => 'Item removed from cart.', 'cart_count' => get_cart_count()];
            if (!$is_ajax) {
                flash('success', 'Seed item removed from cart.', 'alert-info');
                redirect('cart.php');
            }
        }
        break;

    case 'clear':
        clear_cart();
        $response = ['success' => true, 'message' => 'Cart cleared.', 'cart_count' => 0];
        if (!$is_ajax) {
            flash('success', 'Your shopping cart has been cleared.', 'alert-info');
            redirect('cart.php');
        }
        break;

    default:
        if (!$is_ajax) {
            redirect('cart.php');
        }
        break;
}

// Output JSON for AJAX requests
if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($response);
    exit;
}
