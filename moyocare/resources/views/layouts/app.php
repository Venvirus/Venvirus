<?php
use MoyoCare\Core\Auth;
use MoyoCare\Core\Session;

$user = Auth::user();
$flash = Session::pullFlash();
$nav = [
    ['label' => 'Dashboard', 'path' => '/dashboard', 'perm' => null],
    ['label' => 'Users', 'path' => '/admin/users', 'perm' => 'users.view', 'group' => 'Administration'],
    ['label' => 'Roles and permissions', 'path' => '/admin/roles', 'perm' => 'roles.view', 'group' => 'Administration'],
    ['label' => 'Audit log', 'path' => '/admin/audit', 'perm' => 'audit.view', 'group' => 'Administration'],
    ['label' => 'My account', 'path' => '/account/password', 'perm' => null, 'group' => 'Your account'],
];
$lastGroup = null;
?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'MoyoCare') ?> | MoyoCare</title>
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="app">
<a class="skip" href="#main">Skip to content</a>
<div class="shell">
    <aside class="sidebar" id="sidebar" aria-label="Main navigation">
        <a class="brand" href="<?= e(url('/dashboard')) ?>">
            <svg class="brand-mark" viewBox="0 0 40 20" aria-hidden="true"><polyline points="0,10 9,10 13,2 19,18 24,6 28,10 40,10" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <span>MoyoCare</span>
        </a>
        <nav>
            <?php foreach ($nav as $item):
                if ($item['perm'] && !can($item['perm'])) { continue; }
                $group = $item['group'] ?? null;
                if ($group !== $lastGroup) { echo '<p class="nav-group">' . e((string) $group) . '</p>'; $lastGroup = $group; }
            ?>
                <a class="nav-link<?= is_active_path($item['path']) ? ' is-active' : '' ?>" href="<?= e(url($item['path'])) ?>"<?= is_active_path($item['path']) ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot">
            <span class="avatar" aria-hidden="true"><?= e(initials($user['display_name'])) ?></span>
            <div>
                <strong><?= e($user['display_name']) ?></strong>
                <small><?= e(implode(', ', array_column($user['roles'], 'name'))) ?></small>
            </div>
        </div>
    </aside>

    <div class="main-col">
        <header class="topbar">
            <button class="menu-toggle" type="button" data-toggle-sidebar aria-controls="sidebar" aria-expanded="false">Menu</button>
            <span class="topbar-title"><?= e($title ?? '') ?></span>
            <form method="post" action="<?= e(url('/logout')) ?>" class="inline-form">
                <?= csrf_field() ?>
                <button class="btn btn-quiet" type="submit">Sign out</button>
            </form>
        </header>
        <main id="main" class="content" tabindex="-1">
            <?php foreach ($flash as $type => $messages): foreach ($messages as $m): ?>
                <div class="notice notice-<?= e($type) ?>" role="<?= $type === 'error' ? 'alert' : 'status' ?>"><?= e($m) ?></div>
            <?php endforeach; endforeach; ?>
            <?= $content ?>
        </main>
        <footer class="app-foot">MoyoCare. Times are shown in Malawi time (CAT).</footer>
    </div>
</div>
</body>
</html>
