<div class="card auth-card border-0 text-center">
    <div class="card-body p-5">
        <div class="display-5 text-danger mb-2"><i class="bi bi-exclamation-triangle"></i></div>
        <h1 class="h5 fw-bold mb-2">Something went wrong</h1>
        <p class="text-muted small mb-4"><?= e($message ?? 'An unexpected error occurred.') ?></p>
        <a href="<?= e(url('/')) ?>" class="btn btn-teal rounded-3 px-4">Try Again</a>
    </div>
</div>
