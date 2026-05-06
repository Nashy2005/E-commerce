<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'includes/db.php';

$page_title   = 'Checkout - Wayfair';
$selected_cat = null;
$is_sale      = false;

$user = null;
if (isset($_SESSION['user_id'])) {
    $user = [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name']  ?? '',
        'email' => $_SESSION['user_email'] ?? '',
    ];
}

$errors       = [];
$order_number = null;

// ── TOTALS (computed from session cart via db.php helpers) ──
$subtotal = cartSubtotal();
$shipping = $subtotal >= 49 ? 0 : 9.99;
$tax      = round($subtotal * 0.08, 2);
$grand    = round($subtotal + $shipping + $tax, 2);

// ── HANDLE SUBMIT ──
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $required = ['first_name','last_name','email','address','city','state','zip','country'];
    foreach ($required as $f) {
        if (empty(trim($_POST[$f] ?? '')))
            $errors[] = ucfirst(str_replace('_', ' ', $f)) . ' is required.';
    }
    if (!filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL))
        $errors[] = 'Please enter a valid email address.';
    if (cartCount() === 0)
        $errors[] = 'Your cart is empty.';

    // COD confirmation checkbox required
    if (empty($_POST['cod_confirm']))
        $errors[] = 'Please confirm your Cash on Delivery order.';

    if (empty($errors)) {
        // Use db.php's createOrder() which saves to MySQL and uses session cart
        $order_number = createOrder($_POST, getCart());
        if ($order_number) {
            clearCart(); // clear session cart after successful order
        } else {
            $errors[] = 'There was a problem placing your order. Please try again.';
        }
    }
}

include 'includes/header.php';
?>

<!-- ── SUCCESS STATE ── -->
<?php if ($order_number): ?>
<div style="max-width:640px;margin:60px auto;text-align:center;padding:0 24px">
    <div style="width:96px;height:96px;background:#DCFCE7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 28px;animation:popIn .4s ease">
        <svg width="44" height="44" fill="none" stroke="#16A34A" stroke-width="2.5" viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
    </div>
    <h1 style="font-family:'Playfair Display',serif;font-size:42px;color:var(--primary);margin-bottom:10px">Order Confirmed!</h1>
    <p style="color:var(--mid);margin-bottom:10px;font-size:15px">
        Thank you, <strong><?= sanitize($_POST['first_name']) ?></strong>! Your order has been placed successfully.
    </p>
    <div style="font-size:24px;font-weight:800;color:var(--accent);margin-bottom:8px;letter-spacing:1px"><?= sanitize($order_number) ?></div>
    <p style="color:var(--mid);margin-bottom:36px;line-height:1.8;font-size:14px">
        A confirmation has been sent to <strong><?= sanitize($_POST['email']) ?></strong>.<br>
        Your items will arrive in <strong>3–7 business days</strong>.
    </p>
    <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
        <a href="index.php" class="btn btn-primary">Continue Shopping</a>
        <?php if ($user): ?>
        <a href="account.php" class="btn btn-dark">View My Orders</a>
        <?php endif; ?>
    </div>
</div>

<style>
@keyframes popIn { from { transform:scale(0.5); opacity:0 } to { transform:scale(1); opacity:1 } }
</style>

<?php else: ?>

