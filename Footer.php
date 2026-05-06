<footer class="site-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <div class="footer-logo">
                <span class="logo-mark">S</span>
                <span class="logo-text">Sapad – Home & Living</span>
            </div>
            <p>Your home, your style. Millions of products, delivered to your door with free shipping over $49.</p>
            <div class="social-links">
                <a href="#" aria-label="Facebook"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/></svg></a>
                <a href="#" aria-label="Instagram"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg></a>
                <a href="#" aria-label="Pinterest"><svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="M12 0C5.373 0 0 5.373 0 12c0 5.084 3.163 9.426 7.627 11.174-.105-.949-.2-2.405.042-3.441.218-.937 1.407-5.965 1.407-5.965s-.359-.719-.359-1.782c0-1.668.967-2.914 2.171-2.914 1.023 0 1.518.769 1.518 1.69 0 1.029-.655 2.568-.994 3.995-.283 1.194.599 2.169 1.777 2.169 2.133 0 3.772-2.249 3.772-5.495 0-2.873-2.064-4.882-5.012-4.882-3.414 0-5.418 2.561-5.418 5.207 0 1.031.397 2.138.893 2.738.083.345l-.333 1.36c-.053.22-.174.267-.402.161-1.499-.698-2.436-2.889-2.436-4.649 0-3.785 2.75-7.262 7.929-7.262 4.163 0 7.398 2.967 7.398 6.931 0 4.136-2.607 7.464-6.227 7.464-1.216 0-2.359-.632-2.75-1.378l-.748 2.853c-.271 1.043-1.002 2.35-1.492 3.146C9.57 23.812 10.763 24 12 24c6.627 0 12-5.373 12-12S18.627 0 12 0z"/></svg></a>
            </div>
        </div>

        <div class="footer-links">
            <div class="footer-col">
                <h4>Shop</h4>
                <?php foreach (getCategories() as $cat): ?>
                <a href="index.php?cat=<?= urlencode($cat['slug']) ?>"><?= sanitize($cat['name']) ?></a>
                <?php endforeach; ?>
                <a href="index.php?sale=1">Sale</a>
            </div>
            <div class="footer-col">
                <h4>Customer Service</h4>
                <a href="#">Track My Order</a>
                <a href="#">Returns & Refunds</a>
                <a href="#">Shipping Info</a>
                <a href="#">FAQ</a>
                <a href="#">Contact Us</a>
            </div>
            <div class="footer-col">
                <h4>About</h4>
                <a href="#">Our Story</a>
                <a href="#">Careers</a>
                <a href="#">Press</a>
                <a href="#">Sustainability</a>
                <a href="#">Affiliate Program</a>
            </div>
        </div>

        <div class="footer-newsletter">
            <h4>Get Inspired</h4>
            <p>Subscribe for design ideas, exclusive deals, and early sale access.</p>
            <form class="newsletter-form" onsubmit="return subscribeNewsletter(event)">
                <input type="email" placeholder="Your email address" required>
                <button type="submit">Subscribe</button>
            </form>
            <div style="margin-top:20px">
                <div style="font-size:12px;margin-bottom:8px;opacity:.6;text-transform:uppercase;letter-spacing:1px">Secure Payments</div>
                <div class="payment-badges">
                    <span>VISA</span><span>MC</span><span>AMEX</span><span>PayPal</span>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p>&copy; <?= date('Y') ?> Sapad – Home & Living. All rights reserved. &nbsp;|&nbsp;
           <a href="#">Privacy Policy</a> &nbsp;|&nbsp; <a href="#">Terms of Use</a>
        </p>
    </div>
</footer>

<script src="<?= str_repeat('../', substr_count(basename($_SERVER['PHP_SELF']), '/')) ?>js/Main.js"></script>
</body>
</html>