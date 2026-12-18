<div class="page-head">
    <p class="crumb"><a href="<?= e(url('/admin/roles')) ?>">Roles and permissions</a></p>
    <h1><?= e($role['name']) ?></h1>
    <p class="lead"><?= e($role['description']) ?></p>
</div>
<?php if ($role['slug'] === 'super_admin'): ?>
    <div class="notice notice-info" role="note">Platform administrators are deliberately kept out of patient clinical records, and always keep the permissions needed to manage access.</div>
<?php endif; ?>

<?php if (can('roles.manage')): ?>
<form method="post" action="<?= e(url('/admin/roles/' . $role['id'])) ?>" class="stack">
    <?= csrf_field() ?>
<?php endif; ?>
    <?php foreach ($grouped as $module => $items): ?>
    <fieldset class="panel perm-group">
        <legend><?= e($module) ?></legend>
        <?php foreach ($items as $p):
            $isLocked = in_array($p['slug'], $locked, true);
            $isBlocked = in_array($p['slug'], $blocked, true);
            $checked = ($isLocked || (!$isBlocked && in_array((int) $p['id'], $granted, true)));
        ?>
            <label class="perm-option">
                <input type="checkbox" name="permission_ids[]" value="<?= (int) $p['id'] ?>"<?= $checked ? ' checked' : '' ?><?= ($isLocked || $isBlocked || !can('roles.manage')) ? ' disabled' : '' ?>>
                <span><strong><?= e($p['description']) ?></strong>
                    <small><code><?= e($p['slug']) ?></code><?= $isLocked ? ' Always on for this role.' : '' ?><?= $isBlocked ? ' Not available to this role.' : '' ?></small></span>
            </label>
            <?php if ($isLocked && $checked): ?><input type="hidden" name="permission_ids[]" value="<?= (int) $p['id'] ?>"><?php endif; ?>
        <?php endforeach; ?>
    </fieldset>
    <?php endforeach; ?>
<?php if (can('roles.manage')): ?>
    <div class="actions">
        <button class="btn btn-primary" type="submit">Save permissions</button>
        <a class="btn btn-quiet" href="<?= e(url('/admin/roles')) ?>">Cancel</a>
    </div>
</form>
<?php endif; ?>
