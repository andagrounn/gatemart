<?php
// Group lots by phase for display.
$byPhase = [];
foreach ($lots as $lot) {
    $byPhase[(int) $lot['phase']][] = $lot;
}
$claimed = count(array_filter($lots, static fn ($l) => $l['claimed_email'] !== null));
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="h3 mb-0">Lot registry</h1>
    <span class="text-muted"><?= (int) $claimed ?> of <?= count($lots) ?> lots claimed</span>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3">Add a lot</h2>
                <form method="post" action="<?= e(url('/admin/lots')) ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">
                    <div class="mb-3">
                        <label for="phase" class="form-label">Phase</label>
                        <input type="number" min="1" class="form-control <?= isset($errors['phase']) ? 'is-invalid' : '' ?>"
                               id="phase" name="phase" value="<?= e(old('phase')) ?>" required>
                        <?php if (isset($errors['phase'])): ?>
                            <div class="invalid-feedback"><?= e($errors['phase']) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label for="lot_number" class="form-label">Lot number</label>
                        <input type="number" min="1" class="form-control <?= isset($errors['lot_number']) ? 'is-invalid' : '' ?>"
                               id="lot_number" name="lot_number" value="<?= e(old('lot_number')) ?>" required>
                        <?php if (isset($errors['lot_number'])): ?>
                            <div class="invalid-feedback"><?= e($errors['lot_number']) ?></div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-gm btn-gm-green w-100">Add lot</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <?php foreach ($byPhase as $phase => $phaseLots): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header bg-transparent">
                    <h2 class="h5 mb-0"><?= e(\App\Core\DeliveryRuns::phaseLabel((int) $phase)) ?></h2>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th scope="col">Lot</th>
                                <th scope="col">Status</th>
                                <th scope="col">Resident</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($phaseLots as $lot): ?>
                                <tr>
                                    <td class="fw-semibold"><?= e(lot_label((int) $lot['phase'], (int) $lot['lot_number'])) ?></td>
                                    <td>
                                        <?php if ($lot['claimed_email'] !== null): ?>
                                            <span class="badge text-bg-success">Claimed</span>
                                        <?php else: ?>
                                            <span class="badge text-bg-light">Available</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-muted">
                                        <?= $lot['claimed_name'] !== null ? e($lot['claimed_name']) . ' · ' . e($lot['claimed_email']) : 'Unclaimed' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>
