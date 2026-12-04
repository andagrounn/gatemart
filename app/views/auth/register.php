<div class="row justify-content-center">
    <div class="col-md-8 col-lg-6">
        <div class="card gm-auth-card">
            <div class="card-body p-4 p-lg-5">
                <p class="gm-section-tag mb-1 text-center">Join the community store</p>
                <h1 class="h2 mb-2 text-center">Create Your Account</h1>
                <p class="text-muted text-center">Residents only — your unit number is where we deliver.</p>

                <form method="post" action="<?= e(url('/register')) ?>" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e(\App\Core\Csrf::token()) ?>">

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                               id="name" name="name" value="<?= e(old('name')) ?>" required maxlength="100">
                        <?php if (isset($errors['name'])): ?>
                            <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                               id="email" name="email" value="<?= e(old('email')) ?>" required maxlength="190">
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row">
                        <div class="col-sm-6 mb-3">
                            <label for="lot_id" class="form-label">Your lot</label>
                            <select class="form-select <?= isset($errors['lot_id']) ? 'is-invalid' : '' ?>"
                                    id="lot_id" name="lot_id" required>
                                <option value="">Choose your lot…</option>
                                <?php
                                $currentPhase = null;
                                foreach ($availableLots as $lot):
                                    if ($currentPhase !== $lot['phase']):
                                        if ($currentPhase !== null): ?></optgroup><?php endif; ?>
                                        <optgroup label="Phase <?= (int) $lot['phase'] ?>">
                                        <?php $currentPhase = $lot['phase'];
                                    endif; ?>
                                    <option value="<?= (int) $lot['id'] ?>" <?= old('lot_id') === (string) $lot['id'] ? 'selected' : '' ?>>
                                        <?= e(lot_label((int) $lot['phase'], (int) $lot['lot_number'])) ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if ($currentPhase !== null): ?></optgroup><?php endif; ?>
                            </select>
                            <?php if (isset($errors['lot_id'])): ?>
                                <div class="invalid-feedback"><?= e($errors['lot_id']) ?></div>
                            <?php else: ?>
                                <div class="form-text">Only unclaimed community lots are listed — one account per lot.</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-sm-6 mb-3">
                            <label for="phone" class="form-label">Phone <span class="text-muted">(optional)</span></label>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                                   id="phone" name="phone" value="<?= e(old('phone')) ?>" maxlength="30">
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                               id="password" name="password" required minlength="8"
                               aria-describedby="passwordHelp">
                        <div id="passwordHelp" class="form-text">At least 8 characters.</div>
                        <?php if (isset($errors['password'])): ?>
                            <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirm" class="form-label">Confirm password</label>
                        <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                               id="password_confirm" name="password_confirm" required minlength="8">
                        <?php if (isset($errors['password_confirm'])): ?>
                            <div class="invalid-feedback"><?= e($errors['password_confirm']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-gm w-100">
                        Create account <i class="bi bi-arrow-right"></i>
                    </button>
                </form>

                <p class="text-center mt-4 mb-0">
                    Already registered? <a href="<?= e(url('/login')) ?>" class="fw-semibold">Log in</a>
                </p>
            </div>
        </div>
    </div>
</div>
