<?php
/**
 * Shared product form. Expects:
 *   $categories, $errors, $action (URL), $submitLabel,
 *   optional $product (edit mode).
 */
$value = static fn (string $field) => old($field, isset($product) ? (string) ($product[$field] ?? '') : '');
?>
<form method="post" action="<?= e($action) ?>" enctype="multipart/form-data" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">

    <div class="mb-3">
        <label for="name" class="form-label">Product name</label>
        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
               id="name" name="name" value="<?= e($value('name')) ?>" required maxlength="150">
        <?php if (isset($errors['name'])): ?>
            <div class="invalid-feedback"><?= e($errors['name']) ?></div>
        <?php endif; ?>
    </div>

    <div class="row">
        <div class="col-md-4 mb-3">
            <label for="category_id" class="form-label">Category</label>
            <select class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>"
                    id="category_id" name="category_id" required>
                <option value="">Choose…</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>"
                        <?= (string) $cat['id'] === $value('category_id') ? 'selected' : '' ?>>
                        <?= e($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?>
                <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-4 mb-3">
            <label for="price" class="form-label">Price ($)</label>
            <input type="number" step="0.01" min="0.01" class="form-control <?= isset($errors['price']) ? 'is-invalid' : '' ?>"
                   id="price" name="price" value="<?= e($value('price')) ?>" required>
            <?php if (isset($errors['price'])): ?>
                <div class="invalid-feedback"><?= e($errors['price']) ?></div>
            <?php endif; ?>
        </div>
        <div class="col-md-4 mb-3">
            <label for="stock_qty" class="form-label">Stock quantity</label>
            <input type="number" min="0" class="form-control <?= isset($errors['stock_qty']) ? 'is-invalid' : '' ?>"
                   id="stock_qty" name="stock_qty" value="<?= e($value('stock_qty')) ?>" required>
            <?php if (isset($errors['stock_qty'])): ?>
                <div class="invalid-feedback"><?= e($errors['stock_qty']) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Description</label>
        <textarea class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                  id="description" name="description" rows="3" maxlength="2000"><?= e($value('description')) ?></textarea>
        <?php if (isset($errors['description'])): ?>
            <div class="invalid-feedback"><?= e($errors['description']) ?></div>
        <?php endif; ?>
    </div>

    <div class="mb-4">
        <label for="image" class="form-label">Product image <span class="text-muted">(JPEG, PNG or WebP, max 2 MB)</span></label>
        <?php if (isset($product) && !empty($product['image_filename'])): ?>
            <div class="mb-2">
                <img src="<?= e(url('uploads/' . $product['image_filename'])) ?>" alt="Current image"
                     width="80" height="80" class="rounded object-fit-cover">
                <span class="text-muted small ms-2">Current image — upload a new file to replace it.</span>
            </div>
        <?php endif; ?>
        <input type="file" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>"
               id="image" name="image" accept="image/jpeg,image/png,image/webp">
        <?php if (isset($errors['image'])): ?>
            <div class="invalid-feedback"><?= e($errors['image']) ?></div>
        <?php endif; ?>
    </div>

    <button type="submit" class="btn btn-success"><?= e($submitLabel) ?></button>
    <a href="<?= e(url('/admin/products')) ?>" class="btn btn-outline-secondary">Cancel</a>
</form>
