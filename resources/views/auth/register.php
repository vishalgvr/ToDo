<div class="card auth-card border-0">
    <div class="card-body p-4 p-sm-5">
        <div class="text-center mb-4">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="TaskFlow" width="48" height="48" class="mb-3">
            <h1 class="h4 fw-bold mb-1"><?= !empty($firstSetup) ? 'Set up TaskFlow' : 'Create account' ?></h1>
            <p class="text-muted small mb-0">
                <?= !empty($firstSetup) ? 'Create your personal workspace account' : 'Start organizing your tasks cleanly' ?>
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger small rounded-3 py-2 px-3">
                <i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('register')) ?>" novalidate>
            <?= \App\Core\Csrf::field() ?>

            <div class="mb-3">
                <label for="regName" class="form-label small fw-medium">Full name</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-person text-muted"></i></span>
                    <input type="text" id="regName" name="name" class="form-control" value="<?= e($oldName ?? '') ?>" placeholder="Your name" required autofocus autocomplete="name">
                </div>
            </div>

            <div class="mb-3">
                <label for="regEmail" class="form-label small fw-medium">Email address</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" id="regEmail" name="email" class="form-control" value="<?= e($oldEmail ?? '') ?>" placeholder="you@example.com" required autocomplete="email">
                </div>
            </div>

            <div class="mb-3">
                <label for="regPassword" class="form-label small fw-medium">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" id="regPassword" name="password" class="form-control" placeholder="At least 8 characters" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <div class="mb-4">
                <label for="regPasswordConfirm" class="form-label small fw-medium">Confirm password</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-shield-check text-muted"></i></span>
                    <input type="password" id="regPasswordConfirm" name="password_confirmation" class="form-control" placeholder="Re-enter password" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <button type="submit" class="btn btn-teal w-100 py-2 rounded-3 fw-semibold">
                <i class="bi bi-person-plus me-2"></i>Create Account
            </button>
        </form>

        <p class="text-center text-muted small mt-4 mb-0">
            Already have an account?
            <a href="<?= e(url('login')) ?>" class="fw-semibold text-decoration-none tf-link">Sign in</a>
        </p>
    </div>
</div>
