<h2>Sign in</h2>
<form method="post" action="<?= e(url('/login')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="identifier">Email or phone number</label>
        <input id="identifier" name="identifier" type="text" autocomplete="username" value="<?= e(old('identifier')) ?>" required autofocus>
        <?= field_error('identifier') ?>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <div class="password-row">
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="button" class="btn btn-quiet" data-show-password="password">Show</button>
        </div>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
</form>
<p class="auth-links"><a href="<?= e(url('/forgot-password')) ?>">Forgot your password?</a></p>
<p class="auth-links">New patient? <a href="<?= e(url('/register')) ?>">Create an account</a></p>
