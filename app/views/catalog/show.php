<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('/products')) ?>">Shop</a></li>
        <li class="breadcrumb-item"><a href="<?= e(url('/products?category_id=' . (int) $product['category_id'])) ?>"><?= e($product['category_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($product['name']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <div class="col-md-5">
        <?php $img = product_image_url($product); ?>
        <?php if ($img !== null): ?>
            <img src="<?= e($img) ?>" class="img-fluid rounded-4 border border-3 border-dark"
                 alt="<?= e($product['name']) ?>">
        <?php else: ?>
            <div class="d-flex align-items-center justify-content-center bg-success-subtle rounded" style="height:320px;">
                <i class="bi bi-basket2 display-1 text-success"></i>
            </div>
        <?php endif; ?>
    </div>
    <div class="col-md-7">
        <h1 class="h2"><?= e($product['name']) ?></h1>
        <p class="fs-3 fw-bold text-success mb-1">$<?= number_format((float) $product['price'], 2) ?></p>

        <?php if ((int) $product['stock_qty'] === 0): ?>
            <span class="badge text-bg-secondary mb-3">Out of stock</span>
        <?php elseif ((int) $product['stock_qty'] <= 5): ?>
            <span class="badge text-bg-warning mb-3">Only <?= (int) $product['stock_qty'] ?> left</span>
        <?php else: ?>
            <span class="badge text-bg-success mb-3">In stock</span>
        <?php endif; ?>

        <p class="lead"><?= e($product['description']) ?></p>

        <?php if (\App\Core\Auth::check() && !\App\Core\Auth::isAdmin()): ?>
            <?php if ((int) $product['stock_qty'] > 0): ?>
                <form class="add-to-cart-form d-flex gap-2 align-items-end" method="post" action="<?= e(url('/cart/add')) ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                    <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
                    <div>
                        <label for="quantity" class="form-label">Quantity</label>
                        <input type="number" class="form-control" style="width:6rem" id="quantity" name="quantity"
                               value="1" min="1" max="<?= (int) $product['stock_qty'] ?>">
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-cart-plus"></i> Add to cart
                    </button>
                </form>
            <?php endif; ?>
        <?php elseif (!\App\Core\Auth::check()): ?>
            <a href="<?= e(url('/login')) ?>" class="btn btn-outline-success">
                <i class="bi bi-box-arrow-in-right"></i> Log in to order
            </a>
        <?php endif; ?>
    </div>
</div>
