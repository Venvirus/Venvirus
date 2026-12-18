<h2>Choose a new password</h2>
<form method="post" action="<?= e(url('/reset-password/' . $token)) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="password">New password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="<?= (int) config('security.password_min_length') ?>" required autofocus>
        <p class="hint">At least <?= (int) config('security.password_min_length') ?> characters.</p>
        <?= field_error('password') ?>
    </div>
    <div class="field">
        <label for="password_confirmation">Confirm new password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Save new password</button>
</form>
