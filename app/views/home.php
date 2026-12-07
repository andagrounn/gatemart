<!-- Hero -->
<section class="gm-hero mb-5">
    <div class="row g-0 align-items-center">
        <div class="col-lg-6 p-4 p-lg-5">
            <p class="gm-section-tag mb-2">Real food. Real local.</p>
            <h1>Shop Fresh,<br>Live Irie</h1>
            <p class="fs-5 mt-3 mb-4" style="max-width: 28rem;">
                Yard favourites and everyday groceries from your community's own
                supermarket delivered straight to your lot, no leaving the community.
            </p>
            <a class="btn btn-gm btn-lg" href="<?= e(url('/products')) ?>">
                Shop now <i class="bi bi-arrow-right"></i>
            </a>
        </div>
        <div class="col-lg-6 text-center gm-hero-art p-4">
            <img src="<?= e(url('assets/img/products/hero-basket.svg')) ?>"
                 alt="Market basket full of fresh Jamaican produce" class="img-fluid">
        </div>
    </div>
</section>

<!-- Feature strip -->
<section class="gm-feature mb-5">
    <div class="row text-center g-4 justify-content-center">
        <div class="col-6 col-md-2">
            <div class="gm-feature-icon mb-2"><i class="bi bi-truck"></i></div>
            <div><small>Delivered to<br>your lot</small></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="gm-feature-icon mb-2"><i class="bi bi-basket2"></i></div>
            <div><small>Fresh local<br>produce</small></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="gm-feature-icon mb-2"><i class="bi bi-cash-coin"></i></div>
            <div><small>Pay on<br>delivery</small></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="gm-feature-icon mb-2"><i class="bi bi-house-heart"></i></div>
            <div><small>Community<br>owned</small></div>
        </div>
        <div class="col-6 col-md-2">
            <div class="gm-feature-icon mb-2"><i class="bi bi-receipt"></i></div>
            <div><small>Instant PDF<br>receipts</small></div>
        </div>
    </div>
</section>

<!-- Favourites -->
<section class="gm-panel gm-panel-green p-4 p-lg-5 mb-5">
    <div class="d-flex justify-content-between align-items-end flex-wrap gap-2 mb-4">
        <div>
            <p class="gm-section-tag mb-1">Our favourites</p>
            <h2 class="h1 mb-0">Goodies you'll love</h2>
        </div>
        <a href="<?= e(url('/products')) ?>" class="btn btn-gm btn-gm-outline">
            View all <i class="bi bi-arrow-right"></i>
        </a>
    </div>
    <div class="row g-3">
        <?php foreach ($favorites as $product): ?>
            <div class="col-sm-6 col-lg-3">
                <div class="card product-card h-100">
                    <?php $img = product_image_url($product); ?>
                    <?php if ($img !== null): ?>
                        <img src="<?= e($img) ?>" class="card-img-top" alt="<?= e($product['name']) ?>">
                    <?php else: ?>
                        <div class="gm-card-art d-flex align-items-center justify-content-center">
                            <i class="bi bi-basket2 display-4 text-success"></i>
                        </div>
                    <?php endif; ?>
                    <div class="card-body d-flex flex-column">
                        <h3 class="h6 card-title mb-1">
                            <a class="text-decoration-none text-body stretched-link"
                               href="<?= e(url('/products/' . (int) $product['id'])) ?>"><?= e($product['name']) ?></a>
                        </h3>
                        <p class="text-muted small mb-2"><?= e($product['category_name'] ?? '') ?></p>
                        <div class="mt-auto d-flex justify-content-between align-items-center">
                            <span class="gm-price">$<?= number_format((float) $product['price'], 2) ?></span>
                            <span class="btn btn-gm btn-sm">add +</span>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Good food, good living -->
<section class="mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-4">
            <h2 class="display-6 fw-bold mb-0">Good food.<br>Easy living.<br>No lines.</h2>
        </div>
        <div class="col-lg-8">
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="gm-panel gm-panel-peach p-4 h-100 text-center">
                        <i class="bi bi-search display-5"></i>
                        <h3 class="h5 mt-3">Find it fast</h3>
                        <p class="mb-0 small">Live search, categories and price filters put yam, snapper
                            and spice bun one tap away.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="gm-panel gm-panel-sky p-4 h-100 text-center">
                        <i class="bi bi-truck display-5"></i>
                        <h3 class="h5 mt-3">Track your order</h3>
                        <p class="mb-0 small">Follow every order from packed to out-for-delivery to your
                            doorstep, with email updates.</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="gm-panel gm-panel-green p-4 h-100 text-center">
                        <i class="bi bi-receipt display-5"></i>
                        <h3 class="h5 mt-3">Keep receipts</h3>
                        <p class="mb-0 small">Download a tidy PDF receipt for any order, any time, straight
                            from your history.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Bottom banner -->
<section class="gm-hero mb-2" style="background: var(--gm-peach);">
    <div class="row g-0 align-items-center">
        <div class="col-lg-7 p-4 p-lg-5">
            <p class="gm-section-tag mb-2">New here?</p>
            <h2 class="h1">Fresh, quick,<br>irresistible.</h2>
            <p class="fs-5 mb-4">Register with your community lot and your first basket can be
                at your door today.</p>
            <a class="btn btn-gm btn-gm-green btn-lg" href="<?= e(url('/register')) ?>">
                Create your account
            </a>
        </div>
        <div class="col-lg-5 text-center p-4">
            <img src="<?= e(url('assets/img/products/p1.svg')) ?>" alt="Fresh bananas"
                 class="img-fluid rounded-4" style="max-height: 260px;">
        </div>
    </div>
</section>
