<div class="gm-hero mb-4" style="background: var(--gm-green-soft);">
    <div class="p-4 p-lg-5 text-center">
        <p class="gm-section-tag mb-1">Ride together, save together</p>
        <h1>Delivery Board</h1>
        <p class="fs-5 mb-1">
            <?= $is_today ? "Today's runs" : 'Today\'s deliveries are done — showing <strong>tomorrow\'s</strong> runs' ?>
            — orders from the same block deliver together.
        </p>
        <p class="mb-0 fs-5">
            <i class="bi bi-stopwatch text-danger"></i>
            Next run (<strong><?= e($next_slot_label) ?></strong>) closes in
            <strong id="board-countdown" data-minutes="<?= (int) $next_cutoff_minutes ?>"><?= (int) $next_cutoff_minutes ?>m</strong>
        </p>
    </div>
</div>

<div id="board-columns" class="row g-3" data-viewer-block="<?= e($viewer_block) ?>">
    <?php $panelTones = ['gm-panel-sky', 'gm-panel-green', 'gm-panel-peach']; ?>
    <?php foreach ($runs as $i => $run): ?>
        <div class="col-md-4">
            <div class="gm-panel <?= e($panelTones[$i]) ?> p-4 h-100" data-slot="<?= e($run['slot']) ?>">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="h4 mb-0"><?= e($run['label']) ?></h2>
                    <?php if ($run['open']): ?>
                        <span class="badge text-bg-success" data-open-chip>OPEN · closes in <?= (int) $run['closes_in_minutes'] ?>m</span>
                    <?php else: ?>
                        <span class="badge text-bg-secondary" data-open-chip>CLOSED</span>
                    <?php endif; ?>
                </div>
                <p class="fw-bold mb-3" data-total>
                    <i class="bi bi-bag-check"></i>
                    <span data-total-n><?= (int) $run['total'] ?></span> order<?= $run['total'] === 1 ? '' : 's' ?> on this run
                </p>
                <div class="d-flex flex-wrap gap-2" data-blocks>
                    <?php if ($run['blocks'] === []): ?>
                        <span class="text-muted" data-empty>No orders yet — be the first on this run!</span>
                    <?php endif; ?>
                    <?php foreach ($run['blocks'] as $block): ?>
                        <span class="gm-block-chip <?= $block['block'] === $viewer_block ? 'gm-block-mine' : '' ?>">
                            <i class="bi bi-houses"></i>
                            Block <?= e($block['block']) ?> × <?= (int) $block['count'] ?>
                            <?= $block['party'] ? ' <span class="gm-party">Block Party! 🎉</span>' : '' ?>
                            <?= $block['block'] === $viewer_block ? ' <small>(your block)</small>' : '' ?>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<p class="text-center text-muted mt-4">
    <i class="bi bi-arrow-repeat"></i> Counts refresh live.
    <a href="<?= e(url('/products')) ?>" class="btn btn-gm btn-sm ms-2">Shop &amp; join a run</a>
</p>

<script src="<?= e(url('assets/js/board.js')) ?>"></script>
