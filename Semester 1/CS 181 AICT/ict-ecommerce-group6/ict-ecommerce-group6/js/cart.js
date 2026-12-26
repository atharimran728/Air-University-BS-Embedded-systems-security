/**
 * PARFUMANTO Shopping Bag & Slide-Out Cart Drawer (js/cart.js)
 * Manages Add to Cart, drawer open/close, quantity updates, item removal,
 * and saving the bag through the local PHP file api.php
 * (same website only — no internet product download).
 */

document.addEventListener('DOMContentLoaded', function () {
    var baseUrl = document.body.getAttribute('data-base-url') || '';

    var cartDrawer       = document.getElementById('cartDrawer');
    var drawerBackdrop   = document.getElementById('drawerBackdrop');
    var openCartBtn      = document.getElementById('openCartBtn');
    var mobileCartBtn    = document.getElementById('mobileCartBtn');
    var closeCartBtn     = document.getElementById('closeCartBtn');
    var cartDrawerBody   = document.getElementById('cartDrawerBody');
    var cartDrawerFooter = document.getElementById('cartDrawerFooter');
    var cartSubtotalEl   = document.getElementById('cartDrawerSubtotal');
    var shippingNoteEl   = document.getElementById('cartShippingNote');
    var headerCountEl    = document.getElementById('headerCartCount');
    var mobileCountEl    = document.getElementById('mobileCartCount');

    function openCartDrawer() {
        if (!cartDrawer || !drawerBackdrop) return;
        cartDrawer.classList.add('is-open');
        cartDrawer.setAttribute('aria-hidden', 'false');
        drawerBackdrop.classList.add('is-open');
    }

    if (openCartBtn) openCartBtn.addEventListener('click', openCartDrawer);
    if (mobileCartBtn) mobileCartBtn.addEventListener('click', openCartDrawer);
    if (closeCartBtn) {
        closeCartBtn.addEventListener('click', function () {
            if (window.closeAllDrawers) window.closeAllDrawers();
        });
    }

    /**
     * Render cart items inside the slide-out drawer and update header counts.
     */
    function renderCart(items) {
        var totalCount = 0;
        var subtotal   = 0;

        (items || []).forEach(function (item) {
            totalCount += parseInt(item.quantity, 10) || 0;
            subtotal   += (parseFloat(item.price) || 0) * (parseInt(item.quantity, 10) || 0);
        });

        if (headerCountEl) headerCountEl.textContent = totalCount;
        if (mobileCountEl) mobileCountEl.textContent = totalCount;
        if (cartSubtotalEl) cartSubtotalEl.textContent = '$' + subtotal.toFixed(2);

        if (shippingNoteEl) {
            if (subtotal >= 50) {
                shippingNoteEl.textContent = 'You have unlocked complimentary shipping.';
            } else {
                var remaining = (50 - subtotal).toFixed(2);
                shippingNoteEl.textContent = 'Add $' + remaining + ' more for complimentary shipping.';
            }
        }

        if (!cartDrawerBody) return;

        if (!items || items.length === 0) {
            cartDrawerBody.innerHTML =
                '<div class="cart-empty-state">' +
                '  <p>Your bag is currently empty.</p>' +
                '  <a href="' + baseUrl + '/shop.php" class="btn btn-outline">EXPLORE COLLECTION</a>' +
                '</div>';
            if (cartDrawerFooter) cartDrawerFooter.style.display = 'none';
            return;
        }

        if (cartDrawerFooter) cartDrawerFooter.style.display = 'block';

        cartDrawerBody.innerHTML = items.map(function (item) {
            var lineTotal = ((parseFloat(item.price) || 0) * (parseInt(item.quantity, 10) || 1)).toFixed(2);
            return '<div class="cart-drawer-item" data-key="' + item.key + '">' +
                   '  <img src="' + item.image_url + '" alt="' + item.name + '">' +
                   '  <div>' +
                   '    <h4 class="cart-item-title">' + item.name + '</h4>' +
                   '    <div class="cart-item-meta">' + item.brand + ' &middot; ' + item.size + '</div>' +
                   '    <div class="cart-item-controls">' +
                   '      <div class="qty-stepper">' +
                   '        <button type="button" class="drawer-qty-dec" data-key="' + item.key + '" data-qty="' + (item.quantity - 1) + '" aria-label="Decrease quantity">&minus;</button>' +
                   '        <span>' + item.quantity + '</span>' +
                   '        <button type="button" class="drawer-qty-inc" data-key="' + item.key + '" data-qty="' + (item.quantity + 1) + '" aria-label="Increase quantity">+</button>' +
                   '      </div>' +
                   '      <strong>$' + lineTotal + '</strong>' +
                   '      <button type="button" class="cart-remove-btn" data-key="' + item.key + '">Remove</button>' +
                   '    </div>' +
                   '  </div>' +
                   '</div>';
        }).join('');
    }

    /**
     * Load initial cart from PHP session so drawer stays synchronized across pages.
     */
    function fetchCart() {
        fetch(baseUrl + '/api.php?action=cart_get')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.success) renderCart(data.cart);
            })
            .catch(function () {});
    }

    fetchCart();

    /**
     * Handle clicking any "ADD TO CART" button across Home, Shop, Wishlist, or Product pages.
     */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.add-to-cart-btn');
        if (!btn) return;
        e.preventDefault();

        var productId = btn.getAttribute('data-product-id');
        var size      = btn.getAttribute('data-size') || '50ml';
        var qtyInput  = document.getElementById('detailQtyInput');
        var quantity  = qtyInput && btn.id === 'detailAddToCartBtn' ? parseInt(qtyInput.value || '1', 10) : 1;

        var fd = new FormData();
        fd.append('action', 'cart_add');
        fd.append('product_id', productId);
        fd.append('size', size);
        fd.append('quantity', quantity);

        var originalText = btn.textContent;

        fetch(baseUrl + '/api.php', { method: 'POST', body: fd })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data.success) {
                    if (window.showToast) window.showToast(data.message || 'Unable to add item.');
                    return;
                }

                // Button feedback: briefly display "Added ✓"
                btn.classList.add('is-added');
                btn.textContent = 'ADDED \u2713';
                setTimeout(function () {
                    btn.classList.remove('is-added');
                    btn.textContent = originalText;
                }, 1400);

                // Pulse cart icon in announcement bar
                if (openCartBtn) {
                    openCartBtn.classList.remove('pulse');
                    void openCartBtn.offsetWidth;
                    openCartBtn.classList.add('pulse');
                }

                renderCart(data.cart);
                openCartDrawer();
            })
            .catch(function () {
                if (window.showToast) window.showToast('Could not connect to shopping bag.');
            });
    });

    /**
     * Handle quantity +/- and remove buttons inside the slide-out cart drawer.
     */
    if (cartDrawerBody) {
        cartDrawerBody.addEventListener('click', function (e) {
            var decBtn = e.target.closest('.drawer-qty-dec');
            var incBtn = e.target.closest('.drawer-qty-inc');
            var remBtn = e.target.closest('.cart-remove-btn');

            if (decBtn || incBtn) {
                var target = decBtn || incBtn;
                var key = target.getAttribute('data-key');
                var qty = parseInt(target.getAttribute('data-qty'), 10);

                var fd = new FormData();
                fd.append('action', 'cart_update');
                fd.append('key', key);
                fd.append('quantity', qty);

                fetch(baseUrl + '/api.php', { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) renderCart(data.cart);
                    });
            }

            if (remBtn) {
                var rKey = remBtn.getAttribute('data-key');
                var row  = remBtn.closest('.cart-drawer-item');
                if (row) row.classList.add('is-removing');

                setTimeout(function () {
                    var fd = new FormData();
                    fd.append('action', 'cart_remove');
                    fd.append('key', rKey);

                    fetch(baseUrl + '/api.php', { method: 'POST', body: fd })
                        .then(function (r) { return r.json(); })
                        .then(function (data) {
                            if (data.success) renderCart(data.cart);
                        });
                }, 260);
            }
        });
    }
});
