/**
 * Lakshan Kart - Core Frontend JavaScript
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    // Base URL resolution
    const baseUrl = document.querySelector('meta[name="base-url"]')?.getAttribute('content') || './';

    // Toast notification utility
    window.showLakshanToast = function(message, type = 'success') {
        let container = document.getElementById('toastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'toastContainer';
            container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
            container.style.zIndex = '1090';
            document.body.appendChild(container);
        }

        const iconClass = type === 'success' ? 'bi-check-circle-fill text-success' : 'bi-exclamation-triangle-fill text-danger';
        const toastEl = document.createElement('div');
        toastEl.className = 'toast align-items-center shadow-lg border-0';
        toastEl.setAttribute('role', 'alert');
        toastEl.setAttribute('aria-live', 'assertive');
        toastEl.setAttribute('aria-atomic', 'true');

        toastEl.innerHTML = `
            <div class="d-flex p-2">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi ${iconClass} fs-5"></i>
                    <span class="fw-semibold text-dark">${message}</span>
                </div>
                <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        `;

        container.appendChild(toastEl);
        const bsToast = new bootstrap.Toast(toastEl, { delay: 3500 });
        bsToast.show();
        toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
    };

    // Update Header Counters
    window.updateHeaderBadges = function(cartCount, wishlistCount) {
        if (cartCount !== undefined) {
            document.querySelectorAll('.cart-badge-count').forEach(el => {
                el.textContent = cartCount;
                el.style.display = cartCount > 0 ? 'inline-block' : 'none';
            });
        }
        if (wishlistCount !== undefined) {
            document.querySelectorAll('.wishlist-badge-count').forEach(el => {
                el.textContent = wishlistCount;
                el.style.display = wishlistCount > 0 ? 'inline-block' : 'none';
            });
        }
    };

    // Live Search Autocomplete
    const searchInputs = document.querySelectorAll('.header-search-input');
    searchInputs.forEach(input => {
        const form = input.closest('form');
        let dropdown = form.querySelector('.search-results-dropdown');
        if (!dropdown) {
            dropdown = document.createElement('div');
            dropdown.className = 'search-results-dropdown shadow-lg';
            form.appendChild(dropdown);
        }

        let debounceTimer;
        input.addEventListener('input', function() {
            clearTimeout(debounceTimer);
            const query = this.value.trim();
            if (query.length < 2) {
                dropdown.style.display = 'none';
                dropdown.innerHTML = '';
                return;
            }

            debounceTimer = setTimeout(() => {
                fetch(`${baseUrl}ajax/search.php?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.success && data.results.length > 0) {
                            dropdown.innerHTML = data.results.map(item => `
                                <a href="${item.url}" class="search-result-item">
                                    <img src="${item.image}" alt="${item.name}" style="width: 42px; height: 42px; object-fit: cover; border-radius: 4px; margin-right: 12px;">
                                    <div class="flex-grow-1">
                                        <div class="fw-semibold text-dark small text-truncate" style="max-width: 320px;">${item.name}</div>
                                        <div class="text-muted" style="font-size: 0.75rem;">${item.category} &bull; <span class="text-danger fw-bold">${item.price_formatted}</span></div>
                                    </div>
                                </a>
                            `).join('') + `
                                <div class="p-2 text-center bg-light border-top">
                                    <a href="${baseUrl}shop.php?search=${encodeURIComponent(query)}" class="small fw-bold text-primary">View all results &rarr;</a>
                                </div>
                            `;
                            dropdown.style.display = 'block';
                        } else {
                            dropdown.innerHTML = `<div class="p-3 text-center text-muted small">No products found for "${query}"</div>`;
                            dropdown.style.display = 'block';
                        }
                    })
                    .catch(() => {
                        dropdown.style.display = 'none';
                    });
            }, 250);
        });

        // Close search dropdown on click outside
        document.addEventListener('click', function(e) {
            if (!form.contains(e.target)) {
                dropdown.style.display = 'none';
            }
        });
    });

    // Add To Cart Global Handler (AJAX)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-add-to-cart-ajax, .btn-add-cart');
        if (!btn) return;

        e.preventDefault();
        const productId = btn.dataset.productId;
        const variantId = btn.dataset.variantId || null;
        const quantity = btn.dataset.quantity || 1;
        const customData = btn.dataset.customData || null;

        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span> Adding...';

        const formData = new FormData();
        formData.append('action', 'add');
        formData.append('product_id', productId);
        if (variantId) formData.append('variant_id', variantId);
        formData.append('quantity', quantity);
        if (customData) formData.append('custom_data', customData);

        fetch(`${baseUrl}ajax/cart.php`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            if (data.success) {
                showLakshanToast(data.message || 'Product added to cart!');
                updateHeaderBadges(data.cart_count, undefined);
                reloadCartDrawer();
                // Open cart offcanvas
                const cartDrawerEl = document.getElementById('cartOffcanvas');
                if (cartDrawerEl && !btn.classList.contains('no-drawer')) {
                    const bsOffcanvas = bootstrap.Offcanvas.getOrCreateInstance(cartDrawerEl);
                    bsOffcanvas.show();
                }
            } else {
                showLakshanToast(data.message || 'Could not add to cart.', 'danger');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            showLakshanToast('Error communicating with server.', 'danger');
        });
    });

    // Wishlist Toggle Handler (AJAX)
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-wishlist-toggle, .btn-toggle-wishlist');
        if (!btn) return;

        e.preventDefault();
        const productId = btn.dataset.productId;

        const formData = new FormData();
        formData.append('action', 'toggle');
        formData.append('product_id', productId);

        fetch(`${baseUrl}ajax/wishlist.php`, {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showLakshanToast(data.message);
                updateHeaderBadges(undefined, data.wishlist_count);
                if (data.is_in_wishlist) {
                    btn.classList.add('active');
                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.className = 'bi bi-heart-fill';
                    }
                } else {
                    btn.classList.remove('active');
                    const icon = btn.querySelector('i');
                    if (icon) {
                        icon.className = 'bi bi-heart';
                    }
                }
            } else {
                showLakshanToast(data.message || 'Wishlist update failed.', 'danger');
            }
        })
        .catch(() => {
            showLakshanToast('Server error while updating wishlist.', 'danger');
        });
    });

    // Reload Cart Drawer Content
    window.reloadCartDrawer = function() {
        const drawerBody = document.getElementById('cartDrawerBody');
        if (!drawerBody) return;

        fetch(`${baseUrl}ajax/cart.php?action=get_drawer`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    drawerBody.innerHTML = data.html;
                    updateHeaderBadges(data.cart_count, undefined);
                }
            });
    };

    // Quick View Modal
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.btn-quick-view, .btn-quickview');
        if (!btn) return;

        e.preventDefault();
        const productId = btn.dataset.productId;
        const modalBody = document.getElementById('quickViewModalBody');
        const modalEl = document.getElementById('quickViewModal');

        if (!modalBody || !modalEl) return;

        modalBody.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-danger" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <div class="mt-2 text-muted small">Loading product details...</div>
            </div>
        `;

        const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
        bsModal.show();

        fetch(`${baseUrl}ajax/quickview.php?id=${productId}`)
            .then(res => res.text())
            .then(html => {
                modalBody.innerHTML = html;
            })
            .catch(() => {
                modalBody.innerHTML = '<div class="alert alert-danger m-3">Unable to load product quick view.</div>';
            });
    });

    // Gallery Thumbnail Switcher
    document.addEventListener('click', function(e) {
        const thumb = e.target.closest('.thumb-item');
        if (!thumb) return;

        const gallery = thumb.closest('.product-gallery-container');
        if (!gallery) return;

        const mainImg = gallery.querySelector('.product-gallery-main img');
        const fullSrc = thumb.dataset.fullImg || thumb.querySelector('img').src;

        if (mainImg) {
            mainImg.src = fullSrc;
        }

        gallery.querySelectorAll('.thumb-item').forEach(t => t.classList.remove('active'));
        thumb.classList.add('active');
    });

    // Quantity Increment / Decrement
    document.addEventListener('click', function(e) {
        const btn = e.target.closest('.qty-btn');
        if (!btn) return;

        const wrap = btn.closest('.quantity-control');
        const input = wrap ? wrap.querySelector('.qty-input') : null;
        if (!input) return;

        let val = parseInt(input.value, 10) || 1;
        const min = parseInt(input.min, 10) || 1;
        const max = parseInt(input.max, 10) || 99;

        if (btn.classList.contains('qty-plus')) {
            if (val < max) val++;
        } else if (btn.classList.contains('qty-minus')) {
            if (val > min) val--;
        }
        input.value = val;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Shop Catalog Dynamic AJAX Filtering
    const shopFilterForm = document.getElementById('shopFilterForm');
    const shopProductGrid = document.getElementById('shopProductGrid');
    const shopSortSelect = document.getElementById('shopSortSelect');
    const priceSlider = document.getElementById('priceRangeSlider');
    const priceDisplay = document.getElementById('priceRangeDisplay');
    const btnResetFilters = document.getElementById('btnResetFilters');

    if (shopFilterForm && shopProductGrid) {
        function runShopFilter(page = 1) {
            const formData = new FormData(shopFilterForm);
            const params = new URLSearchParams();

            for (const [key, val] of formData.entries()) {
                params.append(key, val);
            }

            if (shopSortSelect) {
                params.set('sort', shopSortSelect.value);
            }
            if (priceSlider) {
                params.set('max_price', priceSlider.value);
            }
            params.set('page', page);

            shopProductGrid.innerHTML = `
                <div class="col-12 text-center py-5">
                    <div class="spinner-border text-danger" role="status"></div>
                    <p class="text-muted small mt-2">Loading products...</p>
                </div>
            `;

            fetch(`${baseUrl}ajax/filter.php?${params.toString()}`)
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        shopProductGrid.innerHTML = data.html;
                        const resultCountEl = document.getElementById('shopResultCount');
                        if (resultCountEl && data.total_results !== undefined) {
                            resultCountEl.textContent = `${data.total_results} Products Found`;
                        }
                    }
                })
                .catch(() => {
                    shopProductGrid.innerHTML = '<div class="col-12 text-center py-5 text-danger">Error loading products. Please try again.</div>';
                });
        }

        shopFilterForm.addEventListener('change', function() {
            runShopFilter(1);
        });

        if (shopSortSelect) {
            shopSortSelect.addEventListener('change', function() {
                runShopFilter(1);
            });
        }

        if (priceSlider) {
            let priceTimer;
            priceSlider.addEventListener('input', function() {
                if (priceDisplay) {
                    priceDisplay.textContent = '₹ ' + parseInt(this.value, 10).toLocaleString('en-IN');
                }
                clearTimeout(priceTimer);
                priceTimer = setTimeout(() => {
                    runShopFilter(1);
                }, 300);
            });
        }

        if (btnResetFilters) {
            btnResetFilters.addEventListener('click', function() {
                shopFilterForm.reset();
                if (priceSlider) priceSlider.value = 3000;
                if (priceDisplay) priceDisplay.textContent = '₹ 3,000';
                if (shopSortSelect) shopSortSelect.value = 'newest';
                runShopFilter(1);
            });
        }

        // Pagination click handler
        document.addEventListener('click', function(e) {
            const pageLink = e.target.closest('.shop-page-link');
            if (pageLink && shopProductGrid.contains(pageLink.closest('#shopProductGrid') || document.body)) {
                e.preventDefault();
                const targetPage = parseInt(pageLink.dataset.page, 10) || 1;
                runShopFilter(targetPage);
                window.scrollTo({ top: shopProductGrid.offsetTop - 120, behavior: 'smooth' });
            }
        });
    }
});
