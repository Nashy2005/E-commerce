<?php
require_once 'includes/db.php';
startSession();

$page_title  = 'Wayfair – Furniture & Home Goods';
$cat_slug    = $_GET['cat'] ?? null;
$is_sale     = isset($_GET['sale']);
$search_q    = trim($_GET['q'] ?? '');
$page        = max(1, intval($_GET['page'] ?? 1));
$per_page    = 12;
$offset      = ($page - 1) * $per_page;

// Resolve category
$selected_cat = null;
if ($cat_slug) {
    $selected_cat = getCategoryBySlug($cat_slug);
}

$category_id = $selected_cat['id'] ?? null;
$products    = getProducts($category_id, $per_page, $offset, $is_sale, $search_q ?: null);
$total_prods = countProducts($category_id, $is_sale, $search_q ?: null);
$total_pages = ceil($total_prods / $per_page);
$categories  = getCategories();

// Hero images per category — FIX: use 'default' string key, not null
$hero_images = [
    'default'     => 'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?w=1400&q=80',
    'living-room' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=1400&q=80',
    'bedroom'     => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=1400&q=80',
    'dining'      => 'https://images.unsplash.com/photo-1577140917170-285929fb55b7?w=1400&q=80',
    'outdoor'     => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?w=1400&q=80',
];
// FIX: was $hero_images[default] — missing quotes, caused PHP error
$hero_bg = $hero_images[$cat_slug] ?? $hero_images['default'];

include 'includes/header.php';
?>

<!-- HERO -->
<?php if (!$cat_slug && !$is_sale && !$search_q): ?>
<section class="hero">
    <div class="hero-bg" style="background-image:url('<?= $hero_bg ?>')"></div>
    <div class="hero-content">
        <div class="hero-inner">
            <span class="hero-tag">Summer Sale — Up to 70% Off</span>
            <h1>Your Dream Home<br><em style="font-style:italic;font-weight:400">Starts Here</em></h1>
            <p>Millions of furniture pieces, décor, and home essentials — curated for every style and every budget.</p>
            <div class="hero-btns">
                <a href="index.php?sale=1" class="btn btn-primary">Shop the Sale</a>
                <a href="index.php" class="btn btn-outline">Browse All</a>
            </div>
        </div>
    </div>
</section>

