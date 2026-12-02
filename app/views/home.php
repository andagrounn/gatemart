<div class="p-5 mb-4 bg-success text-light rounded-3">
    <div class="container-fluid py-4">
        <h1 class="display-5 fw-bold">Groceries, delivered inside the gate.</h1>
        <p class="col-lg-8 fs-5">
            <?= e(app_config()['app']['name']) ?> is your community's own supermarket.
            Order household essentials online and have them delivered straight to your unit —
            no queues, no leaving the compound.
        </p>
        <a class="btn btn-warning btn-lg" href="<?= e(url('/products')) ?>">
            <i class="bi bi-basket2"></i> Start shopping
        </a>
    </div>
</div>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body text-center">
                <i class="bi bi-search display-5 text-success"></i>
                <h2 class="h5 mt-3 card-title">Browse &amp; search</h2>
                <p class="card-text">Find what you need fast with live search, categories and price filters.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body text-center">
                <i class="bi bi-truck display-5 text-success"></i>
                <h2 class="h5 mt-3 card-title">Delivered to your unit</h2>
                <p class="card-text">Tell us your unit number at checkout and track your order from packed to delivered.</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card h-100 shadow-sm">
            <div class="card-body text-center">
                <i class="bi bi-receipt display-5 text-success"></i>
                <h2 class="h5 mt-3 card-title">Instant receipts</h2>
                <p class="card-text">Download a PDF receipt for any order, any time, from your order history.</p>
            </div>
        </div>
    </div>
</div>
