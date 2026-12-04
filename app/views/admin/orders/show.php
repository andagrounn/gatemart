<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="<?= e(url('/admin/orders')) ?>">Orders</a></li>
        <li class="breadcrumb-item active" aria-current="page">#<?= (int) $order['id'] ?></li>
    </ol>
</nav>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h1 class="h3 mb-0">
        Order #<?= (int) $order['id'] ?>
        <?php $status = $order['status']; require dirname(__DIR__, 2) . '/orders/_status.php'; ?>
    </h1>
    <form method="post" action="<?= e(url('/admin/orders/' . (int) $order['id'] . '/status')) ?>" class="d-flex gap-2">
        <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
        <label class="visually-hidden" for="status-select">Change status</label>
        <select class="form-select" id="status-select" name="status">
            <?php foreach (\App\Models\Order::STATUSES as $s): ?>
                <option value="<?= e($s) ?>" <?= $order['status'] === $s ? 'selected' : '' ?>>
                    <?= e(ucfirst(str_replace('_', ' ', $s))) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-success text-nowrap">Update status</button>
    </form>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Items</h2>
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col">Product</th>
                            <th scope="col" class="text-center">Qty</th>
                            <th scope="col" class="text-end">Unit price</th>
                            <th scope="col" class="text-end">Line total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order['items'] as $item): ?>
                            <tr>
                                <td><?= e($item['product_name']) ?></td>
                                <td class="text-center"><?= (int) $item['quantity'] ?></td>
                                <td class="text-end">$<?= number_format((float) $item['unit_price'], 2) ?></td>
                                <td class="text-end">$<?= number_format((float) $item['line_total'], 2) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-end">Total</th>
                            <th class="text-end">$<?= number_format((float) $order['total_amount'], 2) ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Customer &amp; delivery</h2>
                <p class="mb-1"><i class="bi bi-person"></i> <?= e($order['customer_name']) ?></p>
                <p class="mb-1"><i class="bi bi-envelope"></i> <?= e($order['customer_email']) ?></p>
                <p class="mb-1"><i class="bi bi-house-door"></i> <strong><?= e(lot_label((int) $order['delivery_phase'], (int) $order['delivery_lot_number'])) ?></strong></p>
                <?php if (!empty($order['delivery_notes'])): ?>
                    <p class="text-muted mb-1"><i class="bi bi-chat-left-text"></i> <?= e($order['delivery_notes']) ?></p>
                <?php endif; ?>
                <p class="text-muted mb-0"><i class="bi bi-clock"></i> Placed <?= e(date('M j, Y g:ia', strtotime($order['created_at']))) ?></p>
            </div>
        </div>
    </div>
</div>
