<div class="page-head"><h1>Roles and permissions</h1><p class="lead">What each role can do. A person can hold more than one role and gets the combined permissions.</p></div>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>Role</th><th>Purpose</th><th>People</th><th>Permissions</th></tr></thead>
    <tbody>
    <?php foreach ($roles as $r): ?>
        <tr>
            <td><a href="<?= e(url('/admin/roles/' . $r['id'])) ?>"><?= e($r['name']) ?></a></td>
            <td><?= e($r['description']) ?></td>
            <td><?= (int) $r['user_count'] ?></td>
            <td><?= (int) $r['permission_count'] ?> of <?= (int) $total ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
