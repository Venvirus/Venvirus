<div class="error-page">
    <p class="error-code"><?= (int) $status ?></p>
    <h1><?= e($title) ?></h1>
    <p><?= e($message) ?></p>
    <p><a class="btn btn-primary" href="<?= e(url(\MoyoCare\Core\Auth::check() ? '/dashboard' : '/login')) ?>"><?= \MoyoCare\Core\Auth::check() ? 'Back to dashboard' : 'Go to sign in' ?></a></p>
</div>
