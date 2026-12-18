<?php
use MoyoCare\Core\Session;
$flash = Session::pullFlash();
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'MoyoCare') ?> | MoyoCare</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="auth">
<div class="auth-wrap">
    <section class="auth-brand">
        <a class="brand" href="<?= e(url('/')) ?>">
            <svg class="brand-mark" viewBox="0 0 40 20" aria-hidden="true"><polyline points="0,10 9,10 13,2 19,18 24,6 28,10 40,10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>MoyoCare</span>
        </a>
        <h1>Healthcare, wherever you are.</h1>
        <p>See a clinician at our clinic, by video, or at your door. One record follows you through all three.</p>
        <svg class="pulse" viewBox="0 0 600 80" aria-hidden="true" preserveAspectRatio="none"><polyline points="0,40 150,40 175,40 195,8 225,72 250,22 270,40 420,40 445,40 465,14 490,66 510,40 600,40" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </section>
    <main class="auth-panel" id="main">
        <?php foreach ($flash as $type => $messages): foreach ($messages as $m): ?>
            <div class="notice notice-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($m) ?></div>
        <?php endforeach; endforeach; ?>
        <?= $content ?>
    </main>
</div>
</body>
</html>
