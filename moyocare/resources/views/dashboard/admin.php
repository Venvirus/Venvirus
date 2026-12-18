<?php
$stages = [
    ['Project foundation, database and migrations', 'done'],
    ['Authentication, roles and permissions', 'done'],
    ['Audit logging', 'done'],
    ['Patient management', 'next'],
    ['Staff and professional management', 'next'],
    ['Departments and services', 'later'],
    ['Appointment booking', 'later'],
    ['Walk-ins and queues', 'later'],
    ['Clinical encounters and records', 'later'],
    ['Billing and payments', 'later'],
];
$labels = ['done' => 'Built', 'next' => 'Up next', 'later' => 'Planned'];
?>
<div class="page-head">
    <h1>Good <?= (int) local_time(utc_now(), 'G') < 12 ? 'morning' : ((int) local_time(utc_now(), 'G') < 17 ? 'afternoon' : 'evening') ?>, <?= e(explode(' ', $user['display_name'])[0]) ?></h1>
    <p class="lead">Here is where MoyoCare stands today.</p>
</div>

<div class="two-col">
    <section class="panel">
        <h2>Today at MoyoCare</h2>
        <dl class="ledger">
            <div><dt>Active accounts</dt><dd><?= (int) $counts['users_active'] ?></dd></div>
            <div><dt>Patients registered</dt><dd><?= (int) $counts['patients'] ?></dd></div>
            <div><dt>Active staff and contractors</dt><dd><?= (int) $counts['staff'] ?></dd></div>
            <div><dt>Staff awaiting credential verification</dt><dd class="<?= $counts['staff_unverified'] > 0 ? 'attention' : '' ?>"><?= (int) $counts['staff_unverified'] ?></dd></div>
            <div><dt>Suspended accounts</dt><dd><?= (int) $counts['users_suspended'] ?></dd></div>
            <div><dt>New accounts in the last 7 days</dt><dd><?= (int) $counts['registered_week'] ?></dd></div>
        </dl>
        <?php if (can('users.create')): ?>
            <p><a class="btn btn-primary" href="<?= e(url('/admin/users/create')) ?>">Add a staff account</a></p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>Build progress</h2>
        <ol class="progress-list">
            <?php foreach ($stages as [$name, $state]): ?>
                <li class="state-<?= e($state) ?>"><span><?= e($name) ?></span><em><?= e($labels[$state]) ?></em></li>
            <?php endforeach; ?>
        </ol>
    </section>
</div>

<?php if (isset($recent)): ?>
<section class="panel">
    <div class="panel-head"><h2>Recent activity</h2><a href="<?= e(url('/admin/audit')) ?>">Open audit log</a></div>
    <?php if (!$recent): ?>
        <p class="empty">Nothing has been recorded yet.</p>
    <?php else: ?>
    <table class="table">
        <thead><tr><th>When</th><th>Who</th><th>What</th></tr></thead>
        <tbody>
        <?php foreach ($recent as $r): ?>
            <tr><td><?= e(local_time($r['created_at'])) ?></td><td><?= e($r['display_name'] ?? 'System or signed out') ?></td><td><code><?= e($r['action']) ?></code></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>
<?php endif; ?>
