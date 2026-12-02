<div class="text-center py-5">
    <i class="bi bi-check-circle display-1 text-success"></i>
    <h1 class="mt-3">Order placed!</h1>
    <p class="lead">
        Order <strong>#<?= (int) $order['id'] ?></strong> is confirmed and headed to
        unit <strong><?= e($order['delivery_unit']) ?></strong>.
    </p>
    <p class="text-muted">A confirmation email is on its way. Total: <strong>$<?= number_format((float) $order['total_amount'], 2) ?></strong></p>
    <div class="d-flex gap-2 justify-content-center">
        <a href="<?= e(url('/orders')) ?>" class="btn btn-success">
            <i class="bi bi-receipt"></i> View my orders
        </a>
        <a href="<?= e(url('/products')) ?>" class="btn btn-outline-success">Keep shopping</a>
    </div>
</div>
