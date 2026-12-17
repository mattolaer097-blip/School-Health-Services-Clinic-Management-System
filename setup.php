<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config.php';

try {
    $pdo = db();
    $pdo->beginTransaction();

    $count = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
    if ($count === 0) {
        $insert = $pdo->prepare('INSERT INTO users (full_name, email, password, role) VALUES (?, ?, ?, ?)');
        $defaultPasswordHash = password_hash('Clinic123!', PASSWORD_DEFAULT);

        $accounts = [
            ['School Super Admin', 'superadmin@clinic.local', 'Super Admin'],
            ['Clinic Administrator', 'admin@clinic.local', 'Admin'],
            ['Clinic Staff User', 'user@clinic.local', 'Regular User'],
        ];

        foreach ($accounts as $account) {
            $insert->execute([
                $account[0],
                $account[1],
                $defaultPasswordHash,
                $account[2],
            ]);
        }
    }

    $visitCount = (int)$pdo->query('SELECT COUNT(*) FROM clinic_visits')->fetchColumn();
    if ($visitCount === 0) {
        $ids = $pdo->query('SELECT email, id FROM users')->fetchAll(PDO::FETCH_KEY_PAIR);
        $fallbackUserId = (int)($ids['admin@clinic.local']
            ?? $ids['user@clinic.local']
            ?? $ids['superadmin@clinic.local']
            ?? $pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn()
            ?? 0);

        if ($fallbackUserId > 0) {
            $staffId = (int)($ids['user@clinic.local'] ?? $fallbackUserId);
            $adminId = (int)($ids['admin@clinic.local'] ?? $fallbackUserId);
            $today = date('Y-m-d');

            $sample = [
                ['2026-001', 'Alex Santos', 'Grade 10 - Rizal', $today, '08:15:00', 'Headache', 'Rest and water provided', 'Resolved', 'Sample record for demonstration', $staffId],
                ['2026-002', 'Jamie Cruz', 'Grade 9 - Mabini', $today, '09:30:00', 'Stomach discomfort', 'Referred to guardian for follow-up', 'For Follow-up', 'Sample record for demonstration', $adminId],
                ['2026-003', 'Taylor Reyes', 'Grade 11 - STEM A', $today, '10:10:00', 'Minor first-aid assistance', 'Basic first aid provided', 'Resolved', 'Sample record for demonstration', $staffId],
                ['2026-004', 'Morgan Lee', 'Grade 8 - Bonifacio', $today, '13:20:00', 'Needs further assessment', 'Referred to health professional', 'Referred', 'Sample record for demonstration', $adminId],
            ];

            $st = $pdo->prepare('
                INSERT INTO clinic_visits (
                    student_id,
                    student_name,
                    grade_section,
                    visit_date,
                    visit_time,
                    symptoms,
                    treatment,
                    status,
                    notes,
                    created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ');

            foreach ($sample as $row) {
                $st->execute($row);
            }
        }
    }

    $pdo->commit();

    $pageTitle = 'Setup Complete';
    require __DIR__ . '/app/header.php';
    ?>
    <section class="panel form-panel">
        <p class="eyebrow">INITIALIZATION</p>
        <h2>Setup complete</h2>
        <p class="muted">Demo accounts and sample records are ready.</p>
        <div class="alert error">
            <strong>Important:</strong> Delete <code>setup.php</code> after setup so unauthorized users cannot run it again.
        </div>
        <div class="form-actions">
            <a class="btn primary" href="login.php">Go to sign in</a>
        </div>
    </section>
    <?php
    require __DIR__ . '/app/footer.php';
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    $pageTitle = 'Setup Failed';
    require __DIR__ . '/app/header.php';
    ?>
    <section class="panel form-panel">
        <p class="eyebrow">INITIALIZATION ERROR</p>
        <h2>Setup failed</h2>
        <div class="alert error">
            <pre><?= e($e->getMessage()) ?></pre>
        </div>
        <p class="muted">Check <code>app/config.php</code> and import <code>database.sql</code> first.</p>
    </section>
    <?php
    require __DIR__ . '/app/footer.php';
}