<?php
/**
 * Cart nudge: shown to logged-in residents with items in the cart.
 * Pushes them to check out before the next run's cutoff.
 */
$nudgeNow = new DateTimeImmutable('now');
$nudgeRun = \App\Core\DeliveryRuns::nextOpenRun($nudgeNow);
$nudgeMinutes = \App\Core\DeliveryRuns::minutesUntilCutoff($nudgeRun, $nudgeNow);
$nudgeIsToday = $nudgeRun['date'] === $nudgeNow->format('Y-m-d');
$nudgeLabel = \App\Core\DeliveryRuns::slotLabel($nudgeRun['slot']);
$nudgeTime = $nudgeMinutes >= 60
    ? intdiv($nudgeMinutes, 60) . 'h ' . ($nudgeMinutes % 60) . 'm'
    : $nudgeMinutes . ' min';
?>
<div class="gm-nudge alert alert-warning alert-dismissible fade show mb-4" role="status">
    <i class="bi bi-cart-check"></i>
    <?php if ($nudgeIsToday): ?>
        Your basket is waiting — check out in the next <strong><?= e($nudgeTime) ?></strong>
        to make <strong>today's <?= e($nudgeLabel) ?> run</strong> with your neighbours.
    <?php else: ?>
        Today's runs are done — order now to make <strong>tomorrow's <?= e($nudgeLabel) ?> run</strong>.
    <?php endif; ?>
    <a href="<?= e(url('/checkout')) ?>" class="btn btn-gm btn-sm ms-2">Checkout <i class="bi bi-arrow-right"></i></a>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Dismiss reminder"></button>
</div>
