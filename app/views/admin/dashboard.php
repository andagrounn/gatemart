<h1 class="h3 mb-4">Store dashboard</h1>

<?php
$nextRun = \App\Core\DeliveryRuns::nextOpenRun(new DateTimeImmutable('now'));
$nextClusters = \App\Models\Order::runClusters($nextRun['date'], $nextRun['slot']);
?>
<div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2" role="note">
    <span>
        <i class="bi bi-truck"></i>
        Next run: <strong><?= e((new DateTimeImmutable($nextRun['date']))->format('D, M j')) ?>
        at <?= e(\App\Core\DeliveryRuns::slotLabel($nextRun['slot'])) ?></strong>
        with <?= (int) $nextClusters['total'] ?> order<?= $nextClusters['total'] === 1 ? '' : 's' ?>
        in <?= count($nextClusters['phases']) ?> phase<?= count($nextClusters['phases']) === 1 ? '' : 's' ?>
    </span>
    <a class="btn btn-gm btn-sm" href="<?= e(url('/admin/runs?date=' . $nextRun['date'] . '&slot=' . $nextRun['slot'])) ?>">
        View manifest <i class="bi bi-arrow-right"></i>
    </a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="card text-center shadow-sm h-100">
            <div class="card-body">
                <i class="bi bi-bag-check display-6 text-success"></i>
                <div class="display-6 fw-bold"><?= (int) $stats['total_orders'] ?></div>
                <div class="text-muted">Total orders</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center shadow-sm h-100">
            <div class="card-body">
                <i class="bi bi-cash-stack display-6 text-success"></i>
                <div class="display-6 fw-bold">$<?= number_format((float) $stats['revenue'], 2) ?></div>
                <div class="text-muted">Revenue (excl. cancelled)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="card text-center shadow-sm h-100">
            <div class="card-body">
                <i class="bi bi-truck display-6 text-warning"></i>
                <div class="display-6 fw-bold"><?= (int) $stats['pending_deliveries'] ?></div>
                <div class="text-muted">Awaiting delivery</div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5 mb-3"><i class="bi bi-exclamation-triangle text-warning"></i> Low stock (≤ 10)</h2>
                <?php if ($lowStock === []): ?>
                    <p class="text-muted mb-0">All products are well stocked. 🎉</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($lowStock as $product): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <a class="text-decoration-none" href="<?= e(url('/admin/products/' . (int) $product['id'] . '/edit')) ?>">
                                    <?= e($product['name']) ?>
                                </a>
                                <span class="badge text-bg-<?= (int) $product['stock_qty'] === 0 ? 'danger' : 'warning' ?>">
                                    <?= (int) $product['stock_qty'] ?> left
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card shadow-sm h-100">
            <div class="card-body">
                <h2 class="h5 mb-3"><i class="bi bi-clock-history"></i> Latest orders</h2>
                <?php if ($recent === []): ?>
                    <p class="text-muted mb-0">No orders yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($recent as $order): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <a class="text-decoration-none" href="<?= e(url('/admin/orders/' . (int) $order['id'])) ?>">
                                    #<?= (int) $order['id'] ?>: <?= e($order['customer_name']) ?>
                                </a>
                                <span>
                                    $<?= number_format((float) $order['total_amount'], 2) ?>
                                    <?php $status = $order['status']; require dirname(__DIR__) . '/orders/_status.php'; ?>
                                </span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
