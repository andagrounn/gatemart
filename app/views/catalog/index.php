<div class="row">
    <!-- Filters sidebar -->
    <aside class="col-lg-3 mb-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h2 class="h5 mb-3"><i class="bi bi-funnel"></i> Filters</h2>
                <form id="filter-form" method="get" action="<?= e(url('/products')) ?>">
                    <div class="mb-3">
                        <label for="q" class="form-label">Search</label>
                        <input type="search" class="form-control" id="q" name="q"
                               value="<?= e($filters['q'] ?? '') ?>" placeholder="e.g. bread, rice…">
                    </div>

                    <div class="mb-3">
                        <label for="category_id" class="form-label">Category</label>
                        <select class="form-select" id="category_id" name="category_id">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"
                                    <?= (int) ($filters['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                                    <?= e($cat['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label for="min_price" class="form-label">Min $</label>
                            <input type="number" class="form-control" id="min_price" name="min_price"
                                   min="0" step="10" value="<?= e($filters['min_price'] ?? '') ?>">
                        </div>
                        <div class="col">
                            <label for="max_price" class="form-label">Max $</label>
                            <input type="number" class="form-control" id="max_price" name="max_price"
                                   min="0" step="10" value="<?= e($filters['max_price'] ?? '') ?>">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-success w-100">Apply filters</button>
                    <a href="<?= e(url('/products')) ?>" class="btn btn-link w-100">Clear</a>
                </form>
            </div>
        </div>
    </aside>

    <!-- Product grid -->
    <section class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="h3 mb-0">Shop the store</h1>
            <span id="result-count" class="text-muted"><?= (int) $total ?> item<?= $total === 1 ? '' : 's' ?></span>
        </div>

        <div id="product-grid" class="row g-3">
            <?php if ($products === []): ?>
                <div class="col-12">
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-basket display-3"></i>
                        <p class="lead mt-3">No products match those filters.</p>
                        <a href="<?= e(url('/products')) ?>" class="btn btn-outline-success">Clear filters</a>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php require __DIR__ . '/_card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav aria-label="Product pages" class="mt-4">
                <ul id="pagination" class="pagination justify-content-center">
                    <?php for ($p = 1; $p <= $pages; $p++): ?>
                        <?php
                        $query = http_build_query(array_filter([
                            'q' => $filters['q'] ?? '',
                            'category_id' => $filters['category_id'] ?? '',
                            'min_price' => $filters['min_price'] ?? '',
                            'max_price' => $filters['max_price'] ?? '',
                            'page' => $p,
                        ], fn ($v) => $v !== '' && $v !== null));
                        ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(url('/products?' . $query)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </section>
</div>

<script src="<?= e(url('assets/js/search.js')) ?>"></script>
