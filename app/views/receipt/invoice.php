<?php /* PDF receipt body. Expects $order (with items). Rendered by Dompdf. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; color: #212529; font-size: 12px; }
        .header { border-bottom: 3px solid #198754; padding-bottom: 12px; margin-bottom: 20px; }
        .brand { font-size: 22px; font-weight: bold; color: #198754; }
        .muted { color: #6c757d; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 16px; }
        table.items th { background: #198754; color: #fff; text-align: left; padding: 8px; }
        table.items td { padding: 8px; border-bottom: 1px solid #dee2e6; }
        .right { text-align: right; }
        .total-row td { font-weight: bold; font-size: 14px; border-top: 2px solid #198754; }
        .status { display: inline-block; padding: 3px 10px; background: #e9f7ef; color: #198754;
                  border-radius: 10px; font-weight: bold; }
        .footer { margin-top: 30px; padding-top: 10px; border-top: 1px solid #dee2e6; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">GateMart</div>
        <div class="muted">Your community store, delivered to your gate.</div>
    </div>

    <table width="100%">
        <tr>
            <td>
                <strong>Receipt — Order #<?= (int) $order['id'] ?></strong><br>
                <span class="muted">Placed: <?= e(date('F j, Y g:ia', strtotime($order['created_at']))) ?></span><br>
                <span class="status"><?= e(ucfirst(str_replace('_', ' ', $order['status']))) ?></span>
            </td>
            <td class="right">
                <strong>Deliver to</strong><br>
                <?= e($order['customer_name']) ?><br>
                <?= e(lot_label((int) $order['delivery_phase'], (int) $order['delivery_lot_number'])) ?>
                <?php if (!empty($order['delivery_slot'])): ?>
                    <br><span class="muted">Run: <?= e((new DateTimeImmutable($order['delivery_date']))->format('M j')) ?>,
                    <?= e(\App\Core\DeliveryRuns::slotLabel($order['delivery_slot'])) ?>
                    (<?= e(\App\Core\DeliveryRuns::phaseLabel((int) $order['delivery_phase'])) ?>)</span>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Item</th>
                <th class="right">Qty</th>
                <th class="right">Unit price</th>
                <th class="right">Line total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <tr>
                    <td><?= e($item['product_name']) ?></td>
                    <td class="right"><?= (int) $item['quantity'] ?></td>
                    <td class="right">$<?= number_format((float) $item['unit_price'], 2) ?></td>
                    <td class="right">$<?= number_format((float) $item['line_total'], 2) ?></td>
                </tr>
            <?php endforeach; ?>
            <tr class="total-row">
                <td colspan="3">Total (payable on delivery)</td>
                <td class="right">$<?= number_format((float) $order['total_amount'], 2) ?></td>
            </tr>
        </tbody>
    </table>

    <div class="footer muted">
        GateMart — community online supermarket. Questions? Reply to your order
        confirmation email or visit the store office.
    </div>
</body>
</html>
