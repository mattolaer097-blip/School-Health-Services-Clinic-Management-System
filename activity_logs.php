<?php
declare(strict_types=1);

require_once __DIR__ . '/app/config.php';
require_role(['Super Admin', 'Admin']);

$sql = '
    SELECT
        l.id,
        l.action,
        l.details,
        l.created_at,
        u.full_name,
        u.email
    FROM activity_logs l
    LEFT JOIN users u ON u.id = l.user_id
    ORDER BY l.created_at DESC, l.id DESC
    LIMIT 200
';
$logs = db()->query($sql)->fetchAll();

$pageTitle = 'Activity Logs';
require __DIR__ . '/app/header.php';
?>
<section class="welcome">
    <div>
        <p class="eyebrow">SYSTEM MONITORING</p>
        <h1>Activity logs</h1>
        <p class="muted">Latest 200 recorded actions in the system.</p>
    </div>
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Date / Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Details</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$logs): ?>
                    <tr>
                        <td colspan="4" class="empty">No activity recorded yet.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $l): ?>
                        <tr>
                            <td><?= e($l['created_at'] ?? '') ?></td>
                            <td>
                                <strong><?= e($l['full_name'] ?? 'Deleted account') ?></strong>
                                <small><?= e($l['email'] ?? '') ?></small>
                            </td>
                            <td><?= e($l['action'] ?? '') ?></td>
                            <td><?= e($l['details'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php
require __DIR__ . '/app/footer.php';