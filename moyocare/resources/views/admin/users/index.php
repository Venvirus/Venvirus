<div class="page-head with-action">
    <h1>Users</h1>
    <?php if (can('users.create')): ?><a class="btn btn-primary" href="<?= e(url('/admin/users/create')) ?>">Add staff account</a><?php endif; ?>
</div>

<form class="filters" method="get" action="<?= e(url('/admin/users')) ?>">
    <div class="field"><label for="q">Search</label><input id="q" name="q" type="search" value="<?= e($filter['q']) ?>" placeholder="Name, email or phone"></div>
    <div class="field"><label for="role">Role</label>
        <select id="role" name="role"><option value="">All roles</option>
            <?php foreach ($roles as $r): ?><option value="<?= (int) $r['id'] ?>"<?= $filter['role'] === (string) $r['id'] ? ' selected' : '' ?>><?= e($r['name']) ?></option><?php endforeach; ?>
        </select></div>
    <div class="field"><label for="status">Status</label>
        <select id="status" name="status"><option value="">Any status</option>
            <option value="active"<?= $filter['status'] === 'active' ? ' selected' : '' ?>>Active</option>
            <option value="suspended"<?= $filter['status'] === 'suspended' ? ' selected' : '' ?>>Suspended</option>
        </select></div>
    <button class="btn" type="submit">Filter</button>
</form>

<?php if (!$page['items']): ?>
    <p class="empty">No accounts match those filters.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Name</th><th>Contact</th><th>Roles</th><th>Status</th><th>Last sign-in</th></tr></thead>
    <tbody>
    <?php foreach ($page['items'] as $u): ?>
        <tr>
            <td><a href="<?= e(url('/admin/users/' . $u['id'])) ?>"><?= e($u['display_name']) ?></a></td>
            <td><?= e($u['email'] ?: '') ?><?= $u['email'] && $u['phone'] ? '<br>' : '' ?><?= e($u['phone'] ?: '') ?></td>
            <td><?= e($u['role_names'] ?: 'None') ?></td>
            <td><span class="badge badge-<?= $u['account_status'] === 'active' ? 'ok' : 'stop' ?>"><?= e(status_label($u['account_status'])) ?></span></td>
            <td><?= e(local_time($u['last_login_at']) ?: 'Never') ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $pagePath = '/admin/users'; $pageQuery = $filter; include __DIR__ . '/../../partials/pagination.php'; ?>
<?php endif; ?>
