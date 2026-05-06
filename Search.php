<?php
require_once 'includes/db.php';
startSession();

$q          = trim($_GET['q'] ?? '');
$page_title = $q ? "Search: $q – Wayfair" : 'Search – Wayfair';
$page       = max(1, intval($_GET['page'] ?? 1));
$per_page   = 12;
$offset     = ($page - 1) * $per_page;

$products    = $q ? getProducts(null, $per_page, $offset, false, $q) : [];
$total_prods = $q ? countProducts(null, false, $q) : 0;
$total_pages = ceil($total_prods / $per_page);

$user = getCurrentUser();

include 'includes/header.php';
?>

<div class="page-container">
    <h1 class="page-title">
        <?php if ($q): ?>
        <?= $total_prods ?> result<?= $total_prods !== 1 ? 's' : '' ?> for "<em style="font-style:italic;color:var(--terracotta)"><?= sanitize($q) ?></em>"
        <?php else: ?>Search<?php endif; ?>
    </h1>

    <?php if ($q && empty($products)): ?>
    <div class="empty-state">
        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        <h3>No results found</h3>
        <p>We couldn't find anything for "<?= sanitize($q) ?>". Try different keywords.</p>
        <a href="index.php" class="btn btn-primary">Browse All Products</a>
    </div>
    <?php elseif (!empty($products)): ?>
    <div class="product-grid">
        <?php foreach ($products as $p):
            $disc = discount($p['price'], $p['original_price']);
            $in_wish = ($user && $user['id']) ? isInWishlist($user['id'], $p['id']) : false;
        ?>
        <div class="product-card" onclick="location.href='product.php?id=<?= $p['id'] ?>'">
            <div class="product-img-wrap">
                <img src="<?= sanitize($p['image_url']) ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                <?php if ($p['badge']): ?><span class="product-badge sale"><?= sanitize($p['badge']) ?></span><?php endif; ?>
                <button class="wishlist-btn <?= $in_wish?'active':'' ?>" data-id="<?= $p['id'] ?>">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $in_wish?'#E74C6B':'none' ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                </button>
            </div>
            <div class="product-info">
                <div class="product-cat"><?= sanitize($p['category_name'] ?? '') ?></div>
                <div class="product-name"><?= sanitize($p['name']) ?></div>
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

    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?><a href="?q=<?= urlencode($q) ?>&page=<?= $page-1 ?>" class="page-btn">‹</a><?php endif; ?>
        <?php for ($i = max(1,$page-2); $i <= min($total_pages,$page+2); $i++): ?>
        <a href="?q=<?= urlencode($q) ?>&page=<?= $i ?>" class="page-btn <?= $i==$page?'active':'' ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $total_pages): ?><a href="?q=<?= urlencode($q) ?>&page=<?= $page+1 ?>" class="page-btn">›</a><?php endif; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <p style="color:var(--gray-mid)">Enter a search term above to find products.</p>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>