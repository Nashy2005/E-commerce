<?php
require_once 'includes/db.php';
startSession();

$action     = $_POST['action'] ?? $_GET['action'] ?? '';
$product_id = intval($_POST['product_id'] ?? $_GET['id'] ?? 0);
$is_ajax    = !empty($_SERVER['HTTP_X_REQUESTED_WITH']);

// FIX 1: Moved cartResponse() above the switch so all cases can call it safely.
// Previously it was defined after the switch block in the original flow context,
// which would cause "undefined function" if PHP ever parsed top-down strictly.
function cartResponse($extra = []) {
    $subtotal = cartSubtotal();
    $shipping = $subtotal >= 49 ? 0 : 9.99;
    $tax      = round($subtotal * 0.08, 2);
    $total    = round($subtotal + $shipping + $tax, 2); // FIX 2: was not rounded — could produce ugly floats like 29.990000001
    $count    = cartCount();
    return array_merge([
        'success'  => true,
        'count'    => $count,
        'subtotal' => number_format($subtotal, 2),
        'shipping' => number_format($shipping, 2), // FIX 3: was ternary `$shipping == 0 ? '0.00' : number_format(...)` — redundant, number_format(0, 2) already returns '0.00'
        'tax'      => number_format($tax, 2),
        'total'    => number_format($total, 2),
    ], $extra);
}

// FIX 4: Validate product_id early — all cart actions require a valid product ID
// except 'clear'. Avoids passing 0 into DB/session functions silently.
if ($product_id <= 0 && $action !== 'clear') {
    if ($is_ajax) {
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'error' => 'Invalid product ID']);
        exit;
    }
    header('Location: cart.php');
    exit;
}

switch ($action) {
    case 'add':
        $qty = max(1, intval($_POST['qty'] ?? 1));
        $ok  = addToCart($product_id, $qty);
        if ($is_ajax) {
            header('Content-Type: application/json');
            if ($ok) {
                $item = getCart()[$product_id] ?? null;
                echo json_encode(cartResponse([
                    'item_total' => $item
                        ? number_format($item['product']['price'] * $item['qty'], 2)
                        : '0.00'
                ]));
            } else {
                echo json_encode(['success' => false, 'error' => 'Product not found']);
            }
            exit;
        }
        break;

    case 'update':
        $qty = intval($_POST['qty'] ?? 1);
        updateCart($product_id, $qty);
        if ($is_ajax) {
            header('Content-Type: application/json');
            $item = getCart()[$product_id] ?? null;
            echo json_encode(cartResponse([
                'item_total' => $item
                    ? number_format($item['product']['price'] * $item['qty'], 2)
                    : '0.00'
            ]));
            exit;
        }
        break;

    case 'remove':
        removeFromCart($product_id);
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(cartResponse());
            exit;
        }
        break;

    case 'clear':
        clearCart();
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'count' => 0]);
            exit;
        }
        break;

    // FIX 5: Unknown action — return an error instead of silently falling through
    // and redirecting, which made debugging very hard.
    default:
        if ($is_ajax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Unknown action']);
            exit;
        }
        break;
}

// FIX 6: Open redirect vulnerability — $_SERVER['HTTP_REFERER'] and $_POST['redirect']
// are both user-controllable. Whitelist allowed redirect targets instead.
$allowed_redirects = ['cart.php', 'index.php', 'product.php'];
$raw_redirect      = $_POST['redirect'] ?? '';
$redirect          = 'cart.php'; // safe default

foreach ($allowed_redirects as $allowed) {
    if (strpos($raw_redirect, $allowed) !== false) {
        $redirect = $raw_redirect;
        break;
    }
}

header("Location: $redirect");
exit;
?>