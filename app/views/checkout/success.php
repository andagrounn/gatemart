<div class="text-center py-5">
    <i class="bi bi-check-circle display-1 text-success"></i>
    <h1 class="mt-3">Order placed!</h1>
    <p class="lead">
        Order <strong>#<?= (int) $order['id'] ?></strong> is confirmed and headed to
        <strong><?= e(lot_label((int) $order['delivery_phase'], (int) $order['delivery_lot_number'])) ?></strong>.
    </p>
    <?php if (!empty($order['delivery_slot'])): ?>
        <p class="fs-5">
            <i class="bi bi-truck text-success"></i>
            Delivery run: <strong><?= e((new DateTimeImmutable($order['delivery_date']))->format('D, M j')) ?>
            at <?= e(\App\Core\DeliveryRuns::slotLabel($order['delivery_slot'])) ?></strong>
            in the <?= e(\App\Core\DeliveryRuns::phaseLabel((int) $order['delivery_phase'])) ?> cluster
        </p>
    <?php endif; ?>
    <p class="text-muted">A confirmation email is on its way. Total: <strong>$<?= number_format((float) $order['total_amount'], 2) ?></strong></p>
    <div class="d-flex gap-2 justify-content-center">
        <a href="<?= e(url('/orders')) ?>" class="btn btn-success">
            <i class="bi bi-receipt"></i> View my orders
        </a>
        <a href="<?= e(url('/products')) ?>" class="btn btn-outline-success">Keep shopping</a>
    </div>
</div>
