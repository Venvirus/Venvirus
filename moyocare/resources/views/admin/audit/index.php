<div class="page-head"><h1>Audit log</h1><p class="lead">Every sign-in, account change and permission change. Entries cannot be edited or deleted.</p></div>

<form class="filters" method="get" action="<?= e(url('/admin/audit')) ?>">
    <div class="field"><label for="action">Event starts with</label>
        <input id="action" name="action" type="text" list="areas" value="<?= e($filter['action']) ?>" placeholder="for example user. or auth.">
        <datalist id="areas"><?php foreach ($actions as $a): ?><option value="<?= e($a['area']) ?>."><?php endforeach; ?></datalist></div>
    <div class="field"><label for="user">Person</label><input id="user" name="user" type="search" value="<?= e($filter['user']) ?>" placeholder="Name or email"></div>
    <div class="field"><label for="from">From</label><input id="from" name="from" type="date" value="<?= e($filter['from']) ?>"></div>
    <div class="field"><label for="to">To</label><input id="to" name="to" type="date" value="<?= e($filter['to']) ?>"></div>
    <button class="btn" type="submit">Filter</button>
</form>

<?php if (!$page['items']): ?>
    <p class="empty">No entries match those filters.</p>
<?php else: ?>
<div class="table-wrap">
<table class="table">
    <thead><tr><th>When</th><th>Person</th><th>Event</th><th>Record</th><th>From</th></tr></thead>
    <tbody>
    <?php foreach ($page['items'] as $a): ?>
        <tr>
            <td><?= e(local_time($a['created_at'], 'd M Y, H:i:s')) ?></td>
            <td><?= e($a['display_name'] ?? 'Signed out or system') ?></td>
            <td><code><?= e($a['action']) ?></code>
                <?php if ($a['old_values'] || $a['new_values']): ?>
                    <details><summary>Details</summary>
                        <?php if ($a['old_values']): ?><p class="hint">Before</p><pre><?= e(json_encode(json_decode($a['old_values'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre><?php endif; ?>
                        <?php if ($a['new_values']): ?><p class="hint">After</p><pre><?= e(json_encode(json_decode($a['new_values'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre><?php endif; ?>
                    </details>
                <?php endif; ?></td>
            <td><?= e(trim(($a['entity_type'] ?? '') . ' ' . ($a['entity_id'] ?? ''))) ?></td>
            <td><?= e($a['ip_address']) ?></td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php $pagePath = '/admin/audit'; $pageQuery = $filter; include __DIR__ . '/../../partials/pagination.php'; ?>
<?php endif; ?>
