<?php
require_once 'includes/db.php';
startSession();

$user = getCurrentUser();
if (!$user) redirect('login.php?next=wishlist.php');

$page_title = 'My Wishlist – Wayfair';
$items      = getWishlist($user['id']);

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="page-title">My Wishlist <small style="font-size:18px;font-family:'DM Sans',sans-serif;font-weight:400;color:var(--gray-mid)">(<?= count($items) ?> item<?= count($items) !== 1 ? 's' : '' ?>)</small></h1>

    <?php if (empty($items)): ?>
    <div class="empty-state">
        <svg width="72" height="72" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <h3>Your wishlist is empty</h3>
        <p>Save items you love by tapping the heart icon ♥</p>
        <a href="index.php" class="btn btn-primary">Browse Products</a>
    </div>
    <?php else: ?>
    <div class="wishlist-grid">
        <?php foreach ($items as $p):
            $disc = discount($p['price'], $p['original_price']);
        ?>
        <div class="product-card" onclick="location.href='product.php?id=<?= $p['id'] ?>'">
            <div class="product-img-wrap">
                <img src="<?= sanitize($p['image_url']) ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                <button class="wishlist-btn active" data-id="<?= $p['id'] ?>" title="Remove from wishlist">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="#E74C6B" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </div>
            <div class="product-info">
                <div class="product-cat"><?= sanitize($p['category_name'] ?? '') ?></div>
                <div class="product-name"><?= sanitize($p['name']) ?></div>
                <div class="product-rating">
                    <span class="stars"><?= renderStars($p['rating'] ?? 0) ?></span>
                    <span class="rating-count">(<?= number_format($p['review_count'] ?? 0) ?>)</span>
                </div>
                <div class="product-price">
                    <span class="price-now">$<?= number_format($p['price'], 2) ?></span>
                    <?php if ($disc > 0): ?>
                    <span class="price-was">$<?= number_format($p['original_price'], 2) ?></span>
                    <span class="price-save">-<?= $disc ?>%</span>
                    <?php endif; ?>
                </div>
                <button class="add-cart-btn" data-id="<?= $p['id'] ?>" data-name="<?= sanitize($p['name']) ?>">Add to Cart</button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>