<!-- ── CHECKOUT FORM ── -->
<div style="max-width:1200px;margin:40px auto;padding:0 48px">
    <h1 style="font-family:'Playfair Display',serif;font-size:32px;color:var(--primary);margin-bottom:32px">Checkout</h1>

    <?php if (!empty($errors)): ?>
    <div style="background:#FEE2E2;border:1px solid #FECACA;border-left:4px solid var(--danger);border-radius:var(--radius-sm);padding:16px 20px;margin-bottom:28px;color:var(--danger)">
        <?php foreach ($errors as $e): ?>
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;font-size:14px">
            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <?= sanitize($e) ?>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <form method="POST" id="checkoutForm">
        <input type="hidden" name="place_order" value="1">

        <div style="display:grid;grid-template-columns:1fr 380px;gap:40px;align-items:start">

            <!-- LEFT: FORM FIELDS -->
            <div>

                <!-- Contact Info -->
                <div class="co-section">
                    <div class="co-section-title">
                        <span class="co-step">1</span> Contact Information
                    </div>
                    <div class="co-grid">
                        <div class="co-field">
                            <label>First Name *</label>
                            <input type="text" name="first_name" required
                                   value="<?= sanitize($user['name'] ? explode(' ',$user['name'])[0] : ($_POST['first_name'] ?? '')) ?>">
                        </div>
                        <div class="co-field">
                            <label>Last Name *</label>
                            <input type="text" name="last_name" required
                                   value="<?= sanitize($_POST['last_name'] ?? (isset($user['name']) ? (explode(' ',$user['name'])[1] ?? '') : '')) ?>">
                        </div>
                        <div class="co-field co-full">
                            <label>Email Address *</label>
                            <input type="email" name="email" required
                                   value="<?= sanitize($user['email'] ?? $_POST['email'] ?? '') ?>">
                        </div>
                        <div class="co-field co-full">
                            <label>Phone Number</label>
                            <input type="tel" name="phone" placeholder="+1 (555) 000-0000"
                                   value="<?= sanitize($_POST['phone'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="co-section">
                    <div class="co-section-title">
                        <span class="co-step">2</span> Shipping Address
                    </div>
                    <div class="co-grid">
                        <div class="co-field co-full">
                            <label>Street Address *</label>
                            <input type="text" name="address" required placeholder="123 Main St, Apt 4B"
                                   value="<?= sanitize($_POST['address'] ?? '') ?>">
                        </div>
                        <div class="co-field">
                            <label>City *</label>
                            <input type="text" name="city" required value="<?= sanitize($_POST['city'] ?? '') ?>">
                        </div>
                        <div class="co-field">
                            <label>State / Province *</label>
                            <input type="text" name="state" required value="<?= sanitize($_POST['state'] ?? '') ?>">
                        </div>
                        <div class="co-field">
                            <label>ZIP / Postal Code *</label>
                            <input type="text" name="zip" required value="<?= sanitize($_POST['zip'] ?? '') ?>">
                        </div>
                        <div class="co-field">
                            <label>Country *</label>
                            <input type="text" name="country" required value="<?= sanitize($_POST['country'] ?? 'Philippines') ?>">
                        </div>
                    </div>
                </div>

                <!-- Payment Method: COD -->
                <div class="co-section">
                    <div class="co-section-title">
                        <span class="co-step">3</span> Payment Method
                    </div>

                    <!-- COD Option (only method) -->
                    <div style="border:2px solid var(--accent);border-radius:var(--radius-sm);padding:20px;background:#FFF8F0;margin-bottom:20px">
                        <div style="display:flex;align-items:center;gap:14px">
                            <div style="width:44px;height:44px;background:var(--accent);border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px">💵</div>
                            <div>
                                <div style="font-weight:700;font-size:16px;color:var(--primary)">Cash on Delivery (COD)</div>
                                <div style="font-size:13px;color:var(--mid);margin-top:3px">Pay when your order arrives at your doorstep</div>
                            </div>
                            <div style="margin-left:auto">
                                <span style="background:#DCFCE7;color:#16A34A;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px">SELECTED</span>
                            </div>
                        </div>
                        <input type="hidden" name="payment_method" value="COD">
                    </div>

                    <!-- Order Status Notice -->
                    <div style="background:#EFF6FF;border:1px solid #BFDBFE;border-radius:var(--radius-sm);padding:14px 16px;display:flex;gap:10px;align-items:flex-start;margin-bottom:20px">
                        <svg width="16" height="16" fill="none" stroke="#3B82F6" stroke-width="2" viewBox="0 0 24 24" style="flex-shrink:0;margin-top:1px"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <div style="font-size:13px;color:#1E40AF;line-height:1.6">
                            <strong>Order Status:</strong> <em>To Pay on Delivery</em> — Your order will be marked as <strong>Pending</strong> until payment is collected upon delivery.
                        </div>
                    </div>

                    <!-- COD Confirmation Checkbox -->
                    <label style="display:flex;align-items:flex-start;gap:12px;cursor:pointer;padding:14px;border:1.5px solid var(--border);border-radius:var(--radius-sm);transition:var(--transition)"
                           id="codConfirmLabel">
                        <input type="checkbox" name="cod_confirm" value="1" id="codConfirm"
                               style="width:18px;height:18px;margin-top:1px;accent-color:var(--accent);flex-shrink:0"
                               <?= !empty($_POST['cod_confirm']) ? 'checked' : '' ?>>
                        <span style="font-size:13px;color:var(--primary);line-height:1.6">
                            I confirm my order and agree to pay <strong>$<?= number_format($grand, 2) ?></strong> in cash upon delivery. I understand my order status will be <strong>"To Pay on Delivery"</strong> until payment is collected.
                        </span>
                    </label>
                    <?php if (in_array('Please confirm your Cash on Delivery order.', $errors)): ?>
                    <p style="color:var(--danger);font-size:13px;margin-top:8px">⚠ Please check the confirmation box above.</p>
                    <?php endif; ?>
                </div>

            </div>

            <!-- RIGHT: ORDER SUMMARY -->
            <div style="position:sticky;top:100px">
                <div style="background:var(--white);border:1px solid var(--border);border-radius:var(--radius);padding:24px">
                    <h3 style="font-family:'Playfair Display',serif;font-size:20px;color:var(--primary);margin-bottom:20px;padding-bottom:16px;border-bottom:1px solid var(--light)">
                        Order Summary
                    </h3>

                    <!-- Session cart items -->
                    <div style="margin-bottom:12px">
                        <?php $cart = getCart(); ?>
                        <?php if (empty($cart)): ?>
                            <p style="color:var(--mid);font-size:13px;text-align:center;padding:12px 0">
                                Your cart is empty. <a href="index.php" style="color:var(--accent)">Go shopping →</a>
                            </p>
                        <?php else: ?>
                            <?php foreach ($cart as $item): $p = $item['product']; ?>
                            <div style="display:flex;gap:12px;align-items:center;padding:10px 0;border-bottom:1px solid var(--light)">
                                <img src="<?= sanitize($p['image_url'] ?? '') ?>"
                                     style="width:52px;height:42px;object-fit:cover;border-radius:6px;flex-shrink:0;background:var(--light)">
                                <div style="flex:1;font-size:13px;line-height:1.4;color:var(--primary);font-weight:500">
                                    <?= sanitize($p['name']) ?><br>
                                    <span style="color:var(--mid);font-weight:400">×<?= (int)$item['qty'] ?></span>
                                </div>
                                <div style="font-weight:700;font-size:14px;color:var(--primary);white-space:nowrap">
                                    $<?= number_format($p['price'] * $item['qty'], 2) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div style="border-top:1px solid var(--light);padding-top:14px;margin-top:4px">
                        <div class="co-summary-row">
                            <span>Subtotal</span>
                            <span>$<?= number_format($subtotal, 2) ?></span>
                        </div>
                        <div class="co-summary-row">
                            <span>Shipping</span>
                            <span><?= $shipping === 0.0 ? '<strong style="color:var(--success)">FREE</strong>' : '$' . number_format($shipping, 2) ?></span>
                        </div>
                        <div class="co-summary-row">
                            <span>Tax (8%)</span>
                            <span>$<?= number_format($tax, 2) ?></span>
                        </div>
                        <div class="co-summary-row" style="font-size:18px;font-weight:800;color:var(--primary);border-top:2px solid var(--border);padding-top:12px;margin-top:8px">
                            <span>Total</span>
                            <span>$<?= number_format($grand, 2) ?></span>
                        </div>
                    </div>

                    <button type="submit" id="placeOrderBtn"
                            style="width:100%;background:var(--accent);color:white;border:none;padding:16px;border-radius:var(--radius-sm);font-family:'DM Sans',sans-serif;font-size:16px;font-weight:700;cursor:pointer;margin-top:20px;transition:var(--transition);display:flex;align-items:center;justify-content:center;gap:10px;letter-spacing:0.3px"
                            onmouseover="this.style.background='var(--primary)'" onmouseout="this.style.background='var(--accent)'">
                        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M5 12l5 5L20 7"/></svg>
                        Confirm &amp; Place Order
                    </button>

                    <!-- COD reminder under button -->
                    <div style="text-align:center;margin-top:10px;font-size:12px;color:var(--mid);display:flex;align-items:center;justify-content:center;gap:5px">
                        <svg width="12" height="12" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        You will pay <strong style="color:var(--primary);margin:0 3px">$<?= number_format($grand, 2) ?></strong> cash on delivery
                    </div>

                    <a href="index.php" style="display:block;text-align:center;margin-top:14px;font-size:13px;color:var(--mid);text-decoration:none">
                        ← Continue Shopping
                    </a>

                    <div style="display:flex;justify-content:center;gap:20px;margin-top:20px;padding-top:16px;border-top:1px solid var(--light)">
                        <div style="text-align:center;font-size:11px;color:var(--mid)">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" style="display:block;margin:0 auto 4px"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            Secure Payment
                        </div>
                        <div style="text-align:center;font-size:11px;color:var(--mid)">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" style="display:block;margin:0 auto 4px"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-4"/></svg>
                            Free Returns
                        </div>
                        <div style="text-align:center;font-size:11px;color:var(--mid)">
                            <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" style="display:block;margin:0 auto 4px"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            Fast Delivery
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>
</div>

