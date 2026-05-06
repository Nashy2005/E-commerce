<?php
// =============================================
// DATABASE CONFIGURATION
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'wayfair_db');

function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('<div style="font-family:sans-serif;padding:40px;color:#c00;background:#fee;border:1px solid #fcc;margin:20px;border-radius:8px">
                <h2>⚠ Database Connection Failed</h2>
                <p>' . htmlspecialchars($conn->connect_error) . '</p>
                <p>Please check your MySQL credentials in <code>includes/db.php</code></p>
            </div>');
        }
        $conn->set_charset("utf8mb4");
    }
    return $conn;
}

// =============================================
// SESSION HELPERS
// =============================================
function startSession() {
    if (session_status() === PHP_SESSION_NONE) session_start();
}

// =============================================
// PRODUCT FUNCTIONS
// =============================================
function getProducts($category_id = null, $limit = 12, $offset = 0, $sale_only = false, $search = null) {
    $db     = getDB();
    $where  = ['1=1'];
    $params = [];
    $types  = '';

    if ($category_id) {
        $where[]  = 'p.category_id = ?';
        $params[] = $category_id;
        $types   .= 'i';
    }
    if ($sale_only) {
        $where[] = 'p.original_price > p.price';
    }
    if ($search) {
        $where[]  = '(p.name LIKE ? OR c.name LIKE ? OR p.description LIKE ?)';
        $s        = "%$search%";
        $params[] = $s;
        $params[] = $s;
        $params[] = $s;
        $types   .= 'sss';
    }

    $sql      = "SELECT p.*, c.name AS category_name
                 FROM products p
                 LEFT JOIN categories c ON p.category_id = c.id
                 WHERE " . implode(' AND ', $where) . "
                 ORDER BY p.id DESC
                 LIMIT ? OFFSET ?";
    $params[] = $limit;
    $params[] = $offset;
    $types   .= 'ii';

    $stmt = $db->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getProduct($id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT p.*, c.name AS category_name
                          FROM products p
                          LEFT JOIN categories c ON p.category_id = c.id
                          WHERE p.id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getRelatedProducts($category_id, $exclude_id, $limit = 4) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT p.*, c.name AS category_name
                          FROM products p
                          LEFT JOIN categories c ON p.category_id = c.id
                          WHERE p.category_id = ? AND p.id != ?
                          ORDER BY RAND()
                          LIMIT ?");
    $stmt->bind_param('iii', $category_id, $exclude_id, $limit);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function countProducts($category_id = null, $sale_only = false, $search = null) {
    $db     = getDB();
    $where  = ['1=1'];
    $params = [];
    $types  = '';

    if ($category_id) {
        $where[]  = 'p.category_id = ?';
        $params[] = $category_id;
        $types   .= 'i';
    }
    if ($sale_only) {
        $where[] = 'p.original_price > p.price';
    }
    if ($search) {
        $where[]  = '(p.name LIKE ? OR c.name LIKE ? OR p.description LIKE ?)';
        $s        = "%$search%";
        $params[] = $s;
        $params[] = $s;
        $params[] = $s;
        $types   .= 'sss';
    }

    $sql  = "SELECT COUNT(*) FROM products p
             LEFT JOIN categories c ON p.category_id = c.id
             WHERE " . implode(' AND ', $where);
    $stmt = $db->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return (int) $stmt->get_result()->fetch_row()[0];
}

// =============================================
// CATEGORY FUNCTIONS
// =============================================
function getCategories() {
    $db = getDB();
    return $db->query("SELECT * FROM categories ORDER BY name")->fetch_all(MYSQLI_ASSOC);
}

function getCategoryBySlug($slug) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM categories WHERE slug = ?");
    $stmt->bind_param('s', $slug);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function getCategoryById($id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

// =============================================
// CART (SESSION-BASED)
// =============================================
function getCart() {
    startSession();
    return $_SESSION['cart'] ?? [];
}

function addToCart($product_id, $qty = 1) {
    startSession();
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $product = getProduct($product_id);
    if (!$product) return false;
    if (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['qty'] += $qty;
    } else {
        $_SESSION['cart'][$product_id] = ['product' => $product, 'qty' => $qty];
    }
    return true;
}

function updateCart($product_id, $qty) {
    startSession();
    if ($qty <= 0) {
        unset($_SESSION['cart'][$product_id]);
    } elseif (isset($_SESSION['cart'][$product_id])) {
        $_SESSION['cart'][$product_id]['qty'] = $qty;
    }
}

function removeFromCart($product_id) {
    startSession();
    unset($_SESSION['cart'][$product_id]);
}

function clearCart() {
    startSession();
    $_SESSION['cart'] = [];
}

function cartSubtotal() {
    $total = 0;
    foreach (getCart() as $item) {
        $total += $item['product']['price'] * $item['qty'];
    }
    return $total;
}

function cartCount() {
    $count = 0;
    foreach (getCart() as $item) {
        $count += $item['qty'];
    }
    return $count;
}

// =============================================
// USER AUTH
// =============================================
function getCurrentUser() {
    startSession();
    if (!isset($_SESSION['user_id'])) return null;
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function loginUser($email, $password) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    if ($user && password_verify($password, $user['password_hash'])) {
        startSession();
        $_SESSION['user_id'] = $user['id'];
        return $user;
    }
    return false;
}

function registerUser($first, $last, $email, $password, $phone = '') {
    $db = getDB();

    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param('s', $email);
    $stmt->execute();
    if ($stmt->get_result()->fetch_assoc()) {
        return ['error' => 'Email already registered'];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (first_name, last_name, email, password_hash, phone) VALUES (?,?,?,?,?)");
    $stmt->bind_param('sssss', $first, $last, $email, $hash, $phone);
    if ($stmt->execute()) {
        startSession();
        $_SESSION['user_id'] = $db->insert_id;
        return ['success' => true, 'id' => $db->insert_id];
    }
    return ['error' => 'Registration failed. Please try again.'];
}

function logoutUser() {
    startSession();
    unset($_SESSION['user_id']);
}

// =============================================
// ORDERS
// =============================================

/**
 * createOrder() — saves order + items to MySQL.
 *
 * @param array $data  POST data (first_name, last_name, email, address, city, state, zip, country)
 * @param array $cart  Session cart from getCart()
 * @return string|false  Order number on success, false on failure
 */
function createOrder($data, $cart) {
    $db           = getDB();
    $order_number = 'WF-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));
    $subtotal     = cartSubtotal();
    $shipping     = $subtotal >= 49 ? 0 : 9.99;
    $tax          = round($subtotal * 0.08, 2);
    $total        = round($subtotal + $shipping + $tax, 2);
    $user_id      = $_SESSION['user_id'] ?? null;
    $address      = sanitize($data['address'])  . ', '
                  . sanitize($data['city'])     . ', '
                  . sanitize($data['state'])    . ' '
                  . sanitize($data['zip'])      . ', '
                  . sanitize($data['country']);
    $email        = sanitize($data['email']);

    $stmt = $db->prepare(
        "INSERT INTO orders
            (order_number, user_id, email, shipping_address, subtotal, shipping_cost, tax, total, payment_method, status)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'COD', 'To Pay on Delivery')"
    );
    // order_number(s), user_id(i), email(s), address(s), subtotal(d), shipping(d), tax(d), total(d)
    $stmt->bind_param('sissdddd',
        $order_number,
        $user_id,
        $email,
        $address,
        $subtotal,
        $shipping,
        $tax,
        $total
    );
    if (!$stmt->execute()) return false;

    $order_id = $db->insert_id;

    // Insert each cart item — prepare once, execute per item
    $stmt2 = $db->prepare(
        "INSERT INTO order_items (order_id, product_id, product_name, qty, price)
         VALUES (?, ?, ?, ?, ?)"
    );
    // order_id(i), product_id(i), product_name(s), qty(i), price(d)
    foreach ($cart as $item) {
        $p      = $item['product'];
        $pid    = (int)   $p['id'];
        $pname  =         $p['name'];
        $qty    = (int)   $item['qty'];
        $price  = (float) $p['price'];

        $stmt2->bind_param('iisid', $order_id, $pid, $pname, $qty, $price);
        $stmt2->execute();
    }

    return $order_number;
}

function getOrdersByUser($user_id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function getOrderItems($order_id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT oi.*, p.image_url
                          FROM order_items oi
                          LEFT JOIN products p ON oi.product_id = p.id
                          WHERE oi.order_id = ?");
    $stmt->bind_param('i', $order_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

// =============================================
// WISHLIST
// =============================================
function getWishlist($user_id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT p.*, c.name AS category_name
                          FROM wishlists w
                          JOIN products p ON w.product_id = p.id
                          LEFT JOIN categories c ON p.category_id = c.id
                          WHERE w.user_id = ?
                          ORDER BY w.created_at DESC");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function toggleWishlist($user_id, $product_id) {
    $db = getDB();

    $stmt = $db->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param('ii', $user_id, $product_id);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();

    if ($exists) {
        $stmt2 = $db->prepare("DELETE FROM wishlists WHERE user_id = ? AND product_id = ?");
        $stmt2->bind_param('ii', $user_id, $product_id);
        $stmt2->execute();
        return 'removed';
    } else {
        $stmt2 = $db->prepare("INSERT INTO wishlists (user_id, product_id) VALUES (?, ?)");
        $stmt2->bind_param('ii', $user_id, $product_id);
        $stmt2->execute();
        return 'added';
    }
}

function isInWishlist($user_id, $product_id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT id FROM wishlists WHERE user_id = ? AND product_id = ?");
    $stmt->bind_param('ii', $user_id, $product_id);
    $stmt->execute();
    return (bool) $stmt->get_result()->fetch_assoc();
}

// =============================================
// REVIEWS
// =============================================
function getReviews($product_id) {
    $db   = getDB();
    $stmt = $db->prepare("SELECT r.*, CONCAT(u.first_name, ' ', LEFT(u.last_name, 1), '.') AS reviewer
                          FROM reviews r
                          LEFT JOIN users u ON r.user_id = u.id
                          WHERE r.product_id = ?
                          ORDER BY r.created_at DESC");
    $stmt->bind_param('i', $product_id);
    $stmt->execute();
    return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

function addReview($product_id, $user_id, $rating, $title, $body) {
    $db   = getDB();
    $stmt = $db->prepare("INSERT INTO reviews (product_id, user_id, rating, title, body) VALUES (?,?,?,?,?)");
    $stmt->bind_param('iiiss', $product_id, $user_id, $rating, $title, $body);
    if ($stmt->execute()) {
        $pid = (int) $product_id;
        $upd = $db->prepare("UPDATE products SET
                                rating       = (SELECT AVG(rating) FROM reviews WHERE product_id = ?),
                                review_count = (SELECT COUNT(*)    FROM reviews WHERE product_id = ?)
                             WHERE id = ?");
        $upd->bind_param('iii', $pid, $pid, $pid);
        $upd->execute();
        return true;
    }
    return false;
}

// =============================================
// UTILITY
// =============================================
function renderStars($rating) {
    $rating = (float) $rating;
    $full   = (int) floor($rating);
    $half   = ($rating - $full) >= 0.5;
    $empty  = 5 - $full - ($half ? 1 : 0);
    return str_repeat('<span class="star full">★</span>', $full)
         . ($half ? '<span class="star half">½</span>' : '')
         . str_repeat('<span class="star empty">☆</span>', $empty);
}

function discount($price, $orig) {
    if (!$orig || $orig <= $price) return 0;
    return round((($orig - $price) / $orig) * 100);
}

function sanitize($v) {
    return htmlspecialchars(trim((string) $v), ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: $url");
    exit;
}