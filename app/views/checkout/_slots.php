<?php
/**
 * Delivery run picker. Expects: $openRuns, $boardCounts, $viewerPhase,
 * $now, $errors. Live counts are the nudge: residents see neighbours
 * already on each run.
 */
$runDate = $openRuns[0]['date'];
$isToday = $runDate === $now->format('Y-m-d');
$oldSlot = old('delivery_slot', $openRuns[0]['slot']);
?>
<div class="mb-4">
    <h2 class="h5 mb-1">
        Choose your delivery run
        <span class="text-muted fw-normal">— <?= $isToday ? 'today' : 'tomorrow, ' . e((new DateTimeImmutable($runDate))->format('M j')) ?></span>
    </h2>
    <p class="text-muted small mb-3">Orders going to the same phase deliver together. Join your neighbours!</p>

    <?php if (isset($errors['delivery_slot'])): ?>
        <div class="alert alert-danger py-2" role="alert"><?= e($errors['delivery_slot']) ?></div>
    <?php endif; ?>

    <input type="hidden" name="delivery_date" value="<?= e($runDate) ?>">

    <div class="row g-2">
        <?php foreach ($openRuns as $run): ?>
            <?php
            $counts = $boardCounts[$run['slot']] ?? ['total' => 0, 'phases' => []];
            $mine = $counts['phases'][$viewerPhase] ?? 0;
            $minutes = \App\Core\DeliveryRuns::minutesUntilCutoff($run, $now);
            ?>
            <div class="col-sm-4">
                <input type="radio" class="btn-check" name="delivery_slot" id="run-<?= e($run['slot']) ?>"
                       value="<?= e($run['slot']) ?>" <?= $oldSlot === $run['slot'] ? 'checked' : '' ?> required>
                <label class="gm-slot-card w-100 h-100" for="run-<?= e($run['slot']) ?>">
                    <span class="gm-slot-time"><?= e(\App\Core\DeliveryRuns::slotLabel($run['slot'])) ?></span>
                    <span class="gm-slot-closes">
                        <i class="bi bi-clock"></i>
                        closes in <?= $minutes >= 60 ? intdiv($minutes, 60) . 'h ' . ($minutes % 60) . 'm' : $minutes . 'm' ?>
                    </span>
                    <span class="gm-slot-count">
                        <i class="bi bi-people-fill"></i>
                        <?= (int) $counts['total'] ?> order<?= $counts['total'] === 1 ? '' : 's' ?> on this run
                    </span>
                    <?php if ($mine > 0): ?>
                        <span class="badge text-bg-success mt-1">
                            <?= (int) $mine ?> from Phase <?= (int) $viewerPhase ?> 🎉
                        </span>
                    <?php endif; ?>
                </label>
            </div>
        <?php endforeach; ?>
    </div>
</div>
