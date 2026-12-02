<?php /* Reusable product card. Expects $product. */ ?>
<div class="col-sm-6 col-md-4">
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
                <?php if ((int) $product['stock_qty'] === 0): ?>
                    <span class="badge text-bg-secondary">Out of stock</span>
                <?php elseif ((int) $product['stock_qty'] <= 5): ?>
                    <span class="badge text-bg-warning">Only <?= (int) $product['stock_qty'] ?> left</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
