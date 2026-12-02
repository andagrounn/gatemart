<h1 class="h3 mb-4"><i class="bi bi-cart3"></i> Your cart</h1>

<?php if ($items === []): ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-cart-x display-3"></i>
        <p class="lead mt-3">Your cart is empty.</p>
        <a href="<?= e(url('/products')) ?>" class="btn btn-success">Browse the store</a>
    </div>
<?php else: ?>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="table-responsive">
                <table class="table align-middle bg-white shadow-sm rounded">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col" class="text-end">Price</th>
                            <th scope="col" style="width:9rem">Qty</th>
                            <th scope="col" class="text-end">Line total</th>
                            <th scope="col"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr data-product-row="<?= (int) $item['product_id'] ?>">
                                <td>
                                    <?php $img = product_image_url(['id' => $item['product_id'], 'image_filename' => $item['image']]); ?>
                                    <?php if ($img !== null): ?>
                                        <img src="<?= e($img) ?>" alt=""
                                             width="40" height="40" class="rounded me-2 object-fit-cover">
                                    <?php endif; ?>
                                    <?= e($item['name']) ?>
                                </td>
                                <td class="text-end">$<?= number_format($item['price'], 2) ?></td>
                                <td>
                                    <form method="post" action="<?= e(url('/cart/update')) ?>" class="cart-update-form d-flex gap-1">
                                        <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                        <label class="visually-hidden" for="qty-<?= (int) $item['product_id'] ?>">Quantity</label>
                                        <input type="number" id="qty-<?= (int) $item['product_id'] ?>" name="quantity"
                                               class="form-control form-control-sm" value="<?= (int) $item['quantity'] ?>"
                                               min="0" max="<?= (int) $item['stock_qty'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">Update</button>
                                    </form>
                                </td>
                                <td class="text-end fw-semibold" data-line-total>$<?= number_format($item['line_total'], 2) ?></td>
                                <td class="text-end">
                                    <form method="post" action="<?= e(url('/cart/remove')) ?>" class="cart-remove-form">
                                        <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                                        <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" aria-label="Remove <?= e($item['name']) ?>">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h5">Order summary</h2>
                    <div class="d-flex justify-content-between fs-5 mt-3">
                        <span>Total</span>
                        <span class="fw-bold" id="cart-total">$<?= number_format($total, 2) ?></span>
                    </div>
                    <p class="text-muted small mt-2 mb-3">Delivery inside the community is free.</p>
                    <a href="<?= e(url('/checkout')) ?>" class="btn btn-success w-100">
                        Proceed to checkout <i class="bi bi-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
