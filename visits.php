
<?php
require_once __DIR__ . '/app/config.php';
require_login();

$u = current_user();
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$sql = 'SELECT v.*, u.full_name AS encoder
        FROM clinic_visits v
        JOIN users u ON u.id = v.created_by
        WHERE 1=1';

$args = [];

if (!can_manage_all()) {
    $sql .= ' AND v.created_by = ?';
    $args[] = $u['id'];
}

if ($q !== '') {
    $sql .= ' AND (
        v.student_name LIKE ?
        OR v.student_id LIKE ?
        OR v.grade_section LIKE ?
        OR v.symptoms LIKE ?
        OR v.treatment LIKE ?
    )';

    $like = "%$q%";
    array_push($args, $like, $like, $like, $like, $like);
}

if (in_array($status, ['For Follow-up', 'Resolved', 'Referred'], true)) {
    $sql .= ' AND v.status = ?';
    $args[] = $status;
}

$sql .= ' ORDER BY v.visit_date DESC, v.visit_id DESC';

$stmt = db()->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$pageTitle = 'Clinic Records';
require __DIR__ . '/app/header.php';
?>

<section class="welcome">
    <div>
        <p class="eyebrow">RECORD MANAGEMENT</p>
        <h1>Clinic records</h1>
        <p class="muted">
            <?= can_manage_all()
                ? 'Manage clinic visits across the school.'
                : 'View and manage the clinic visits you created.' ?>
        </p>
    </div>
    <a class="btn primary" href="visit_form.php">＋ Add new visit</a>
</section>

<section class="panel">

    <form class="filters" method="get">
        <input
            type="search"
            name="q"
            value="<?= e($q) ?>"
            placeholder="Search student, ID, section, concern..."
        >

        <select name="status">
            <option value="">All statuses</option>

            <?php foreach (['For Follow-up', 'Resolved', 'Referred'] as $s): ?>
                <option <?= $status === $s ? 'selected' : '' ?>
                    value="<?= e($s) ?>">
                    <?= e($s) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button class="btn dark" type="submit">Search</button>
        <a class="btn light" href="visits.php">Clear</a>
    </form>

    <div class="panel-head">
        <div>
            <h2>Visit list</h2>
            <p class="muted">
                <?= count($rows) ?> matching record(s) from MySQL
            </p>
        </div>
    </div>

    <?php if (!$rows): ?>

        <div class="empty">No matching clinic records found.</div>

    <?php else: ?>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>ID / Section</th>
                        <th>Visit date</th>
                        <th>Symptoms</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['student_name']) ?></strong>

                                <?php if (can_manage_all()): ?>
                                    <small>
                                        Added by <?= e($r['encoder']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= e($r['student_id']) ?>
                                <small><?= e($r['grade_section']) ?></small>
                            </td>

                            <td>
                                <?= e($r['visit_date']) ?>
                                <small><?= e(substr($r['visit_time'], 0, 5)) ?></small>
                            </td>

                            <td><?= e($r['symptoms']) ?></td>

                            <td>
                                <span class="status <?= strtolower(str_replace(' ', '-', $r['status'])) ?>">
                                    <?= e($r['status']) ?>
                                </span>
                            </td>

                            <td class="actions">
                                <a href="visit_form.php?id=<?= (int)$r['visit_id'] ?>">
                                    Edit
                                </a>

                                <form
                                    method="post"
                                    action="visit_delete.php"
                                    onsubmit="return confirm('Delete this clinic record?');"
                                >
                                    <input
                                        type="hidden"
                                        name="csrf"
                                        value="<?= e(csrf_token()) ?>"
                                    >

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$r['visit_id'] ?>"
                                    >

                                    <button class="link-danger" type="submit">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php endif; ?>

</section>

<?php require __DIR__ . '/app/footer.php'; ?>
