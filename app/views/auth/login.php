<div class="row justify-content-center">
    <div class="col-md-9 col-lg-8 col-xl-7">
        <div class="card gm-auth-card">
            <div class="row g-0">
                <div class="col-md-5 gm-auth-art d-none d-md-flex align-items-center justify-content-center p-4">
                    <div class="text-center">
                        <img src="<?= e(url('assets/img/products/hero-basket.svg')) ?>"
                             alt="Market basket of fresh groceries" class="img-fluid rounded-4">
                        <p class="fw-bold mt-3 mb-0">Fresh groceries,<br>delivered inside the gate.</p>
                    </div>
                </div>
                <div class="col-md-7">
                    <div class="card-body p-4 p-lg-5">
                        <p class="gm-section-tag mb-1">Welcome back</p>
                        <h1 class="h2 mb-4">Log In</h1>

                        <?php if (!empty($error)): ?>
                            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                        <?php endif; ?>

                        <form method="post" action="<?= e(url('/login')) ?>" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">

                            <div class="mb-3">
                                <label for="email" class="form-label">Email address</label>
                                <input type="email" class="form-control" id="email" name="email"
                                       value="<?= e(old('email')) ?>" required autofocus>
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>

                            <button type="submit" class="btn btn-gm w-100">
                                Log in <i class="bi bi-arrow-right"></i>
                            </button>
                        </form>

                        <p class="text-center mt-4 mb-0">
                            New here? <a href="<?= e(url('/register')) ?>" class="fw-semibold">Create an account</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
