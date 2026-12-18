<?php
$verified = ($staff['verification_status'] ?? '') === 'verified';
$tools = [
    'appointments.view_all' => 'Appointments',
    'queue.manage'          => 'Patient queue',
    'triage.record'         => 'Triage and vital signs',
    'encounters.manage'     => 'Consultations',
    'prescriptions.create'  => 'Prescriptions',
    'prescriptions.dispense'=> 'Dispensing',
    'lab.request'           => 'Laboratory requests',
    'lab.manage'            => 'Laboratory results',
    'homevisits.dispatch'   => 'Home visit dispatch',
    'homevisits.attend'     => 'My home visits',
    'transport.manage'      => 'Transport requests',
    'billing.view'          => 'Billing',
    'reports.view'          => 'Reports',
];
?>
<div class="page-head">
    <h1>Welcome, <?= e(explode(' ', $user['display_name'])[0]) ?></h1>
    <p class="lead"><?= e(implode(', ', array_column($user['roles'], 'name'))) ?></p>
</div>

<?php if (!$verified): ?>
    <div class="notice notice-info" role="status">Your professional credentials are awaiting verification. Clinical work on the platform opens once the clinic manager has verified them.</div>
<?php endif; ?>

<div class="two-col">
    <section class="panel">
        <h2>Your profile</h2>
        <dl class="facts">
            <dt>Staff number</dt><dd><?= e($staff['staff_number']) ?></dd>
            <dt>Department</dt><dd><?= e($staff['department_name'] ?: 'Not assigned') ?></dd>
            <dt>Employment</dt><dd><?= e(ucfirst($staff['employment_type'])) ?></dd>
            <dt>Registration</dt><dd><?= e($staff['registration_number'] ? trim(($staff['registration_body'] ?? '') . ' ' . $staff['registration_number']) : 'Not recorded') ?></dd>
            <dt>Credentials</dt><dd><span class="badge badge-<?= $verified ? 'ok' : 'wait' ?>"><?= $verified ? 'Verified' : 'Awaiting verification' ?></span></dd>
        </dl>
    </section>
    <section class="panel">
        <h2>Your work areas</h2>
        <ul class="tool-list">
            <?php $shown = 0; foreach ($tools as $perm => $label): if (!can($perm)) { continue; } $shown++; ?>
                <li><span><?= e($label) ?></span><em>Opens in a later sprint</em></li>
            <?php endforeach; ?>
            <?php if ($shown === 0): ?><li class="empty">No work areas are assigned to your role yet.</li><?php endif; ?>
        </ul>
    </section>
</div>
