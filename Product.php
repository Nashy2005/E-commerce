<?php
require_once 'includes/db.php';
startSession();

$id = intval($_GET['id'] ?? 0);
$product = getProduct($id);
if (!$product) redirect('index.php');

$page_title = sanitize($product['name']) . ' – Wayfair';
$user       = getCurrentUser();
$reviews    = getReviews($id);
$related    = getRelatedProducts($product['category_id'], $id, 4);
$in_wish    = $user ? isInWishlist($user['id'], $id) : false;
$disc       = discount($product['price'], $product['original_price']);

// Handle review submission
$review_error = $review_success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review'])) {
    if (!$user) redirect('login.php?next=product.php?id=' . $id);
    $rating = intval($_POST['rating'] ?? 0);
    $title  = trim($_POST['title'] ?? '');
    $body   = trim($_POST['body'] ?? '');
    if ($rating < 1 || $rating > 5) $review_error = 'Please select a rating.';
    elseif (strlen($title) < 3)      $review_error = 'Please enter a review title.';
    elseif (strlen($body) < 10)      $review_error = 'Review is too short.';
    else {
        addReview($id, $user['id'], $rating, $title, $body);
        $review_success = 'Thank you for your review!';
        $reviews = getReviews($id);
        $product = getProduct($id); // Refresh rating
    }
}

include 'includes/header.php';
?>