<!-- CATEGORY CARDS -->
<div class="section">
    <div class="section-header">
        <h2 class="section-title">Shop by Room</h2>
        <a href="index.php" class="section-link">View All →</a>
    </div>
    <div class="cat-grid">
        <?php
        $cat_imgs = [
            'living-room' => 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=500&h=400&fit=crop',
            'bedroom'     => 'https://images.unsplash.com/photo-1631049307264-da0ec9d70304?w=500&h=400&fit=crop',
            'dining'      => 'https://images.unsplash.com/photo-1577140917170-285929fb55b7?w=500&h=400&fit=crop',
            'outdoor'     => 'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?w=500&h=400&fit=crop',
            'lighting'    => 'https://images.unsplash.com/photo-1524484485831-a92ffc0de03f?w=500&h=400&fit=crop',
            'storage'     => 'https://images.unsplash.com/photo-1594620302200-9a762244a156?w=500&h=400&fit=crop',
            'rugs'        => 'https://images.unsplash.com/photo-1600166898405-da9535204843?w=500&h=400&fit=crop',
            'decor'       => 'https://images.unsplash.com/photo-1588444837495-c6cfeb53f32d?w=500&h=400&fit=crop',
        ];
        foreach (array_slice($categories, 0, 4) as $cat):
            $img = $cat['image_url'] ?: ($cat_imgs[$cat['slug']] ?? 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?w=500&h=400&fit=crop');
        ?>
        <a href="index.php?cat=<?= urlencode($cat['slug']) ?>" class="cat-card">
            <img src="<?= sanitize($img) ?>" alt="<?= sanitize($cat['name']) ?>" loading="lazy">
            <div class="cat-card-overlay">
                <div>
                    <div class="cat-card-label"><?= sanitize($cat['name']) ?></div>
                </div>
            </div>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<!-- PROMO STRIP -->
<div class="promo-strip">
    <div class="promo-strip-inner">
        <div class="promo-item">
            <div class="promo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="1" y="3" width="15" height="13"/>
                    <polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/>
                    <circle cx="5.5" cy="18.5" r="2.5"/>
                    <circle cx="18.5" cy="18.5" r="2.5"/>
                </svg>
            </div>
            <div><h4>Free Shipping</h4><p>On all orders over $49</p></div>
        </div>
        <div class="promo-item">
            <div class="promo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="23 4 23 10 17 10"/>
                    <path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>
                </svg>
            </div>
            <div><h4>Easy Returns</h4><p>30-day hassle-free returns</p></div>
        </div>
        <div class="promo-item">
            <div class="promo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
            </div>
            <div><h4>Secure Checkout</h4><p>100% encrypted transactions</p></div>
        </div>
        <div class="promo-item">
            <div class="promo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.99 12 19.79 19.79 0 0 1 1.85 3.5 2 2 0 0 1 3.84 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
                </svg>
            </div>
            <div><h4>24/7 Support</h4><p>Expert help anytime</p></div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- PRODUCT LISTING -->
<div class="section">
    <div class="section-header">
        <h2 class="section-title">
            <?php
            if ($search_q)      echo 'Results for "' . sanitize($search_q) . '"';
            elseif ($is_sale)   echo '🔥 Sale Items';
            elseif ($selected_cat) echo sanitize($selected_cat['name']);
            else                echo 'Featured Products';
            ?>
        </h2>
        <span class="section-sub">
            <?= number_format($total_prods) ?> item<?= $total_prods !== 1 ? 's' : '' ?>
        </span>
    </div>

    <!-- Filter bar -->
    <div class="filters-bar">
        <?php if ($cat_slug || $is_sale || $search_q): ?>
        <a href="index.php" style="font-size:13px;color:var(--terracotta);font-weight:600">✕ Clear filters</a>
        <?php endif; ?>
    </div>

    <?php if (empty($products)): ?>
    <div class="empty-state">
        <svg width="72" height="72" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
            <circle cx="11" cy="11" r="8"/>
            <path d="m21 21-4.35-4.35"/>
        </svg>
        <h3>No products found</h3>
        <p><?= $search_q ? 'Try different keywords.' : 'This category is coming soon!' ?></p>
        <a href="index.php" class="btn btn-primary">Browse All Products</a>
    </div>

    <?php else: ?>
    <div class="product-grid">
        <?php
        $user    = getCurrentUser();
        $user_id = $user['id'] ?? null;
        foreach ($products as $p):
            $disc      = discount($p['price'], $p['original_price']);
            $in_wish   = $user_id ? isInWishlist($user_id, $p['id']) : false;
            $badge_map = ['Bestseller' => 'best', 'Top Rated' => 'top', 'New' => 'new', 'Sale' => 'sale'];
            $badge_cls = $badge_map[$p['badge']] ?? 'sale';
        ?>
        <div class="product-card" onclick="location.href='product.php?id=<?= $p['id'] ?>'">
            <div class="product-img-wrap">
                <img src="<?= sanitize($p['image_url']) ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                <?php if ($p['badge']): ?>
                <span class="product-badge <?= $badge_cls ?>"><?= sanitize($p['badge']) ?></span>
                <?php endif; ?>
                <button class="wishlist-btn <?= $in_wish ? 'active' : '' ?>"
                        data-id="<?= $p['id'] ?>" title="Add to Wishlist">
                    <svg width="16" height="16" viewBox="0 0 24 24"
                         fill="<?= $in_wish ? '#E74C6B' : 'none' ?>"
                         stroke="currentColor" stroke-width="2">
                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/>
                    </svg>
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
                <button class="add-cart-btn"
                    data-id="<?= $p['id'] ?>"
                    data-name="<?= sanitize($p['name']) ?>"
                    data-price="<?= $p['price'] ?>"
                    data-image="<?= sanitize($p['image_url']) ?>">
                Add to Cart
                </button>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- PAGINATION -->
    <?php if ($total_pages > 1): ?>
    <div class="pagination">
        <?php
        $qs = http_build_query(array_filter([
            'cat'  => $cat_slug,
            'sale' => $is_sale ? '1' : null,
            'q'    => $search_q,
        ]));
        if ($page > 1): ?>
        <a href="?<?= $qs ?>&page=<?= $page - 1 ?>" class="page-btn">‹</a>
        <?php endif;
        for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
        <a href="?<?= $qs ?>&page=<?= $i ?>" class="page-btn <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor;
        if ($page < $total_pages): ?>
        <a href="?<?= $qs ?>&page=<?= $page + 1 ?>" class="page-btn">›</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>
