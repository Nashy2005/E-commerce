<?php
require_once 'includes/db.php';
startSession();

header('Content-Type: application/json');

$user       = getCurrentUser();
$product_id = intval($_POST['product_id'] ?? $_GET['product_id'] ?? 0);

// Not logged in → tell JS to redirect
if (!$user) {
    echo json_encode(['redirect' => 'login.php']);
    exit;
}

if (!$product_id) {
    echo json_encode(['success' => false, 'error' => 'Invalid product']);
    exit;
}

// Use the existing toggleWishlist() from db.php
$status = toggleWishlist($user['id'], $product_id);

echo json_encode(['success' => true, 'status' => $status]);
exit;