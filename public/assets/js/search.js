/**
 * GateMart live search & filtering (Fetch API enhancement).
 * Re-renders the product grid as the shopper types or changes filters,
 * without a full page reload. Falls back to normal form submission if
 * fetch fails.
 */
(function () {
    'use strict';

    const form = document.getElementById('filter-form');
    const grid = document.getElementById('product-grid');
    const count = document.getElementById('result-count');
    if (!form || !grid) return;

    let debounceTimer = null;
    let currentPage = 1;

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function cardHtml(item) {
        const stockBadge = item.stock_qty === 0
            ? '<span class="badge text-bg-secondary">Out of stock</span>'
            : (item.stock_qty <= 5
                ? '<span class="badge text-bg-warning">Only ' + item.stock_qty + ' left</span>'
                : '');
        const image = item.image
            ? '<img src="' + escapeHtml(item.image) + '" class="card-img-top" alt="' + escapeHtml(item.name) + '">'
            : '<div class="card-img-top d-flex align-items-center justify-content-center bg-success-subtle" style="height:180px;">'
              + '<i class="bi bi-basket2 display-4 text-success"></i></div>';

        return '<div class="col-sm-6 col-md-4">'
            + '<div class="card product-card h-100 shadow-sm">' + image
            + '<div class="card-body d-flex flex-column">'
            + '<h3 class="h6 card-title mb-1"><a class="text-decoration-none text-body stretched-link" href="'
            + escapeHtml(item.url) + '">' + escapeHtml(item.name) + '</a></h3>'
            + '<p class="text-muted small mb-2">' + escapeHtml(item.category_name) + '</p>'
            + '<div class="mt-auto d-flex justify-content-between align-items-center">'
            + '<span class="fw-bold">$' + Number(item.price).toFixed(2) + '</span>' + stockBadge
            + '</div></div></div></div>';
    }

    function emptyStateHtml() {
        return '<div class="col-12"><div class="text-center py-5 text-muted">'
            + '<i class="bi bi-basket display-3"></i>'
            + '<p class="lead mt-3">No products match those filters.</p>'
            + '</div></div>';
    }

    function paginationHtml(pages, page) {
        if (pages <= 1) return '';
        let html = '';
        for (let p = 1; p <= pages; p++) {
            html += '<li class="page-item ' + (p === page ? 'active' : '') + '">'
                + '<a class="page-link" href="#" data-page="' + p + '">' + p + '</a></li>';
        }
        return html;
    }

    async function refresh(page) {
        currentPage = page || 1;
        const params = new URLSearchParams(new FormData(form));
        params.set('page', String(currentPage));

        try {
            const response = await fetch('/api/products?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            if (!response.ok) throw new Error('Search failed: ' + response.status);
            const data = await response.json();

            grid.innerHTML = data.items.length
                ? data.items.map(cardHtml).join('')
                : emptyStateHtml();

            if (count) {
                count.textContent = data.total + (data.total === 1 ? ' item' : ' items');
            }

            const pagination = document.getElementById('pagination');
            if (pagination) {
                pagination.innerHTML = paginationHtml(data.pages, data.page);
            }
        } catch (err) {
            // Graceful fallback: submit the form normally.
            console.error(err);
            form.submit();
        }
    }

    form.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(function () { refresh(1); }, 300);
    });

    form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearTimeout(debounceTimer);
        refresh(1);
    });

    document.addEventListener('click', function (event) {
        const link = event.target.closest('#pagination a[data-page]');
        if (link) {
            event.preventDefault();
            refresh(parseInt(link.dataset.page, 10));
        }
    });
})();
