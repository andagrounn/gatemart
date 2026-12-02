<h1 class="h3 mb-4">Edit product</h1>
<div class="card shadow-sm">
    <div class="card-body">
        <?php
        $action = url('/admin/products/' . (int) $product['id']);
        $submitLabel = 'Save changes';
        require __DIR__ . '/_form.php';
        ?>
    </div>
</div>
