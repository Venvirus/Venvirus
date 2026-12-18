<h2>Create your patient account</h2>
<p class="lead">Free to register. You can book, request a home visit and see your records once clinical services open.</p>
<form method="post" action="<?= e(url('/register')) ?>" novalidate>
    <?= csrf_field() ?>
    <div class="grid-2">
        <div class="field">
            <label for="first_name">First name</label>
            <input id="first_name" name="first_name" type="text" autocomplete="given-name" value="<?= e(old('first_name')) ?>" required>
            <?= field_error('first_name') ?>
        </div>
        <div class="field">
            <label for="last_name">Last name</label>
            <input id="last_name" name="last_name" type="text" autocomplete="family-name" value="<?= e(old('last_name')) ?>" required>
            <?= field_error('last_name') ?>
        </div>
    </div>
    <div class="field">
        <label for="phone">Phone number</label>
        <input id="phone" name="phone" type="tel" autocomplete="tel" placeholder="0991 234 567" value="<?= e(old('phone')) ?>">
        <?= field_error('phone') ?>
    </div>
    <div class="field">
        <label for="email">Email address <span class="hint">(optional if you gave a phone number)</span></label>
        <input id="email" name="email" type="email" autocomplete="email" value="<?= e(old('email')) ?>">
        <?= field_error('email') ?>
    </div>
    <div class="grid-2">
        <div class="field">
            <label for="date_of_birth">Date of birth <span class="hint">(optional)</span></label>
            <input id="date_of_birth" name="date_of_birth" type="date" max="<?= e(gmdate('Y-m-d')) ?>" value="<?= e(old('date_of_birth')) ?>">
            <?= field_error('date_of_birth') ?>
        </div>
        <div class="field">
            <label for="sex">Sex <span class="hint">(optional)</span></label>
            <select id="sex" name="sex">
                <option value="">Prefer not to say</option>
                <?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $v => $l): ?>
                    <option value="<?= e($v) ?>"<?= old('sex') === $v ? ' selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="new-password" minlength="<?= (int) config('security.password_min_length') ?>" required>
        <p class="hint">At least <?= (int) config('security.password_min_length') ?> characters. A few random words work well.</p>
        <?= field_error('password') ?>
    </div>
    <div class="field">
        <label for="password_confirmation">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
    </div>
    <div class="field check">
        <input id="consent" name="consent" type="checkbox" value="1"<?= old('consent') ? ' checked' : '' ?>>
        <label for="consent">I agree that MoyoCare may store and use my personal and health information to provide my care, and I have read the privacy notice.</label>
        <?= field_error('consent') ?>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Create account</button>
</form>
<p class="auth-links">Already registered? <a href="<?= e(url('/login')) ?>">Sign in</a></p>
