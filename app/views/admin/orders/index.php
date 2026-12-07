<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Manage orders</h1>
    <form method="get" action="<?= e(url('/admin/orders')) ?>" class="d-flex gap-2">
        <label class="visually-hidden" for="status">Filter by status</label>
        <select class="form-select" id="status" name="status" onchange="this.form.submit()">
            <option value="">All statuses</option>
            <?php foreach (\App\Models\Order::STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $current === $s ? 'selected' : '' ?>>
                    <?= e(ucfirst(str_replace('_', ' ', $s))) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <noscript><button class="btn btn-outline-success">Filter</button></noscript>
    </form>
</div>

<?php if ($orders === []): ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-inbox display-3"></i>
        <p class="lead mt-3">No orders<?= $current !== '' ? ' with that status' : ' yet' ?>.</p>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white shadow-sm rounded table-status">
            <thead class="table-light">
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Placed</th>
                    <th scope="col">Run</th>
                    <th scope="col" class="text-end">Items</th>
                    <th scope="col" class="text-end">Total</th>
                    <th scope="col">Status</th>
                    <th scope="col"></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td class="fw-semibold">#<?= (int) $order['id'] ?></td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e(date('M j, g:ia', strtotime($order['created_at']))) ?></td>
                        <td>
                            <?php if (!empty($order['delivery_slot'])): ?>
                                <?= e(date('M j', strtotime($order['delivery_date']))) ?>,
                                <?= e(\App\Core\DeliveryRuns::slotLabel($order['delivery_slot'])) ?>
                                <span class="badge text-bg-light"><?= e(\App\Core\DeliveryRuns::phaseLabel((int) $order['delivery_phase'])) ?></span>
                            <?php else: ?>
                                <span class="text-muted">None</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-end"><?= (int) $order['item_count'] ?></td>
                        <td class="text-end">$<?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><?php $status = $order['status']; require dirname(__DIR__, 2) . '/orders/_status.php'; ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-success" href="<?= e(url('/admin/orders/' . (int) $order['id'])) ?>">
                                Manage
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
