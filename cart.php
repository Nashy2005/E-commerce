<?php
require_once 'includes/db.php';
startSession();

$page_title = 'Shopping Cart – Wayfair';
$cart       = getCart();
$subtotal   = cartSubtotal();
$shipping   = $subtotal >= 49 ? 0 : 9.99;
$tax        = round($subtotal * 0.08, 2);
$grand      = $subtotal + $shipping + $tax;
$count      = cartCount();
$free_ship_pct = min(100, ($subtotal / 49) * 100);

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="page-title">Shopping Cart
        <?php if ($count > 0): ?>
        <small style="font-size:18px;color:var(--gray-mid);font-family:'DM Sans',sans-serif;font-weight:400">(<?= $count ?> item<?= $count > 1 ? 's' : '' ?>)</small>
        <?php endif; ?>
    </h1>

    <?php if (empty($cart)): ?>
    <div class="empty-state">
        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
        </svg>
        <h3>Your cart is empty</h3>
        <p>Looks like you haven't added anything yet.</p>
        <a href="index.php" class="btn btn-primary">Start Shopping</a>
    </div>
    <?php else: ?>
    <div class="cart-layout">
        <!-- ITEMS -->
        <div class="cart-items">
            <?php foreach ($cart as $pid => $item):
                $p   = $item['product'];
                $qty = $item['qty'];
                $row_total = $p['price'] * $qty;
            ?>
            <div class="cart-item" id="cart-row-<?= $pid ?>" style="transition:opacity .28s,transform .28s">
                <img src="<?= sanitize($p['image_url']) ?>" alt="<?= sanitize($p['name']) ?>">
                <div>
                    <div class="cart-item-cat"><?= sanitize($p['category_name'] ?? '') ?></div>
                    <div class="cart-item-name">
                        <a href="product.php?id=<?= $p['id'] ?>" style="color:inherit"><?= sanitize($p['name']) ?></a>
                    </div>
                    <div style="color:var(--gray-mid);font-size:13px;margin-bottom:12px">$<?= number_format($p['price'], 2) ?> each</div>
                    <div style="display:flex;align-items:center;gap:16px">
                        <div class="qty-control">
                            <button class="qty-btn" onclick="cartUpdateQty(<?= $pid ?>, -1)">−</button>
                            <span class="qty-display" id="qty-<?= $pid ?>"><?= $qty ?></span>
                            <button class="qty-btn" onclick="cartUpdateQty(<?= $pid ?>, 1)">+</button>
                        </div>
                        <button class="cart-remove" onclick="cartRemoveItem(<?= $pid ?>, '<?= sanitize(addslashes($p['name'])) ?>')">✕ Remove</button>
                        <a href="wishlist_action.php?action=add&product_id=<?= $pid ?>" style="font-size:12px;color:var(--terracotta)">♥ Save for later</a>
                    </div>
                </div>
                <div class="cart-item-price">
                    <div class="cart-item-total" id="row-total-<?= $pid ?>">$<?= number_format($row_total, 2) ?></div>
                </div>
            </div>
            <?php endforeach; ?>

            <div style="display:flex;gap:12px;margin-top:8px;flex-wrap:wrap">
                <a href="index.php" class="btn btn-ghost btn-sm">← Continue Shopping</a>
                <button onclick="if(confirm('Clear all items?')){fetch('cart_action.php?action=clear',{headers:{'X-Requested-With':'XMLHttpRequest'}}).then(()=>location.reload())}"
                        class="btn btn-sm" style="background:none;border:1px solid #ddd;color:var(--danger)">Clear Cart</button>
            </div>
        </div>

        <!-- SUMMARY -->
        <div class="cart-summary">
            <h3>Order Summary</h3>

            <?php if ($shipping > 0): ?>
            <div style="font-size:12.5px;color:var(--gray-mid);margin-bottom:8px">
                Add <strong>$<?= number_format(49 - $subtotal, 2) ?></strong> more for <strong style="color:var(--success)">FREE shipping!</strong>
            </div>
            <div class="free-ship-bar"><div class="free-ship-fill" style="width:<?= $free_ship_pct ?>%"></div></div>
            <?php endif; ?>

            <div class="summary-row">
                <span>Subtotal</span>
                <span data-summary="subtotal">$<?= number_format($subtotal, 2) ?></span>
            </div>
            <div class="summary-row">
                <span>Shipping</span>
                <span data-summary="shipping">
                    <?= $shipping == 0 ? '<strong style="color:var(--success)">FREE</strong>' : '$' . number_format($shipping, 2) ?>
                </span>
            </div>
            <div class="summary-row">
                <span>Estimated Tax (8%)</span>
                <span data-summary="tax">$<?= number_format($tax, 2) ?></span>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <span data-summary="total">$<?= number_format($grand, 2) ?></span>
            </div>

            <a href="checkout.php"><button class="checkout-btn">Proceed to Checkout →</button></a>

            <div class="secure-badges">
                <div style="margin-bottom:6px">🔒 Secure checkout — SSL encrypted</div>
                <div>Visa · Mastercard · Amex · PayPal</div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>