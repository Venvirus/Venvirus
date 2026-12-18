<div class="page-head"><h1>My account</h1></div>
<div class="two-col">
    <section class="panel">
        <h2>Your details</h2>
        <dl class="facts">
            <dt>Name</dt><dd><?= e($user['display_name']) ?></dd>
            <dt>Email</dt><dd><?= e($user['email'] ?: 'Not set') ?></dd>
            <dt>Phone</dt><dd><?= e($user['phone'] ?: 'Not set') ?></dd>
            <dt>Roles</dt><dd><?= e(implode(', ', array_column($user['roles'], 'name'))) ?></dd>
            <dt>Last sign-in</dt><dd><?= e(local_time($user['last_login_at']) ?: 'This is your first sign-in') ?></dd>
        </dl>
    </section>
    <section class="panel">
        <h2><?= !empty($user['must_change_password']) ? 'Choose a new password' : 'Change password' ?></h2>
        <form method="post" action="<?= e(url('/account/password')) ?>" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="current_password"><?= !empty($user['must_change_password']) ? 'Temporary password' : 'Current password' ?></label>
                <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
                <?= field_error('current_password') ?>
            </div>
            <div class="field">
                <label for="password">New password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="<?= (int) config('security.password_min_length') ?>" required>
                <p class="hint">At least <?= (int) config('security.password_min_length') ?> characters.</p>
                <?= field_error('password') ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary" type="submit">Save password</button>
        </form>
    </section>
</div>
