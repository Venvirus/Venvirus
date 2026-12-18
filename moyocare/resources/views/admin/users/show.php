<div class="page-head with-action">
    <div>
        <p class="crumb"><a href="<?= e(url('/admin/users')) ?>">Users</a></p>
        <h1><?= e($u['display_name']) ?> <span class="badge badge-<?= $u['account_status'] === 'active' ? 'ok' : 'stop' ?>"><?= e(status_label($u['account_status'])) ?></span></h1>
    </div>
    <?php if (can('users.edit')): ?><a class="btn" href="<?= e(url('/admin/users/' . $u['id'] . '/edit')) ?>">Edit</a><?php endif; ?>
</div>

<?php if ($credentials): ?>
<section class="panel credentials" aria-live="polite">
    <h2>Temporary sign-in details</h2>
    <p>Give these to <?= e($credentials['name']) ?> in person or by a trusted channel. This is the only time the password is shown.</p>
    <dl class="facts">
        <dt>Sign in with</dt><dd><?= e($credentials['identifier']) ?></dd>
        <dt>Temporary password</dt><dd><code id="temp-password"><?= e($credentials['password']) ?></code> <button type="button" class="btn btn-quiet" data-copy="temp-password">Copy</button></dd>
    </dl>
    <p class="hint">They will be asked to choose their own password at first sign-in.</p>
</section>
<?php endif; ?>

<div class="two-col">
    <section class="panel">
        <h2>Account</h2>
        <dl class="facts">
            <dt>Email</dt><dd><?= e($u['email'] ?: 'Not set') ?></dd>
            <dt>Phone</dt><dd><?= e($u['phone'] ?: 'Not set') ?></dd>
            <dt>Roles</dt><dd><?= e(implode(', ', array_column($roles, 'name')) ?: 'None') ?></dd>
            <dt>Created</dt><dd><?= e(local_time($u['created_at'])) ?></dd>
            <dt>Last sign-in</dt><dd><?= e(local_time($u['last_login_at']) ?: 'Never') ?></dd>
            <?php if ($patient): ?><dt>Patient number</dt><dd><?= e($patient['patient_number']) ?></dd><?php endif; ?>
        </dl>
    </section>

    <?php if ($staff): ?>
    <section class="panel">
        <h2>Staff profile</h2>
        <dl class="facts">
            <dt>Staff number</dt><dd><?= e($staff['staff_number']) ?></dd>
            <dt>Professional type</dt><dd><?= e(\MoyoCare\Controllers\Admin\UserController::PROFESSIONAL_TYPES[$staff['professional_type']] ?? $staff['professional_type']) ?></dd>
            <dt>Employment</dt><dd><?= e(ucfirst($staff['employment_type'])) ?></dd>
            <dt>Department</dt><dd><?= e($staff['department_name'] ?: 'Not assigned') ?></dd>
            <dt>Registration</dt><dd><?= e($staff['registration_number'] ? trim(($staff['registration_body'] ?? '') . ' ' . $staff['registration_number']) : 'Not recorded') ?></dd>
            <dt>Credentials</dt><dd><span class="badge badge-<?= $staff['verification_status'] === 'verified' ? 'ok' : 'wait' ?>"><?= e(ucfirst($staff['verification_status'])) ?></span></dd>
        </dl>
    </section>
    <?php endif; ?>
</div>

<?php if (can('users.suspend')): ?>
<section class="panel">
    <h2>Account actions</h2>
    <div class="actions">
        <?php if ($u['account_status'] === 'active'): ?>
            <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/status')) ?>" data-confirm="Suspend this account? The person is signed out on their next click.">
                <?= csrf_field() ?><input type="hidden" name="action" value="suspend">
                <button class="btn btn-danger" type="submit">Suspend account</button>
            </form>
        <?php else: ?>
            <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/status')) ?>">
                <?= csrf_field() ?><input type="hidden" name="action" value="activate">
                <button class="btn btn-primary" type="submit">Reactivate account</button>
            </form>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/admin/users/' . $u['id'] . '/reset-password')) ?>" data-confirm="Issue a new temporary password? The current password stops working.">
            <?= csrf_field() ?>
            <button class="btn" type="submit">Issue temporary password</button>
        </form>
    </div>
</section>
<?php endif; ?>

<?php if ($activity): ?>
<section class="panel">
    <h2>Recent activity</h2>
    <table class="table">
        <thead><tr><th>When</th><th>Event</th><th>By</th><th>From</th></tr></thead>
        <tbody>
        <?php foreach ($activity as $a): ?>
            <tr><td><?= e(local_time($a['created_at'])) ?></td><td><code><?= e($a['action']) ?></code></td><td><?= e($a['actor'] ?? 'System') ?></td><td><?= e($a['ip_address']) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php endif; ?>
