<h1 class="h3 mb-4"><i class="bi bi-receipt"></i> My orders</h1>

<?php if ($orders === []): ?>
    <div class="text-center py-5 text-muted">
        <i class="bi bi-bag display-3"></i>
        <p class="lead mt-3">You haven't placed any orders yet.</p>
        <a href="<?= e(url('/products')) ?>" class="btn btn-success">Start shopping</a>
    </div>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-hover align-middle bg-white shadow-sm rounded table-status">
            <thead class="table-light">
                <tr>
                    <th scope="col">Order</th>
                    <th scope="col">Placed</th>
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
                        <td><?= e(date('M j, Y g:ia', strtotime($order['created_at']))) ?></td>
                        <td class="text-end"><?= (int) $order['item_count'] ?></td>
                        <td class="text-end">$<?= number_format((float) $order['total_amount'], 2) ?></td>
                        <td><?php $status = $order['status']; require __DIR__ . '/_status.php'; ?></td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-success" href="<?= e(url('/orders/' . (int) $order['id'])) ?>">
                                View
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
