<h2>Reset your password</h2>
<p class="lead">Enter the email or phone number on your account and we will send a reset link.</p>
<form method="post" action="<?= e(url('/forgot-password')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="identifier">Email or phone number</label>
        <input id="identifier" name="identifier" type="text" autocomplete="username" required autofocus>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Send reset link</button>
</form>
<p class="auth-links"><a href="<?= e(url('/login')) ?>">Back to sign in</a></p>
