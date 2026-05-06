// =============================================
// WAYFAIR — MAIN JAVASCRIPT (FULLY FIXED)
// =============================================

// ---- GET ROOT BASE URL ----
const _BASE = (() => {
    const scripts = document.querySelectorAll('script[src]');
    for (const s of scripts) {
        if (s.src.includes('js/Main.js')) {
            return s.src.replace(/js\/Main\.js(\?.*)?$/, '');
        }
    }
    return location.origin + '/';
})();

function rootUrl(file) { return _BASE + file; }

document.addEventListener('DOMContentLoaded', () => {
    initCartButtons();
    initWishlistButtons();
    initStarRating();
    syncCartBadgeFromStorage();
});

// =============================================
// LOCAL STORAGE CART HELPERS
// =============================================
function lsGetCart() {
    try { return JSON.parse(localStorage.getItem('wf_cart') || '[]'); }
    catch { return []; }
}

function lsSaveCart(cart) {
    localStorage.setItem('wf_cart', JSON.stringify(cart));
}

function lsAddItem(id, name, price, image, qty = 1) {
    const cart = lsGetCart();
    const existing = cart.find(i => i.id == id);
    if (existing) {
        existing.qty += qty;
    } else {
        cart.push({ id, name, price: parseFloat(price), image, qty });
    }
    lsSaveCart(cart);
    return cart.reduce((sum, i) => sum + i.qty, 0);
}

function lsUpdateItem(id, qty) {
    let cart = lsGetCart();
    if (qty <= 0) {
        cart = cart.filter(i => i.id != id);
    } else {
        const item = cart.find(i => i.id == id);
        if (item) item.qty = qty;
    }
    lsSaveCart(cart);
    return cart.reduce((sum, i) => sum + i.qty, 0);
}

function lsRemoveItem(id) {
    const cart = lsGetCart().filter(i => i.id != id);
    lsSaveCart(cart);
    return cart.reduce((sum, i) => sum + i.qty, 0);
}

function lsCartCount() {
    return lsGetCart().reduce((sum, i) => sum + i.qty, 0);
}

function syncCartBadgeFromStorage() {
    updateCartBadge(lsCartCount());
}

// =============================================
// TOAST
// =============================================
let _toastTimer;
function showToast(msg, type = 'success') {
    const toast = document.getElementById('site-toast');
    if (!toast) return;
    toast.className = `toast ${type}`;
    toast.innerHTML = `<span class="toast-icon">${type==='success'?'✓':type==='error'?'✕':'ℹ'}</span><span>${msg}</span>`;
    clearTimeout(_toastTimer);
    toast.classList.add('show');
    _toastTimer = setTimeout(() => toast.classList.remove('show'), 3400);
}

// =============================================
// AJAX HELPER
// =============================================
async function postAjax(url, data) {
    const fd = new FormData();
    for (const [k, v] of Object.entries(data)) fd.append(k, v);
    const res = await fetch(rootUrl(url), {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd
    });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return res.json();
}

// =============================================
// CART BADGE
// =============================================
function updateCartBadge(count) {
    const badge = document.getElementById('cart-badge');
    if (!badge) return;
    badge.textContent = count;
    badge.style.display = count > 0 ? 'flex' : 'none';
}

// =============================================
// ADD TO CART
// =============================================
function initCartButtons() {
    document.querySelectorAll('.add-cart-btn').forEach(btn => {
        btn.addEventListener('click', async e => {
            e.preventDefault(); e.stopPropagation();

            const id    = btn.dataset.id;
            const name  = btn.dataset.name || 'Item';
            const price = parseFloat(btn.dataset.price || 0);
            const image = btn.dataset.image || '';
            const qtyEl = document.getElementById(`detail-qty-${id}`);
            const qty   = parseInt(qtyEl?.textContent || '1');
            const orig  = btn.textContent;

            btn.textContent = 'Adding…'; btn.disabled = true;

            try {
                const d = await postAjax('cart_action.php', { action: 'add', product_id: id, qty });

                if (d.success) {
                    // Save to localStorage so checkout can read it
                    const newCount = lsAddItem(id, name, price, image, qty);
                    updateCartBadge(newCount);
                    showToast(`${name} added to cart!`, 'success');
                    btn.textContent = '✓ Added!';
                    setTimeout(() => { btn.textContent = orig; btn.disabled = false; }, 2200);
                } else {
                    showToast(d.error || 'Could not add item', 'error');
                    btn.textContent = orig; btn.disabled = false;
                }
            } catch (err) {
                console.error('Cart error:', err);
                showToast('Network error. Please try again.', 'error');
                btn.textContent = orig; btn.disabled = false;
            }
        });
    });
}

