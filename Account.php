<?php
require_once 'includes/db.php';
startSession();

$user = getCurrentUser();
if (!$user) redirect('login.php?next=account.php');

$page_title = 'My Account – Wayfair';
$tab        = $_GET['tab'] ?? 'orders';
$orders     = getOrdersByUser($user['id']);

// Handle profile update
$update_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $db = getDB();
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $stmt  = $db->prepare("UPDATE users SET first_name=?, last_name=?, phone=? WHERE id=?");
    $stmt->bind_param('sssi', $first, $last, $phone, $user['id']);
    $stmt->execute();
    $user = getCurrentUser();
    $update_msg = 'Profile updated successfully!';
}

// Handle logout
if (isset($_GET['logout'])) {
    logoutUser();
    redirect('index.php');
}

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="page-title">My Account</h1>

    <div class="account-grid">
        <!-- Sidebar Nav -->
        <nav class="account-nav">
            <a href="account.php?tab=orders" class="<?= $tab==='orders'?'active':'' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                My Orders
            </a>
            <a href="wishlist.php" class="">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                Wishlist
            </a>
            <a href="account.php?tab=profile" class="<?= $tab==='profile'?'active':'' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                My Profile
            </a>
            <a href="account.php?logout=1" style="color:var(--danger)">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                Sign Out
            </a>
        </nav>

        <!-- Content -->
        <div>
            <?php if ($tab === 'orders'): ?>
            <h2 style="font-family:'Cormorant Garamond',serif;font-size:30px;margin-bottom:24px">My Orders</h2>
            <?php if (empty($orders)): ?>
            <div class="empty-state" style="padding:40px">
                <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                <h3>No orders yet</h3>
                <p>Your order history will appear here.</p>
                <a href="index.php" class="btn btn-primary">Start Shopping</a>
            </div>
            <?php else: ?>
            <?php foreach ($orders as $order):
                $items = getOrderItems($order['id']);
            ?>
            <div class="order-card">
                <div class="order-header">
                    <div>
                        <div class="order-number"><?= sanitize($order['order_number']) ?></div>
                        <div style="font-size:13px;color:var(--gray-mid);margin-top:3px">
                            Placed <?= date('M j, Y', strtotime($order['created_at'])) ?>
                        </div>
                    </div>
                    <div style="text-align:right">
                        <span class="order-status status-<?= $order['status'] ?>"><?= ucfirst($order['status']) ?></span>
                        <div style="font-size:16px;font-weight:700;margin-top:6px">$<?= number_format($order['total'], 2) ?></div>
                    </div>
                </div>
                <div style="display:flex;gap:10px;flex-wrap:wrap">
                    <?php foreach ($items as $item): ?>
                    <div style="display:flex;align-items:center;gap:10px;background:var(--cream);border-radius:6px;padding:10px 14px;font-size:13px">
                        <?php if ($item['image_url']): ?>
                        <img src="<?= sanitize($item['image_url']) ?>" style="width:40px;height:32px;object-fit:cover;border-radius:3px">
                        <?php endif; ?>
                        <span><?= sanitize($item['product_name']) ?> ×<?= $item['qty'] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div style="margin-top:14px;display:flex;gap:10px;flex-wrap:wrap">
                    <span style="font-size:13px;color:var(--gray-mid)">Ship to: <?= sanitize($order['shipping_address']) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php elseif ($tab === 'profile'): ?>
            <h2 style="font-family:'Cormorant Garamond',serif;font-size:30px;margin-bottom:24px">My Profile</h2>
            <?php if ($update_msg): ?><div class="alert alert-success"><?= sanitize($update_msg) ?></div><?php endif; ?>
            <div class="form-section">
                <form method="POST">
                    <div class="form-grid">
                        <div class="form-group">
                            <label class="form-label">First Name</label>
                            <input type="text" name="first_name" class="form-input" value="<?= sanitize($user['first_name']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Last Name</label>
                            <input type="text" name="last_name" class="form-input" value="<?= sanitize($user['last_name']) ?>" required>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Email Address</label>
                            <input type="email" class="form-input" value="<?= sanitize($user['email']) ?>" disabled style="opacity:.6">
                            <small style="color:var(--gray-mid);font-size:12px">Email cannot be changed</small>
                        </div>
                        <div class="form-group full">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-input" value="<?= sanitize($user['phone'] ?? '') ?>">
                        </div>
                    </div>
                    <div style="margin-top:20px">
                        <button type="submit" name="update_profile" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>