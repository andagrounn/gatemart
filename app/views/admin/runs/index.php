<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">
        Run manifest
        <span class="text-muted fw-normal">— <?= e((new DateTimeImmutable($date))->format('D, M j')) ?>
        at <?= e(\App\Core\DeliveryRuns::slotLabel($slot)) ?></span>
        <?php if ($isOpen): ?>
            <span class="badge text-bg-success">still open</span>
        <?php else: ?>
            <span class="badge text-bg-secondary">closed</span>
        <?php endif; ?>
    </h1>
    <form method="get" action="<?= e(url('/admin/runs')) ?>" class="d-flex gap-2">
        <label class="visually-hidden" for="date">Date</label>
        <input type="date" class="form-control" id="date" name="date" value="<?= e($date) ?>">
        <label class="visually-hidden" for="slot">Run</label>
        <select class="form-select" id="slot" name="slot">
            <?php foreach (\App\Core\DeliveryRuns::SLOTS as $s): ?>
                <option value="<?= e($s) ?>" <?= $slot === $s ? 'selected' : '' ?>>
                    <?= e(\App\Core\DeliveryRuns::slotLabel($s)) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-gm btn-gm-green text-nowrap">View run</button>
        <button type="button" class="btn btn-gm btn-gm-outline text-nowrap d-print-none" onclick="window.print()">
            <i class="bi bi-printer"></i> Print
        </button>
    </form>
</div>

<?php if ($clusters['total'] === 0): ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-truck display-3"></i>
        <p class="lead mt-3">No orders on this run<?= $isOpen ? ' yet' : '' ?>.</p>
    </div>
<?php else: ?>
    <p class="text-muted">
        <strong><?= (int) $clusters['total'] ?></strong> order<?= $clusters['total'] === 1 ? '' : 's' ?>
        across <strong><?= count($clusters['phases']) ?></strong>
        phase<?= count($clusters['phases']) === 1 ? '' : 's' ?> — one trip per phase.
    </p>

    <?php foreach ($clusters['phases'] as $phase => $orders): ?>
        <div class="card mb-3">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <h2 class="h5 mb-0"><i class="bi bi-houses"></i> <?= e(\App\Core\DeliveryRuns::phaseLabel((int) $phase)) ?></h2>
                <span class="badge text-bg-success"><?= count($orders) ?> stop<?= count($orders) === 1 ? '' : 's' ?></span>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0 table-status">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Lot</th>
                            <th scope="col">Order</th>
                            <th scope="col">Customer</th>
                            <th scope="col" class="text-end">Items</th>
                            <th scope="col" class="text-end">Collect</th>
                            <th scope="col">Status</th>
                            <th scope="col">Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td class="fw-bold"><?= e(lot_label((int) $order['delivery_phase'], (int) $order['delivery_lot_number'])) ?></td>
                                <td>
                                    <a href="<?= e(url('/admin/orders/' . (int) $order['id'])) ?>">#<?= (int) $order['id'] ?></a>
                                </td>
                                <td><?= e($order['customer_name']) ?></td>
                                <td class="text-end"><?= (int) $order['item_count'] ?></td>
                                <td class="text-end">$<?= number_format((float) $order['total_amount'], 2) ?></td>
                                <td><?php $status = $order['status']; require dirname(__DIR__, 2) . '/orders/_status.php'; ?></td>
                                <td class="text-muted small"><?= e($order['delivery_notes'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
