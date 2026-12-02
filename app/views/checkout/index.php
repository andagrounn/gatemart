<h1 class="h3 mb-4">Checkout</h1>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Delivery details</h2>
                <form method="post" action="<?= e(url('/checkout')) ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">

                    <?php require __DIR__ . '/_slots.php'; ?>

                    <div class="mb-3">
                        <label for="delivery_unit" class="form-label">Deliver to unit</label>
                        <input type="text" class="form-control <?= isset($errors['delivery_unit']) ? 'is-invalid' : '' ?>"
                               id="delivery_unit" name="delivery_unit"
                               value="<?= e(old('delivery_unit', (string) $unit)) ?>" required maxlength="20">
                        <?php if (isset($errors['delivery_unit'])): ?>
                            <div class="invalid-feedback"><?= e($errors['delivery_unit']) ?></div>
                        <?php else: ?>
                            <div class="form-text">Pre-filled from your profile — change it if you're sending this elsewhere in the community.</div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="delivery_notes" class="form-label">Delivery notes <span class="text-muted">(optional)</span></label>
                        <textarea class="form-control <?= isset($errors['delivery_notes']) ? 'is-invalid' : '' ?>"
                                  id="delivery_notes" name="delivery_notes" rows="2" maxlength="255"
                                  placeholder="e.g. Leave with security if not home."><?= e(old('delivery_notes')) ?></textarea>
                        <?php if (isset($errors['delivery_notes'])): ?>
                            <div class="invalid-feedback"><?= e($errors['delivery_notes']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="alert alert-info" role="note">
                        <i class="bi bi-cash-coin"></i> Payment is collected on delivery (cash or account).
                    </div>

                    <button type="submit" class="btn btn-success btn-lg w-100">
                        <i class="bi bi-bag-check"></i> Place order
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Your order</h2>
                <ul class="list-group list-group-flush">
                    <?php foreach ($items as $item): ?>
                        <li class="list-group-item d-flex justify-content-between">
                            <span><?= e($item['name']) ?> × <?= (int) $item['quantity'] ?></span>
                            <span>$<?= number_format($item['line_total'], 2) ?></span>
                        </li>
                    <?php endforeach; ?>
                    <li class="list-group-item d-flex justify-content-between fs-5">
                        <strong>Total</strong>
                        <strong>$<?= number_format($total, 2) ?></strong>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>
