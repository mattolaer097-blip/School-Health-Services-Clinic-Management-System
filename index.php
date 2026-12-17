<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config.php';
require_login();

$u = current_user();
$where = '';
$params = [];

if (!can_manage_all()) {
    $where = ' WHERE created_by = ?';
    $params[] = $u['id'];
}

$countsSql = '
    SELECT
        COUNT(*) AS total_count,
        COALESCE(SUM(CASE WHEN status = \'Resolved\' THEN 1 ELSE 0 END), 0) AS resolved_count,
        COALESCE(SUM(CASE WHEN status = \'For Follow-up\' THEN 1 ELSE 0 END), 0) AS follow_count,
        COALESCE(SUM(CASE WHEN status = \'Referred\' THEN 1 ELSE 0 END), 0) AS referred_count
    FROM clinic_visits' . $where;

$countsStmt = db()->prepare($countsSql);
$countsStmt->execute($params);
$counts = $countsStmt->fetch() ?: [];

$totalCount = (int)($counts['total_count'] ?? 0);
$resolvedCount = (int)($counts['resolved_count'] ?? 0);
$followCount = (int)($counts['follow_count'] ?? 0);
$referredCount = (int)($counts['referred_count'] ?? 0);

$recentWhere = !can_manage_all() ? ' WHERE v.created_by = ?' : '';
$recentSql = '
    SELECT v.*, u.full_name AS encoder
    FROM clinic_visits v
    LEFT JOIN users u ON u.id = v.created_by'
    . $recentWhere . '
    ORDER BY v.visit_date DESC, v.visit_id DESC
    LIMIT 6';

$recentStmt = db()->prepare($recentSql);
$recentStmt->execute($params);
$rows = $recentStmt->fetchAll();

$pageTitle = 'Dashboard';
require __DIR__ . '/app/header.php';
?>
<style>
.stats{grid-template-columns:repeat(4,minmax(0,1fr))}
@media(max-width:1050px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:600px){.stats{grid-template-columns:1fr}}
</style>

<section class="welcome">
    <div>
        <p class="eyebrow">SCHOOL HEALTH SERVICES</p>
        <h1>Clinic overview</h1>
        <p class="muted">Clinic visit analytics based on database records.</p>
    </div>
    <a class="btn primary" href="visit_form.php">＋ Add new visit</a>
</section>

<section class="stats">
    <article class="stat-card">
        <span class="stat-icon blue">▤</span>
        <p>Total visits</p>
        <strong><?= $totalCount ?></strong>
        <small>Records you can access</small>
    </article>
    <article class="stat-card">
        <span class="stat-icon green">✓</span>
        <p>Resolved</p>
        <strong><?= $resolvedCount ?></strong>
        <small>Visits marked resolved</small>
    </article>
    <article class="stat-card">
        <span class="stat-icon amber">◷</span>
        <p>For follow-up</p>
        <strong><?= $followCount ?></strong>
        <small>Needs another check</small>
    </article>
    <article class="stat-card">
        <span class="stat-icon blue">↗</span>
        <p>Referred</p>
        <strong><?= $referredCount ?></strong>
        <small>Referred visits</small>
    </article>
</section>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2>Recent clinic visits</h2>
            <p class="muted">Latest records from MySQL</p>
        </div>
        <a class="text-link" href="visits.php">View all records →</a>
    </div>

    <?php if (!$rows): ?>
        <div class="empty">No clinic records yet. Add the first visit to get started.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Student ID</th>
                        <th>Date</th>
                        <th>Symptoms</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $r): ?>
                        <?php
                        $rawStatus = (string)($r['status'] ?? '');
                        $statusSlug = trim((string)preg_replace('/[^a-z0-9-]+/', '-', strtolower($rawStatus)), '-');
                        ?>
                        <tr>
                            <td>
                                <strong><?= e($r['student_name'] ?? '') ?></strong>
                                <small><?= e($r['grade_section'] ?? '') ?></small>
                            </td>
                            <td><?= e($r['student_id'] ?? '') ?></td>
                            <td><?= e($r['visit_date'] ?? '') ?></td>
                            <td><?= e($r['symptoms'] ?? '') ?></td>
                            <td>
                                <span class="status <?= e($statusSlug) ?>"><?= e($rawStatus) ?></span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
require __DIR__ . '/app/footer.php';