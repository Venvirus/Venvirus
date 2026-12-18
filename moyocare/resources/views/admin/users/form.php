<?php
$isEdit = $u !== null;
$val = static fn (string $k, $fallback = '') => old($k, $fallback);
$selectedRoles = old('role_ids', $selected);
$selectedRoles = array_map('strval', is_array($selectedRoles) ? $selectedRoles : []);
$action = $isEdit ? url('/admin/users/' . $u['id']) : url('/admin/users');
?>
<div class="page-head">
    <p class="crumb"><a href="<?= e(url('/admin/users')) ?>">Users</a></p>
    <h1><?= e($title) ?></h1>
</div>

<form method="post" action="<?= e($action) ?>" class="stack" novalidate data-staff-form>
    <?= csrf_field() ?>
    <section class="panel">
        <h2>Sign-in details</h2>
        <div class="field">
            <label for="display_name">Full name</label>
            <input id="display_name" name="display_name" type="text" value="<?= e($val('display_name', $u['display_name'] ?? '')) ?>" required>
            <?= field_error('display_name') ?>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="email">Email address</label>
                <input id="email" name="email" type="email" value="<?= e($val('email', $u['email'] ?? '')) ?>">
                <?= field_error('email') ?>
            </div>
            <div class="field">
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" placeholder="0991 234 567" value="<?= e($val('phone', $u['phone'] ?? '')) ?>">
                <?= field_error('phone') ?>
            </div>
        </div>
        <?php if (!$isEdit): ?><p class="hint">A temporary password is generated for you. The person must change it at first sign-in.</p><?php endif; ?>
    </section>

    <section class="panel">
        <h2>Roles</h2>
        <?php if (!$canAssign): ?>
            <p class="hint">You can edit details but not roles.</p>
        <?php endif; ?>
        <fieldset class="role-grid"<?= $canAssign ? '' : ' disabled' ?>>
            <legend class="visually-hidden">Roles</legend>
            <?php foreach ($roles as $r): ?>
                <label class="role-option">
                    <input type="checkbox" name="role_ids[]" value="<?= (int) $r['id'] ?>" data-staff-role="<?= (int) $r['is_staff_role'] ?>"<?= in_array((string) $r['id'], $selectedRoles, true) ? ' checked' : '' ?>>
                    <span><strong><?= e($r['name']) ?></strong><small><?= e($r['description']) ?></small></span>
                </label>
            <?php endforeach; ?>
        </fieldset>
        <?= field_error('role_ids') ?>
    </section>

    <section class="panel" data-staff-fields>
        <h2>Staff profile</h2>
        <p class="hint">Credentials start as "pending". The clinic manager verifies them before the person can do clinical work.</p>
        <div class="grid-2">
            <div class="field">
                <label for="professional_type">Professional type</label>
                <select id="professional_type" name="professional_type">
                    <option value="">Choose</option>
                    <?php foreach ($types as $k => $label): ?><option value="<?= e($k) ?>"<?= $val('professional_type', $staff['professional_type'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
                <?= field_error('professional_type') ?>
            </div>
            <div class="field">
                <label for="employment_type">Employment</label>
                <select id="employment_type" name="employment_type">
                    <option value="">Choose</option>
                    <?php foreach (['employed' => 'Employed by MoyoCare', 'contracted' => 'Contracted'] as $k => $label): ?><option value="<?= e($k) ?>"<?= $val('employment_type', $staff['employment_type'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
                </select>
                <?= field_error('employment_type') ?>
            </div>
        </div>
        <div class="field">
            <label for="department_id">Department</label>
            <select id="department_id" name="department_id">
                <option value="">Not assigned</option>
                <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) $val('department_id', $staff['department_id'] ?? '') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
            </select>
            <?= field_error('department_id') ?>
        </div>
        <div class="grid-2">
            <div class="field">
                <label for="registration_body">Registration body <span class="hint">(for example Medical Council of Malawi)</span></label>
                <input id="registration_body" name="registration_body" type="text" value="<?= e($val('registration_body', $staff['registration_body'] ?? '')) ?>">
                <?= field_error('registration_body') ?>
            </div>
            <div class="field">
                <label for="registration_number">Registration or licence number</label>
                <input id="registration_number" name="registration_number" type="text" value="<?= e($val('registration_number', $staff['registration_number'] ?? '')) ?>">
                <?= field_error('registration_number') ?>
            </div>
        </div>
    </section>

    <div class="actions">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create account' ?></button>
        <a class="btn btn-quiet" href="<?= e(url($isEdit ? '/admin/users/' . $u['id'] : '/admin/users')) ?>">Cancel</a>
    </div>
</form>
