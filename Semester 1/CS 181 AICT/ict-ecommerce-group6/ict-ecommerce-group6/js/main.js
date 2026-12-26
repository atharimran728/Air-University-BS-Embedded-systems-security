/**
 * PARFUMANTO Main UI Script (js/main.js)
 * Handles:
 *  - Fixed header shadow on scroll (height never changes, so the bar does not jitter)
 *  - IntersectionObserver scroll reveals with smooth stagger
 *  - Hero image slider (slow fade, dots, auto-advance)
 *  - Search overlay with live DB suggestions
 *  - Mobile slide-in navigation drawer
 *  - Wishlist heart toggle via API
 *  - Product page gallery crossfade, size selector & accordion
 *  - Newsletter AJAX form submission
 */

document.addEventListener('DOMContentLoaded', function () {
    var baseUrl = document.body.getAttribute('data-base-url') || '';

    // --------------------------------------------------------------
    // 1. Toast Notification Helper
    // --------------------------------------------------------------
    window.showToast = function (message) {
        var container = document.getElementById('toastContainer');
        if (!container) return;
        var toast = document.createElement('div');
        toast.className = 'toast-message';
        toast.textContent = message;
        container.appendChild(toast);
        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.35s ease';
            setTimeout(function () { toast.remove(); }, 350);
        }, 3200);
    };

    // Close server flash banner
    document.querySelectorAll('.flash-close').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var banner = btn.closest('.flash-banner');
            if (banner) banner.remove();
        });
    });

    // --------------------------------------------------------------
    // 2. Fixed header shadow
    // The bar stays visible and keeps a constant height. Only the shadow
    // class changes, and only when the scroll threshold is actually crossed.
    // --------------------------------------------------------------
    var siteHeader = document.getElementById('siteHeader');
    var headerScrolled = false;
    var headerTicking = false;

    function syncHeaderOffset() {
        if (!siteHeader) return;
        document.documentElement.style.setProperty('--header-h', siteHeader.offsetHeight + 'px');
    }

    function updateHeaderState() {
        headerTicking = false;
        if (!siteHeader) return;
        var next = window.scrollY > 20;
        if (next !== headerScrolled) {
            headerScrolled = next;
            siteHeader.classList.toggle('is-scrolled', next);
        }
    }

    window.addEventListener('scroll', function () {
        if (!headerTicking) {
            headerTicking = true;
            window.requestAnimationFrame(updateHeaderState);
        }
    }, { passive: true });

    syncHeaderOffset();
    updateHeaderState();
    window.addEventListener('resize', syncHeaderOffset);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(syncHeaderOffset);
    }

    // --------------------------------------------------------------
    // 3. Scroll Reveal Observer (Subtle Staggered Animations)
    // --------------------------------------------------------------
    var revealEls = document.querySelectorAll('[data-reveal]');
    if ('IntersectionObserver' in window && revealEls.length > 0) {
        var revealObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    var delay = entry.target.getAttribute('data-delay') || '0';
                    entry.target.style.transitionDelay = delay + 'ms';
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.03, rootMargin: '0px 0px 80px 0px' });

        revealEls.forEach(function (el) {
            revealObserver.observe(el);
        });
    } else {
        revealEls.forEach(function (el) {
            el.classList.add('is-visible');
        });
    }

    // --------------------------------------------------------------
    // 4. Home Hero Image Slider (Slow Crossfade)
    // --------------------------------------------------------------
    var slides = document.querySelectorAll('.hero-slide');
    var dots   = document.querySelectorAll('.hero-dot');
    if (slides.length > 1) {
        var currentSlide = 0;
        var sliderTimer = null;

        function goToSlide(index) {
            slides.forEach(function (s) {
                s.classList.remove('is-active');
                s.setAttribute('aria-hidden', 'true');
            });
            dots.forEach(function (d) {
                d.classList.remove('is-active');
                d.setAttribute('aria-pressed', 'false');
            });
            currentSlide = (index + slides.length) % slides.length;
            slides[currentSlide].classList.add('is-active');
            slides[currentSlide].setAttribute('aria-hidden', 'false');
            if (dots[currentSlide]) {
                dots[currentSlide].classList.add('is-active');
                dots[currentSlide].setAttribute('aria-pressed', 'true');
            }
        }

        function startSlider() {
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            sliderTimer = setInterval(function () {
                goToSlide(currentSlide + 1);
            }, 5500);
        }

        dots.forEach(function (dot, idx) {
            dot.addEventListener('click', function () {
                clearInterval(sliderTimer);
                goToSlide(idx);
                startSlider();
            });
        });

        startSlider();
    }

    // --------------------------------------------------------------
    // 5. Search Overlay & Live Suggestions
    // --------------------------------------------------------------
    var openSearchBtn  = document.getElementById('openSearchBtn');
    var closeSearchBtn = document.getElementById('closeSearchBtn');
    var searchOverlay  = document.getElementById('searchOverlay');
    var searchInput    = document.getElementById('overlaySearchInput');
    var searchResults  = document.getElementById('overlaySearchResults');
    var searchTimer    = null;

    if (openSearchBtn && searchOverlay) {
        openSearchBtn.addEventListener('click', function () {
            searchOverlay.classList.add('is-open');
            searchOverlay.setAttribute('aria-hidden', 'false');
            setTimeout(function () { if (searchInput) searchInput.focus(); }, 150);
        });
    }

    if (closeSearchBtn && searchOverlay) {
        closeSearchBtn.addEventListener('click', function () {
            searchOverlay.classList.remove('is-open');
            searchOverlay.setAttribute('aria-hidden', 'true');
        });
    }

    if (searchInput && searchResults) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            var query = searchInput.value.trim();
            if (query.length < 2) {
                searchResults.innerHTML = '';
                return;
            }
            searchTimer = setTimeout(function () {
                fetch(baseUrl + '/api.php?action=search&q=' + encodeURIComponent(query))
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (!data.items || data.items.length === 0) {
                            searchResults.innerHTML = '<p style="color:var(--text-muted);font-size:0.85rem;">No fragrances matched your search.</p>';
                            return;
                        }
                        searchResults.innerHTML = data.items.map(function (item) {
                            return '<a class="search-suggestion-item" href="' + item.url + '">' +
                                   '  <img src="' + item.image_url + '" alt="' + item.name + '">' +
                                   '  <div class="search-suggestion-meta">' +
                                   '    <h4>' + item.name + '</h4>' +
                                   '    <span>' + item.brand + ' &middot; ' + item.price_formatted + '</span>' +
                                   '  </div>' +
                                   '</a>';
                        }).join('');
                    })
                    .catch(function () {});
            }, 220);
        });
    }

    // --------------------------------------------------------------
    // 6. Mobile Navigation Drawer
    // --------------------------------------------------------------
    var mobileMenuOpen  = document.getElementById('mobileMenuOpen');
    var mobileMenuClose = document.getElementById('mobileMenuClose');
    var mobileDrawer    = document.getElementById('mobileDrawer');
    var drawerBackdrop  = document.getElementById('drawerBackdrop');

    function closeAllDrawers() {
        if (mobileDrawer) {
            mobileDrawer.classList.remove('is-open');
            mobileDrawer.setAttribute('aria-hidden', 'true');
        }
        var cartDrawer = document.getElementById('cartDrawer');
        if (cartDrawer) {
            cartDrawer.classList.remove('is-open');
            cartDrawer.setAttribute('aria-hidden', 'true');
        }
        if (drawerBackdrop) drawerBackdrop.classList.remove('is-open');
    }

    window.closeAllDrawers = closeAllDrawers;

    if (mobileMenuOpen && mobileDrawer && drawerBackdrop) {
        mobileMenuOpen.addEventListener('click', function () {
            mobileDrawer.classList.add('is-open');
            mobileDrawer.setAttribute('aria-hidden', 'false');
            drawerBackdrop.classList.add('is-open');
        });
    }
    if (mobileMenuClose) mobileMenuClose.addEventListener('click', closeAllDrawers);
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeAllDrawers);

    // --------------------------------------------------------------
    // 7. Wishlist Heart Toggle
    // --------------------------------------------------------------
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('.wishlist-heart-btn');
        if (!btn) return;
        e.preventDefault();

        var productId = btn.getAttribute('data-product-id');
        var formData = new FormData();
        formData.append('action', 'wishlist_toggle');
        formData.append('product_id', productId);

        fetch(baseUrl + '/api.php', { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.auth_required) {
                    window.showToast(data.message);
                    setTimeout(function () {
                        window.location.href = baseUrl + '/login.php';
                    }, 900);
                    return;
                }
                if (data.success) {
                    btn.classList.toggle('is-wishlisted', !!data.wishlisted);
                    var wlCountEl = document.getElementById('headerWishlistCount');
                    if (wlCountEl) {
                        var currentWl = parseInt(wlCountEl.textContent || '0', 10) || 0;
                        wlCountEl.textContent = Math.max(0, currentWl + (data.wishlisted ? 1 : -1));
                    }
                    window.showToast(data.message);
                }
            })
            .catch(function () {
                window.showToast('Unable to update wishlist right now.');
            });
    });

    // --------------------------------------------------------------
    // 8. Product Details Gallery, Size Selector & Accordions
    // --------------------------------------------------------------
    var mainImg = document.getElementById('productMainImg');
    document.querySelectorAll('.gallery-thumb').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            document.querySelectorAll('.gallery-thumb').forEach(function (t) { t.classList.remove('is-active'); });
            thumb.classList.add('is-active');
            var newSrc = thumb.getAttribute('data-src');
            if (mainImg && newSrc) {
                mainImg.style.opacity = '0.2';
                setTimeout(function () {
                    mainImg.src = newSrc;
                    mainImg.style.opacity = '1';
                }, 180);
            }
        });
    });

    var detailPrice = document.getElementById('productDetailPrice');
    var detailAddBtn = document.getElementById('detailAddToCartBtn');
    document.querySelectorAll('.size-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.size-btn').forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            var size  = btn.getAttribute('data-size');
            var price = btn.getAttribute('data-price');
            if (detailPrice && price) detailPrice.textContent = '$' + parseFloat(price).toFixed(2);
            if (detailAddBtn && size) detailAddBtn.setAttribute('data-size', size);
        });
    });

    document.querySelectorAll('.accordion-trigger').forEach(function (trigger) {
        trigger.addEventListener('click', function () {
            var item = trigger.closest('.accordion-item');
            if (!item) return;
            item.classList.toggle('is-open');
            var symbol = trigger.querySelector('.acc-symbol');
            if (symbol) symbol.textContent = item.classList.contains('is-open') ? '−' : '+';
        });
    });

    // Review Interactive Star Picker
    var starBtns = document.querySelectorAll('.star-picker-btn');
    var ratingInput = document.getElementById('reviewRatingInput');
    if (starBtns.length > 0 && ratingInput) {
        function paintStars(val) {
            starBtns.forEach(function (b) {
                var starVal = parseInt(b.getAttribute('data-value'), 10);
                b.classList.toggle('is-lit', starVal <= val);
            });
        }
        paintStars(parseInt(ratingInput.value || '5', 10));
        starBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var val = parseInt(btn.getAttribute('data-value'), 10);
                ratingInput.value = val;
                paintStars(val);
            });
        });
    }

    // --------------------------------------------------------------
    // 9. Newsletter AJAX Subscription
    // --------------------------------------------------------------
    var newsletterForm = document.getElementById('newsletterForm');
    var newsletterMsg  = document.getElementById('newsletterMessage');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var emailInput = newsletterForm.querySelector('input[type="email"]');
            var email = emailInput ? emailInput.value.trim() : '';
            if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                if (newsletterMsg) {
                    newsletterMsg.textContent = 'Please enter a valid email address.';
                    newsletterMsg.style.color = '#8f1d2c';
                }
                return;
            }
            var fd = new FormData();
            fd.append('action', 'newsletter_subscribe');
            fd.append('email', email);

            fetch(baseUrl + '/api.php', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (newsletterMsg) {
                        newsletterMsg.textContent = data.message;
                        newsletterMsg.style.color = data.success ? '#294534' : '#8f1d2c';
                    }
                    if (data.success && emailInput) emailInput.value = '';
                })
                .catch(function () {
                    if (newsletterMsg) newsletterMsg.textContent = 'Subscription failed. Please try again.';
                });
        });
    }
});
