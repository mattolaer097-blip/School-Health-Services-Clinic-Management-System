
<?php
require_once __DIR__ . '/app/config.php';
require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$editing = $id > 0;
$errors = [];

$data = [
    'student_id' => '',
    'student_name' => '',
    'grade_section' => '',
    'visit_date' => date('Y-m-d'),
    'visit_time' => date('H:i'),
    'symptoms' => '',
    'treatment' => '',
    'status' => 'Resolved',
    'notes' => ''
];

// Load existing record when editing
if ($editing) {
    $st = db()->prepare('SELECT * FROM clinic_visits WHERE visit_id = ?');
    $st->execute([$id]);
    $existing = $st->fetch();

    if (!$existing) {
        flash('error', 'Clinic record not found.');
        redirect('visits.php');
    }

    if (!can_manage_visit($existing)) {
        http_response_code(403);
        exit('403 - You cannot edit another user\'s clinic record.');
    }

    $data = array_merge($data, $existing);
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    foreach (array_keys($data) as $key) {
        $data[$key] = trim($_POST[$key] ?? '');
    }

    // Validation
    if ($data['student_id'] === '' || mb_strlen($data['student_id']) > 30) {
        $errors[] = 'Student ID is required.';
    }

    if ($data['student_name'] === '' || mb_strlen($data['student_name']) > 120) {
        $errors[] = 'Student name is required.';
    }

    if ($data['grade_section'] === '') {
        $errors[] = 'Grade and section are required.';
    }

    if ($data['visit_date'] === '' || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/', $data['visit_date'])) {
        $errors[] = 'Visit date is required.';
    }

    if ($data['visit_time'] === '') {
        $errors[] = 'Visit time is required.';
    }

    if ($data['symptoms'] === '') {
        $errors[] = 'Reason for visit is required.';
    }

    if (!in_array($data['status'], ['For Follow-up', 'Resolved', 'Referred'], true)) {
        $errors[] = 'Select a valid status.';
    }

    if (!$errors) {

        // UPDATE existing clinic visit
        if ($editing) {

            $sql = 'UPDATE clinic_visits
                    SET student_id = ?,
                        student_name = ?,
                        grade_section = ?,
                        visit_date = ?,
                        visit_time = ?,
                        symptoms = ?,
                        treatment = ?,
                        status = ?,
                        notes = ?
                    WHERE visit_id = ?';

            db()->prepare($sql)->execute([
                $data['student_id'],
                $data['student_name'],
                $data['grade_section'],
                $data['visit_date'],
                $data['visit_time'],
                $data['symptoms'],
                $data['treatment'],
                $data['status'],
                $data['notes'],
                $id
            ]);

            log_activity('Updated clinic visit', 'Updated visit record #' . $id);

            flash('success', 'Clinic visit updated successfully.');

        } else {

            // CREATE new clinic visit
            $sql = 'INSERT INTO clinic_visits
                    (student_id, student_name, grade_section,
                     visit_date, visit_time, symptoms, treatment,
                     status, notes, created_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

            db()->prepare($sql)->execute([
                $data['student_id'],
                $data['student_name'],
                $data['grade_section'],
                $data['visit_date'],
                $data['visit_time'],
                $data['symptoms'],
                $data['treatment'],
                $data['status'],
                $data['notes'],
                current_user()['id']
            ]);

            $newId = (int) db()->lastInsertId();

            log_activity(
                'Created clinic visit',
                'Created visit record #' . $newId
            );

            flash('success', 'New clinic visit added successfully.');
        }

        redirect('visits.php');
    }
}

$pageTitle = $editing ? 'Edit clinic visit' : 'New clinic visit';
require __DIR__ . '/app/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">STUDENT VISIT INFORMATION</p>

        <h1>
            <?= $editing ? 'Edit clinic visit' : 'Add clinic visit' ?>
        </h1>

        <p class="muted">
            Enter accurate information. Use fictional details for classroom testing.
        </p>
    </div>

    <a class="btn light" href="visits.php">
        ← Back to records
    </a>
</section>

<section class="panel form-panel">

    <?php if ($errors): ?>
        <div class="alert error">
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post">

        <input
            type="hidden"
            name="csrf"
            value="<?= e(csrf_token()) ?>"
        >

        <div class="form-grid">

            <div>
                <label>Student ID *</label>
                <input
                    name="student_id"
                    maxlength="30"
                    required
                    value="<?= e($data['student_id']) ?>"
                    placeholder="e.g. 2026-001"
                >
            </div>

            <div>
                <label>Student full name *</label>
                <input
                    name="student_name"
                    maxlength="120"
                    required
                    value="<?= e($data['student_name']) ?>"
                >
            </div>

            <div>
                <label>Grade and section *</label>
                <input
                    name="grade_section"
                    maxlength="80"
                    required
                    value="<?= e($data['grade_section']) ?>"
                    placeholder="e.g. Grade 10 - Rizal"
                >
            </div>

            <div>
                <label>Visit date *</label>
                <input
                    type="date"
                    name="visit_date"
                    required
                    value="<?= e($data['visit_date']) ?>"
                >
            </div>

            <div>
                <label>Visit time *</label>
                <input
                    type="time"
                    name="visit_time"
                    required
                    value="<?= e(substr((string)$data['visit_time'], 0, 5)) ?>"
                >
            </div>

            <div>
                <label>Status *</label>
                <select name="status">
                    <?php foreach (['For Follow-up', 'Resolved', 'Referred'] as $s): ?>
                        <option
                            value="<?= e($s) ?>"
                            <?= $data['status'] === $s ? 'selected' : '' ?>
                        >
                            <?= e($s) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="span-2">
                <label>Reason for visit / symptoms *</label>
                <input
                    name="symptoms"
                    maxlength="255"
                    required
                    value="<?= e($data['symptoms']) ?>"
                    placeholder="Brief, non-sensitive description"
                >
            </div>

            <div class="span-2">
                <label>Action / treatment given</label>
                <textarea name="treatment" rows="3"><?= e($data['treatment']) ?></textarea>
            </div>

            <div class="span-2">
                <label>Additional notes</label>
                <textarea name="notes" rows="3"><?= e($data['notes']) ?></textarea>
            </div>

        </div>

        <div class="form-actions">
            <a class="btn light" href="visits.php">Cancel</a>

            <button class="btn primary" type="submit">
                <?= $editing ? 'Save changes' : 'Create record' ?>
            </button>
        </div>

    </form>

</section>

<?php require __DIR__ . '/app/footer.php'; ?>
