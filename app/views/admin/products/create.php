<h1 class="h3 mb-4">Add product</h1>
<div class="card shadow-sm">
    <div class="card-body">
        <?php
        $action = url('/admin/products');
        $submitLabel = 'Add product';
        require __DIR__ . '/_form.php';
        ?>
    </div>
</div>
