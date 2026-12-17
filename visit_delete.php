
<?php
require_once __DIR__ . '/app/config.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('visits.php');
}

verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    flash('error', 'Invalid clinic record ID.');
    redirect('visits.php');
}

// Find clinic record using visit_id
$st = db()->prepare('SELECT * FROM clinic_visits WHERE visit_id = ?');
$st->execute([$id]);
$visit = $st->fetch();

if (!$visit) {
    flash('error', 'Clinic record not found.');
    redirect('visits.php');
}

// Check user permissions
if (!can_manage_visit($visit)) {
    http_response_code(403);
    exit('403 - You cannot delete another user\'s clinic record.');
}

// Delete clinic record
db()->prepare('DELETE FROM clinic_visits WHERE visit_id = ?')
    ->execute([$id]);

// Record activity
log_activity(
    'Deleted clinic visit',
    'Deleted visit record #' . $id
);

flash('success', 'Clinic visit deleted from the database.');

redirect('visits.php');
