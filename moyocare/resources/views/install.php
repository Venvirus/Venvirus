<?php if (!empty($locked)): ?>
    <h2>Already installed</h2>
    <p>MoyoCare has been set up. For safety this page is now closed.</p>
    <p><a class="btn btn-primary" href="<?= e(url('/login')) ?>">Go to sign in</a></p>
<?php else: ?>
    <h2>Set up MoyoCare</h2>
    <p class="lead">This creates the database, loads the roles and permissions, and makes your first administrator.</p>

    <ul class="tool-list">
        <?php foreach ($checks as [$label, $ok, $help]): ?>
            <li><span><?= e($label) ?></span><em><?= $ok ? 'OK' : e($help) ?></em></li>
        <?php endforeach; ?>
    </ul>

    <?php if (error_for('general')): ?><div class="notice notice-error" role="alert"><?= e(error_for('general')) ?></div><?php endif; ?>

    <?php if ($ready): ?>
    <form method="post" action="" novalidate>
        <?= csrf_field() ?>
        <h3>Database</h3>
        <div class="grid-2">
            <div class="field"><label for="db_host">Host</label><input id="db_host" name="db_host" type="text" value="<?= e(old('db_host', $defaults['db_host'])) ?>"><?= field_error('db_host') ?></div>
            <div class="field"><label for="db_port">Port</label><input id="db_port" name="db_port" type="text" value="<?= e(old('db_port', $defaults['db_port'])) ?>"><?= field_error('db_port') ?></div>
        </div>
        <div class="field"><label for="db_name">Database name</label><input id="db_name" name="db_name" type="text" value="<?= e(old('db_name', $defaults['db_name'])) ?>"><?= field_error('db_name') ?></div>
        <div class="grid-2">
            <div class="field"><label for="db_user">User</label><input id="db_user" name="db_user" type="text" value="<?= e(old('db_user', $defaults['db_user'])) ?>"><?= field_error('db_user') ?></div>
            <div class="field"><label for="db_pass">Password</label><input id="db_pass" name="db_pass" type="password" autocomplete="off"><p class="hint">WAMP's root user has no password by default.</p><?= field_error('db_pass') ?></div>
        </div>

        <h3>First administrator</h3>
        <div class="field"><label for="admin_name">Full name</label><input id="admin_name" name="admin_name" type="text" value="<?= e(old('admin_name')) ?>"><?= field_error('admin_name') ?></div>
        <div class="field"><label for="admin_email">Email address</label><input id="admin_email" name="admin_email" type="email" value="<?= e(old('admin_email')) ?>"><?= field_error('admin_email') ?></div>
        <div class="field"><label for="admin_password">Password</label><input id="admin_password" name="admin_password" type="password" autocomplete="new-password"><?= field_error('admin_password') ?></div>
        <div class="field"><label for="admin_password_confirmation">Confirm password</label><input id="admin_password_confirmation" name="admin_password_confirmation" type="password" autocomplete="new-password"></div>
        <button class="btn btn-primary btn-block" type="submit">Install MoyoCare</button>
    </form>
    <?php else: ?>
        <div class="notice notice-error" role="alert">Fix the items above, then reload this page.</div>
    <?php endif; ?>
<?php endif; ?>
