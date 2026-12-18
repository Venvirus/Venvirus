<div class="page-head">
    <h1>Hello, <?= e(explode(' ', $user['display_name'])[0]) ?></h1>
</div>

<div class="notice notice-emergency" role="note">
    <strong>In an emergency</strong>
    <span><?= e($emergency) ?></span>
</div>

<div class="two-col">
    <section class="panel patient-card">
        <h2>Your patient card</h2>
        <?php if ($patient): ?>
            <p class="patient-number"><?= e($patient['patient_number']) ?></p>
            <p><?= e($patient['first_name'] . ' ' . $patient['last_name']) ?></p>
            <p class="hint">Quote this number at the clinic or when you call us. Registered <?= e(local_time($patient['created_at'], 'd M Y')) ?>.</p>
        <?php else: ?>
            <p class="empty">No patient profile is linked to this account yet. Please contact reception.</p>
        <?php endif; ?>
    </section>
    <section class="panel">
        <h2>What you will be able to do</h2>
        <ul class="tool-list">
            <li><span>Book a clinic or online appointment</span><em>Coming soon</em></li>
            <li><span>Request a doctor or nurse home visit</span><em>Coming soon</em></li>
            <li><span>Check your symptoms</span><em>Coming soon</em></li>
            <li><span>See prescriptions and lab results</span><em>Coming soon</em></li>
            <li><span>View invoices and payments</span><em>Coming soon</em></li>
        </ul>
    </section>
</div>
