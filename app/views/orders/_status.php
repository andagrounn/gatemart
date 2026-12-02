<?php
/** Status badge. Expects $status. */
$statusStyles = [
    'pending'          => 'text-bg-warning',
    'confirmed'        => 'text-bg-info',
    'packed'           => 'text-bg-primary',
    'out_for_delivery' => 'text-bg-primary',
    'delivered'        => 'text-bg-success',
    'cancelled'        => 'text-bg-secondary',
];
?>
<span class="badge <?= e($statusStyles[$status] ?? 'text-bg-light') ?>">
    <?= e(ucfirst(str_replace('_', ' ', $status))) ?>
</span>
