<?php
$appName = e(app_config()['app']['name']);
$user = class_exists(\App\Core\Auth::class) ? \App\Core\Auth::user() : null;
$isAdmin = class_exists(\App\Core\Auth::class) && \App\Core\Auth::isAdmin();
$cartCount = class_exists(\App\Core\Cart::class) ? \App\Core\Cart::count() : 0;
$csrf = class_exists(\App\Core\Csrf::class) ? \App\Core\Csrf::token() : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title) ? e($title) . ' · ' : '' ?><?= $appName ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"
          integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;700;800&family=Rubik:wght@400;500;600;700&display=swap" rel="stylesheet">
    <?php $cssVersion = @filemtime(dirname(__DIR__, 3) . '/public/assets/css/app.css') ?: 1; ?>
    <link href="<?= e(url('assets/css/app.css?v=' . $cssVersion)) ?>" rel="stylesheet">
    <meta name="csrf-token" content="<?= e($csrf) ?>">
</head>
<body class="d-flex flex-column min-vh-100">

<nav class="navbar navbar-expand-lg gm-nav">
    <div class="container">
        <a class="navbar-brand fw-bold" href="<?= e(url('/')) ?>">
            <i class="bi bi-shop"></i> <?= $appName ?>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                aria-controls="mainNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="<?= e(url('/products')) ?>">Shop</a></li>
                <?php if ($user && !$isAdmin): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/delivery-board')) ?>"><i class="bi bi-truck"></i> Delivery Board</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/orders')) ?>">My Orders</a></li>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin')) ?>">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/products')) ?>">Manage Products</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/orders')) ?>">Manage Orders</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/runs')) ?>">Run Manifest</a></li>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/admin/lots')) ?>">Lots</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if ($user && !$isAdmin): ?>
                    <li class="nav-item">
                        <a class="nav-link position-relative" href="<?= e(url('/cart')) ?>">
                            <i class="bi bi-cart3"></i> Cart
                            <span id="cart-badge" class="badge rounded-pill text-bg-warning"><?= (int) $cartCount ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($user): ?>
                    <li class="nav-item"><span class="navbar-text me-2 fw-semibold">Hi, <?= e($user['name']) ?></span></li>
                    <li class="nav-item">
                        <form method="post" action="<?= e(url('/logout')) ?>" class="d-inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                            <button type="submit" class="btn btn-gm btn-gm-outline btn-sm">Log out</button>
                        </form>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?= e(url('/login')) ?>">Log in</a></li>
                    <li class="nav-item">
                        <a class="btn btn-gm btn-sm ms-lg-2" href="<?= e(url('/register')) ?>">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<main class="container py-4 flex-grow-1">
    <?php if ($user && !$isAdmin && $cartCount > 0): ?>
        <?php require dirname(__DIR__) . '/partials/nudge.php'; ?>
    <?php endif; ?>

    <?php foreach (flash_messages() as $msg): ?>
        <div class="alert alert-<?= $msg['type'] === 'error' ? 'danger' : e($msg['type']) ?> alert-dismissible fade show" role="alert">
            <?= e($msg['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endforeach; ?>

    <?= $content ?>
</main>

<footer class="gm-footer py-4 mt-auto">
    <div class="container d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="gm-footer-brand"><i class="bi bi-shop"></i> <?= $appName ?></span>
        <span>Your community store — fresh, local, delivered to your gate.</span>
        <span class="text-secondary">CS334 Applied Web Programming</span>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="<?= e(url('assets/js/cart.js')) ?>"></script>
</body>
</html>
