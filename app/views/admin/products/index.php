<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Manage products</h1>
    <a href="<?= e(url('/admin/products/create')) ?>" class="btn btn-success">
        <i class="bi bi-plus-lg"></i> Add product
    </a>
</div>

<?php if ($products === []): ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-box display-3"></i>
        <p class="lead mt-3">No products yet — add your first one.</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white shadow-sm rounded">
            <thead class="table-light">
                <tr>
                    <th scope="col">Product</th>
                    <th scope="col">Category</th>
                    <th scope="col" class="text-end">Price</th>
                    <th scope="col" class="text-end">Stock</th>
                    <th scope="col">Status</th>
                    <th scope="col" class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $product): ?>
                    <tr class="<?= (int) $product['is_active'] ? '' : 'table-secondary' ?>">
                        <td>
                            <?php $img = product_image_url($product); ?>
                            <?php if ($img !== null): ?>
                                <img src="<?= e($img) ?>"
                                     alt="" width="40" height="40" class="rounded me-2 object-fit-cover">
                            <?php endif; ?>
                            <?= e($product['name']) ?>
                        </td>
                        <td><?= e($product['category_name']) ?></td>
                        <td class="text-end">$<?= number_format((float) $product['price'], 2) ?></td>
                        <td class="text-end <?= (int) $product['stock_qty'] <= 5 ? 'text-danger fw-bold' : '' ?>">
                            <?= (int) $product['stock_qty'] ?>
                        </td>
                        <td>
                            <?php if ((int) $product['is_active']): ?>
                                <span class="badge text-bg-success">Active</span>
                            <?php else: ?>
                                <span class="badge text-bg-secondary">Hidden</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-primary"
                               href="<?= e(url('/admin/products/' . (int) $product['id'] . '/edit')) ?>">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <?php if ((int) $product['is_active']): ?>
                                <form method="post" class="d-inline"
                                      action="<?= e(url('/admin/products/' . (int) $product['id'] . '/delete')) ?>"
                                      onsubmit="return confirm('Remove this product from the catalog?');">
                                    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i> Remove
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="post" class="d-inline"
                                      action="<?= e(url('/admin/products/' . (int) $product['id'] . '/restore')) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                        <i class="bi bi-arrow-counterclockwise"></i> Restore
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