<div class="page-container">
    <!-- Breadcrumb -->
    <nav class="breadcrumb">
        <a href="index.php">Home</a>
        <span>/</span>
        <a href="index.php?cat=<?= urlencode($product['category_name'] ? strtolower(str_replace(' ','-',$product['category_name'])) : '') ?>"><?= sanitize($product['category_name'] ?? 'Products') ?></a>
        <span>/</span>
        <span><?= sanitize($product['name']) ?></span>
    </nav>

    <!-- Main Detail Grid -->
    <div class="detail-grid">
        <!-- Images -->
        <div class="detail-images">
            <div class="detail-main-img" id="main-img-wrap">
                <img src="<?= sanitize($product['image_url']) ?>" alt="<?= sanitize($product['name']) ?>" id="main-img">
            </div>
            <?php if (!empty($product['image_url'])): ?>
            <div class="detail-thumbs">
                <?php for ($i = 0; $i < min(4, 1); $i++): ?>
                <div class="thumb active" onclick="document.getElementById('main-img').src='<?= sanitize($product['image_url']) ?>'">
                    <img src="<?= sanitize($product['image_url']) ?>" alt="">
                </div>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Info -->
        <div class="detail-info">
            <?php if ($product['badge']): ?>
            <div style="margin-bottom:12px">
                <span class="product-badge <?= match($product['badge']){'Top Rated'=>'top','New'=>'new','Bestseller'=>'best',default=>'sale'} ?>" style="position:static;display:inline-block">
                    <?= sanitize($product['badge']) ?>
                </span>
            </div>
            <?php endif; ?>

            <div class="detail-cat"><?= sanitize($product['category_name'] ?? '') ?></div>
            <h1 class="detail-name"><?= sanitize($product['name']) ?></h1>

            <div class="detail-rating">
                <span class="stars" style="font-size:20px"><?= renderStars($product['rating'] ?? 0) ?></span>
                <strong><?= number_format($product['rating'] ?? 0, 1) ?></strong>
                <span style="color:var(--gray-mid);font-size:13px">(<?= number_format($product['review_count'] ?? 0) ?> reviews)</span>
                <a href="#reviews" style="color:var(--terracotta);font-size:13px;margin-left:8px">Write a review</a>
            </div>

            <div class="detail-price">
                <span class="detail-price-now">$<?= number_format($product['price'], 2) ?></span>
                <?php if ($disc > 0): ?>
                <span class="detail-price-was">$<?= number_format($product['original_price'], 2) ?></span>
                <span class="detail-save">SAVE <?= $disc ?>%</span>
                <?php endif; ?>
            </div>

            <?php if ($product['description']): ?>
            <p style="color:var(--gray-mid);font-size:14.5px;line-height:1.8;margin-bottom:22px">
                <?= nl2br(sanitize($product['description'])) ?>
            </p>
            <?php endif; ?>

            <div class="detail-features">
                <h4>Product Highlights</h4>
                <ul>
                    <li>Premium quality materials & craftsmanship</li>
                    <li>Ships within 3–5 business days</li>
                    <li>30-day easy returns guaranteed</li>
                    <li>Assembly instructions included</li>
                    <?php if ($product['stock'] > 0): ?>
                    <li><?= $product['stock'] < 10 ? 'Only ' . $product['stock'] . ' left in stock!' : 'In stock & ready to ship' ?></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="stock-badge" style="margin-bottom:16px">
                <?= ($product['stock'] ?? 100) > 0 ? 'In Stock' : 'Out of Stock' ?>
            </div>

            <!-- Qty + Add to Cart -->
            <div class="qty-wrap">
                <div class="qty-control">
                    <button class="qty-btn" onclick="detailQty(<?= $id ?>, -1)">−</button>
                    <span class="qty-display" id="detail-qty-<?= $id ?>">1</span>
                    <button class="qty-btn" onclick="detailQty(<?= $id ?>, 1)">+</button>
                </div>
                <button class="add-cart-btn btn-dark" style="flex:1;padding:13px;font-size:15px"
                        data-id="<?= $id ?>" data-name="<?= sanitize($product['name']) ?>">
                    Add to Cart
                </button>
            </div>

            <!-- Wishlist -->
            <button class="wishlist-btn btn btn-ghost btn-full" data-id="<?= $id ?>"
                    style="position:static;opacity:1;width:100%;display:flex;align-items:center;justify-content:center;gap:8px;padding:12px;font-size:14px;font-weight:600;color:<?= $in_wish ? '#E74C6B' : 'var(--gray-mid)' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $in_wish ? '#E74C6B' : 'none' ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                <?= $in_wish ? 'Saved to Wishlist' : 'Add to Wishlist' ?>
            </button>
        </div>
    </div>

    <!-- REVIEWS -->
    <div class="reviews-section" id="reviews">
        <div class="section-header">
            <h2 class="section-title">Customer Reviews</h2>
            <span class="section-sub"><?= count($reviews) ?> review<?= count($reviews) !== 1 ? 's' : '' ?></span>
        </div>

        <?php if ($review_error): ?><div class="alert alert-error"><?= sanitize($review_error) ?></div><?php endif; ?>
        <?php if ($review_success): ?><div class="alert alert-success"><?= sanitize($review_success) ?></div><?php endif; ?>

        <?php if (empty($reviews)): ?>
        <div class="empty-state" style="padding:40px">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <h3>No reviews yet</h3>
            <p>Be the first to review this product!</p>
        </div>
        <?php else: ?>
        <?php foreach ($reviews as $r): ?>
        <div class="review-card">
            <div class="review-header">
                <div class="reviewer-avatar"><?= strtoupper(substr($r['reviewer'] ?? 'U', 0, 1)) ?></div>
                <div class="review-meta">
                    <div class="reviewer-name"><?= sanitize($r['reviewer'] ?? 'Anonymous') ?></div>
                    <div style="display:flex;align-items:center;gap:8px">
                        <span class="stars" style="font-size:14px"><?= renderStars($r['rating']) ?></span>
                        <span class="review-date"><?= date('M j, Y', strtotime($r['created_at'])) ?></span>
                    </div>
                </div>
            </div>
            <div class="review-title"><?= sanitize($r['title']) ?></div>
            <div class="review-body"><?= nl2br(sanitize($r['body'])) ?></div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>

        <!-- Write Review Form -->
        <?php if ($user): ?>
        <div class="review-form">
            <h4>Write a Review</h4>
            <form method="POST">
                <div style="margin-bottom:16px">
                    <label class="form-label" style="display:block;margin-bottom:8px">Your Rating</label>
                    <div class="star-select" style="flex-direction:row-reverse;display:flex">
                        <?php for ($s = 5; $s >= 1; $s--): ?>
                        <input type="radio" name="rating" id="star<?= $s ?>" value="<?= $s ?>">
                        <label for="star<?= $s ?>" style="font-size:30px;cursor:pointer;color:#ddd;transition:color .15s">★</label>
                        <?php endfor; ?>
                    </div>
                </div>
                <div class="form-group full" style="margin-bottom:14px">
                    <label class="form-label">Review Title</label>
                    <input type="text" name="title" class="form-input" placeholder="Summarize your experience" required>
                </div>
                <div class="form-group full" style="margin-bottom:20px">
                    <label class="form-label">Your Review</label>
                    <textarea name="body" class="form-input" rows="4" placeholder="What did you like or dislike?" required style="resize:vertical"></textarea>
                </div>
                <button type="submit" name="submit_review" class="btn btn-primary">Submit Review</button>
            </form>
        </div>
        <?php else: ?>
        <div class="review-form" style="text-align:center">
            <p style="margin-bottom:16px;color:var(--gray-mid)">Sign in to write a review</p>
            <a href="login.php?next=product.php?id=<?= $id ?>" class="btn btn-primary">Sign In</a>
        </div>
        <?php endif; ?>
    </div>

    <!-- Related Products -->
    <?php if (!empty($related)): ?>
    <div style="margin-top:60px">
        <div class="section-header"><h2 class="section-title">You May Also Like</h2></div>
        <div class="product-grid">
            <?php foreach ($related as $p):
                $d2 = discount($p['price'], $p['original_price']);
            ?>
            <div class="product-card" onclick="location.href='product.php?id=<?= $p['id'] ?>'">
                <div class="product-img-wrap">
                    <img src="<?= sanitize($p['image_url']) ?>" alt="<?= sanitize($p['name']) ?>" loading="lazy">
                </div>
                <div class="product-info">
                    <div class="product-name"><?= sanitize($p['name']) ?></div>
                    <div class="product-price">
                        <span class="price-now">$<?= number_format($p['price'], 2) ?></span>
                        <?php if ($d2 > 0): ?><span class="price-was">$<?= number_format($p['original_price'], 2) ?></span><?php endif; ?>
                    </div>
                    <button class="add-cart-btn" data-id="<?= $p['id'] ?>" data-name="<?= sanitize($p['name']) ?>">Add to Cart</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.star-select { flex-direction: row-reverse; }
.star-select input:checked ~ label,
.star-select label:hover,
.star-select label:hover ~ label { color: #F0A500 !important; }
</style>

<?php include 'includes/footer.php'; ?>