// =============================================
// WISHLIST
// =============================================
function initWishlistButtons() {
    document.querySelectorAll('.wishlist-btn').forEach(btn => {
        btn.addEventListener('click', async e => {
            e.preventDefault(); e.stopPropagation();
            const id = btn.dataset.id;
            if (!id) return;
            try {
                const d = await postAjax('wishlist_action.php', { action: 'toggle', product_id: id });
                if (d.redirect) { window.location.href = d.redirect; return; }
                if (d.success) {
                    const path = btn.querySelector('path');
                    if (d.status === 'added') {
                        btn.classList.add('active');
                        if (path) path.setAttribute('fill', '#E74C6B');
                        showToast('Saved to wishlist ♥', 'success');
                    } else {
                        btn.classList.remove('active');
                        if (path) path.setAttribute('fill', 'none');
                        showToast('Removed from wishlist', 'success');
                    }
                } else {
                    showToast(d.error || 'Could not update wishlist', 'error');
                }
            } catch (err) {
                console.error('Wishlist error:', err);
                showToast('Could not update wishlist. Please try again.', 'error');
            }
        });
    });
}

// =============================================
// CART QTY UPDATE (Cart page)
// =============================================
async function cartUpdateQty(pid, delta) {
    const el = document.getElementById('qty-' + pid);
    if (!el) return;
    let q = parseInt(el.textContent) + delta;
    if (q < 1) q = 1;
    el.textContent = q;

    try {
        const d = await postAjax('cart_action.php', { action: 'update', product_id: pid, qty: q });
        if (d.success) {
            const newCount = lsUpdateItem(pid, q);
            updateCartBadge(newCount);
            const rowTotal = document.getElementById('row-total-' + pid);
            if (rowTotal) rowTotal.textContent = '$' + d.item_total;
            document.querySelectorAll('[data-summary]').forEach(el2 => {
                if (el2.dataset.summary === 'subtotal') el2.textContent = '$' + d.subtotal;
                if (el2.dataset.summary === 'total')    el2.textContent = '$' + d.total;
                if (el2.dataset.summary === 'tax')      el2.textContent = '$' + d.tax;
                if (el2.dataset.summary === 'shipping') {
                    el2.innerHTML = d.shipping === '0.00'
                        ? '<strong style="color:var(--success)">FREE</strong>'
                        : '$' + d.shipping;
                }
            });
        }
    } catch (err) { console.error('Update qty error:', err); }
}

// =============================================
// CART REMOVE (Cart page)
// =============================================
async function cartRemoveItem(pid, name) {
    if (!confirm(`Remove "${name}" from cart?`)) return;
    try {
        const d = await postAjax('cart_action.php', { action: 'remove', product_id: pid });
        if (d.success) {
            const newCount = lsRemoveItem(pid);
            updateCartBadge(newCount);
            const row = document.getElementById('cart-row-' + pid);
            if (row) {
                row.style.transition = 'opacity .25s, transform .25s';
                row.style.opacity = '0';
                row.style.transform = 'translateX(30px)';
                setTimeout(() => { row.remove(); if (d.count === 0) location.reload(); }, 280);
            }
        }
    } catch (err) { console.error('Remove error:', err); }
}

// =============================================
// DETAIL PAGE QTY
// =============================================
function detailQty(id, delta) {
    const el = document.getElementById('detail-qty-' + id);
    if (!el) return;
    let q = parseInt(el.textContent) + delta;
    if (q < 1) q = 1;
    el.textContent = q;
}

// =============================================
// STAR RATING
// =============================================
function initStarRating() {
    const labels = document.querySelectorAll('.star-select label');
    labels.forEach((label, i) => {
        label.addEventListener('mouseover', () => {
            labels.forEach((l, j) => l.style.color = j >= (labels.length - 1 - i) ? '#F0A500' : '#ddd');
        });
        label.addEventListener('mouseout', () => labels.forEach(l => l.style.color = ''));
    });
}

// =============================================
// NEWSLETTER
// =============================================
function subscribeNewsletter(e) {
    e.preventDefault();
    showToast("You're subscribed! 🎉", 'success');
    e.target.reset();
    return false;
}