/**
 * GateMart cart interactions (Fetch API).
 * Add-to-cart, quantity updates and removals happen without a full page
 * reload; the navbar badge and totals update in place. If fetch fails,
 * forms fall back to a normal submit.
 */
(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.content : '';

    function updateBadge(count) {
        const badge = document.getElementById('cart-badge');
        if (badge) badge.textContent = String(count);
    }

    function showToast(message, ok) {
        let holder = document.getElementById('toast-holder');
        if (!holder) {
            holder = document.createElement('div');
            holder.id = 'toast-holder';
            holder.className = 'position-fixed bottom-0 end-0 p-3';
            holder.style.zIndex = '1080';
            document.body.appendChild(holder);
        }
        const toast = document.createElement('div');
        toast.className = 'toast align-items-center text-bg-' + (ok ? 'success' : 'danger') + ' border-0 show mb-2';
        toast.setAttribute('role', 'status');
        const flex = document.createElement('div');
        flex.className = 'd-flex';
        const body = document.createElement('div');
        body.className = 'toast-body';
        body.textContent = message;
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'btn-close btn-close-white me-2 m-auto';
        close.addEventListener('click', function () { toast.remove(); });
        flex.appendChild(body);
        flex.appendChild(close);
        toast.appendChild(flex);
        holder.appendChild(toast);
        setTimeout(function () { toast.remove(); }, 3500);
    }

    async function postForm(form) {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'fetch',
                'X-CSRF-Token': csrfToken
            }
        });
        return response.json();
    }

    document.addEventListener('submit', async function (event) {
        const form = event.target;
        if (!form.matches('.add-to-cart-form, .cart-update-form, .cart-remove-form')) return;

        event.preventDefault();

        try {
            const data = await postForm(form);
            updateBadge(data.count);
            showToast(data.message.replace(/<[^>]*>/g, ''), data.ok);

            if (form.matches('.cart-update-form, .cart-remove-form')) {
                // Reload to re-render server-side line totals (keeps the
                // single source of truth in PHP).
                window.location.reload();
            }
        } catch (err) {
            console.error(err);
            form.submit(); // graceful fallback to the non-JS flow
        }
    });
})();
