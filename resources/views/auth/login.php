<div class="card auth-card border-0">
    <div class="card-body p-4 p-sm-5">
        <div class="text-center mb-4">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="TaskFlow" width="48" height="48" class="mb-3">
            <h1 class="h4 fw-bold mb-1">Welcome back</h1>
            <p class="text-muted small mb-0">Sign in to your TaskFlow workspace</p>
        </div>

        <?php if (!empty($firstSetup)): ?>
            <div class="alert alert-info small rounded-3 py-2 px-3">
                <i class="bi bi-stars me-1"></i> No account exists yet.
                <a href="<?= e(url('register')) ?>" class="fw-semibold alert-link">Create your account</a> to get started.
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger small rounded-3 py-2 px-3">
                <i class="bi bi-exclamation-circle me-1"></i><?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success small rounded-3 py-2 px-3">
                <i class="bi bi-check-circle me-1"></i><?= e($success) ?>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login')) ?>" novalidate>
            <?= \App\Core\Csrf::field() ?>

            <div class="mb-3">
                <label for="loginEmail" class="form-label small fw-medium">Email address</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-envelope text-muted"></i></span>
                    <input type="email" id="loginEmail" name="email" class="form-control" value="<?= e($oldEmail ?? '') ?>" placeholder="you@example.com" required autofocus autocomplete="email">
                </div>
            </div>

            <div class="mb-4">
                <label for="loginPassword" class="form-label small fw-medium">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" id="loginPassword" name="password" class="form-control" placeholder="Enter your password" required autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn btn-teal w-100 py-2 rounded-3 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
            </button>
        </form>

        <?php if (!empty($canRegister)): ?>
            <p class="text-center text-muted small mt-4 mb-0">
                <?= !empty($firstSetup) ? 'First time here?' : "Don't have an account?" ?>
                <a href="<?= e(url('register')) ?>" class="fw-semibold text-decoration-none tf-link">Create account</a>
            </p>
        <?php endif; ?>
    </div>
</div>
