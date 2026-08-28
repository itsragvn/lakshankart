/**
 * Lakshan Kart - Shop Dynamic AJAX Filter Engine
 */

document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    const shopGridContainer = document.getElementById('shopProductGrid');
    const shopFilterForm = document.getElementById('shopFilterForm');
    const sortSelect = document.getElementById('shopSortSelect');
    const priceRangeInput = document.getElementById('priceRangeSlider');
    const priceDisplay = document.getElementById('priceRangeDisplay');
    const baseUrl = document.querySelector('meta[name="base-url"]')?.getAttribute('content') || './';

    if (!shopGridContainer) return;

    // Price Slider display update
    if (priceRangeInput && priceDisplay) {
        priceRangeInput.addEventListener('input', function() {
            priceDisplay.textContent = '₹ ' + parseInt(this.value, 10).toLocaleString('en-IN');
        });
        priceRangeInput.addEventListener('change', function() {
            triggerFilter(1);
        });
    }

    // Sort select change
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            triggerFilter(1);
        });
    }

    // Checkboxes / Radio filters
    if (shopFilterForm) {
        shopFilterForm.addEventListener('change', function(e) {
            if (e.target.type === 'checkbox' || e.target.type === 'radio') {
                triggerFilter(1);
            }
        });

        shopFilterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            triggerFilter(1);
        });
    }

    // Handle Pagination clicks via delegation
    document.addEventListener('click', function(e) {
        const pageLink = e.target.closest('.shop-page-link');
        if (pageLink) {
            e.preventDefault();
            const page = pageLink.dataset.page;
            if (page) {
                triggerFilter(page);
                window.scrollTo({ top: shopGridContainer.offsetTop - 120, behavior: 'smooth' });
            }
        }
    });

    // Reset Filters button
    const resetBtn = document.getElementById('btnResetFilters');
    if (resetBtn && shopFilterForm) {
        resetBtn.addEventListener('click', function(e) {
            e.preventDefault();
            shopFilterForm.reset();
            if (priceRangeInput && priceDisplay) {
                priceRangeInput.value = priceRangeInput.max;
                priceDisplay.textContent = '₹ ' + parseInt(priceRangeInput.max, 10).toLocaleString('en-IN');
            }
            if (sortSelect) sortSelect.value = 'newest';
            triggerFilter(1);
        });
    }

    // Filter trigger function
    function triggerFilter(page = 1) {
        const formData = new FormData(shopFilterForm || undefined);
        const params = new URLSearchParams();

        if (shopFilterForm) {
            for (const [key, value] of formData.entries()) {
                params.append(key, value);
            }
        }

        if (sortSelect) {
            params.set('sort', sortSelect.value);
        }

        if (priceRangeInput) {
            params.set('max_price', priceRangeInput.value);
        }

        // Get active search query from URL if present
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('search')) {
            params.set('search', urlParams.get('search'));
        }
        if (urlParams.get('category') && !params.has('category[]')) {
            params.append('category[]', urlParams.get('category'));
        }

        params.set('page', page);
        params.set('ajax', '1');

        shopGridContainer.innerHTML = `
            <div class="col-12 text-center py-5">
                <div class="spinner-border text-danger" role="status">
                    <span class="visually-hidden">Loading products...</span>
                </div>
                <div class="mt-2 text-muted small">Filtering products...</div>
            </div>
        `;

        fetch(`${baseUrl}ajax/filter.php?` + params.toString())
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    shopGridContainer.innerHTML = data.html;
                    const countEl = document.getElementById('shopResultCount');
                    if (countEl) {
                        countEl.textContent = `${data.total_results} Products Found`;
                    }
                    // Update URL without refresh
                    params.delete('ajax');
                    const newUrl = window.location.pathname + '?' + params.toString();
                    window.history.replaceState({}, '', newUrl);
                } else {
                    shopGridContainer.innerHTML = `<div class="col-12 alert alert-warning">${data.message || 'No products found.'}</div>`;
                }
            })
            .catch(() => {
                shopGridContainer.innerHTML = `<div class="col-12 alert alert-danger">Error loading products. Please try again.</div>`;
            });
    }
});
