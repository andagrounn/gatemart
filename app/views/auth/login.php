<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3 text-center">Log in</h1>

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

                    <button type="submit" class="btn btn-success w-100">Log in</button>
                </form>

                <p class="text-center mt-3 mb-0">
                    New here? <a href="<?= e(url('/register')) ?>">Create an account</a>
                </p>
            </div>
        </div>
    </div>
</div>