<?php endif; ?>

<?php include 'includes/footer.php'; ?>

<style>
.co-section {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 24px;
    margin-bottom: 20px;
}
.co-section-title {
    font-family: 'Playfair Display', serif;
    font-size: 18px;
    color: var(--primary);
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.co-step {
    width: 28px;
    height: 28px;
    background: var(--accent);
    color: white;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    font-weight: 700;
    font-family: 'DM Sans', sans-serif;
    flex-shrink: 0;
}
.co-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
.co-field { display: flex; flex-direction: column; gap: 7px; }
.co-full  { grid-column: 1 / -1; }
.co-field label {
    font-size: 13px;
    font-weight: 600;
    color: var(--primary);
    letter-spacing: 0.2px;
}
.co-field input {
    padding: 11px 14px;
    border: 1.5px solid var(--border);
    border-radius: var(--radius-sm);
    font-family: 'DM Sans', sans-serif;
    font-size: 14px;
    background: var(--bg);
    color: var(--dark);
    outline: none;
    transition: var(--transition);
    width: 100%;
}
.co-field input:focus {
    border-color: var(--accent);
    background: var(--white);
    box-shadow: 0 0 0 3px rgba(200,136,58,0.12);
}
.co-summary-row {
    display: flex;
    justify-content: space-between;
    font-size: 14px;
    color: var(--mid);
    margin-bottom: 8px;
}
@media (max-width: 900px) {
    div[style*="grid-template-columns:1fr 380px"] { display: block !important; }
    div[style*="position:sticky"] { position: static !important; margin-top: 24px; }
    .co-grid { grid-template-columns: 1fr; }
    div[style*="max-width:1200px"] { padding: 0 20px !important; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkbox = document.getElementById('codConfirm');
    const btn      = document.getElementById('placeOrderBtn');
    const label    = document.getElementById('codConfirmLabel');

    function syncBtn() {
        if (!btn) return;
        if (checkbox.checked) {
            btn.disabled = false;
            btn.style.opacity = '1';
            btn.style.cursor  = 'pointer';
        } else {
            btn.disabled = true;
            btn.style.opacity = '0.45';
            btn.style.cursor  = 'not-allowed';
        }
    }

    // Initial state
    syncBtn();

    checkbox?.addEventListener('change', function () {
        syncBtn();
        if (label) {
            label.style.borderColor = this.checked ? 'var(--accent)' : 'var(--border)';
            label.style.background  = this.checked ? '#FFF8F0'       : '';
        }
    });
});
</script>