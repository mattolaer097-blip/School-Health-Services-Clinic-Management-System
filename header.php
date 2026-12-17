<?php
$u = current_user();
$pageTitle = $pageTitle ?? 'School Clinic Management System';
$flashMessage = get_flash();
$currentPage = basename($_SERVER['PHP_SELF'] ?? '');
$initial = $u ? mb_strtoupper(mb_substr((string)($u['full_name'] ?? 'U'), 0, 1)) : '';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?> | School Clinic</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<?php if ($u): ?>
<div class="layout">
  <aside class="sidebar">
    <a class="brand" href="index.php">
      <span class="brand-mark">+</span>
      <span>School Clinic<small>Management System</small></span>
    </a>

    <div class="side-label">WORKSPACE</div>
    <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">▦ Dashboard</a>
    <a href="visits.php" class="<?= in_array($currentPage, ['visits.php', 'visit_form.php'], true) ? 'active' : '' ?>">▤ Clinic Records</a>

    <?php if (can_manage_all()): ?>
      <a href="activity_logs.php" class="<?= $currentPage === 'activity_logs.php' ? 'active' : '' ?>">◷ Activity Logs</a>
    <?php endif; ?>

    <?php if (($u['role'] ?? '') === 'Super Admin'): ?>
      <div class="side-label">ADMINISTRATION</div>
      <a href="users.php" class="<?= $currentPage === 'users.php' ? 'active' : '' ?>">♙ User Accounts</a>
    <?php endif; ?>

    <div class="side-bottom">
      <div class="user-chip">
        <div class="avatar"><?= e($initial) ?></div>
        <div>
          <strong><?= e($u['full_name'] ?? '') ?></strong>
          <small><?= e($u['role'] ?? '') ?></small>
        </div>
      </div>
      <a href="logout.php">↪ Sign out</a>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div><span class="muted">School Clinic</span><span class="crumb"> / <?= e($pageTitle) ?></span></div>
      <span class="role-pill"><?= e($u['role'] ?? '') ?></span>
    </header>
    <?php if ($flashMessage): ?>
      <div class="alert <?= e($flashMessage['type'] ?? 'info') ?>"><?= e($flashMessage['message'] ?? '') ?></div>
    <?php endif; ?>
<?php else: ?>
  <main class="auth-main">
    <?php if ($flashMessage): ?>
      <div class="alert <?= e($flashMessage['type'] ?? 'info') ?>"><?= e($flashMessage['message'] ?? '') ?></div>
    <?php endif; ?>
<?php endif; ?>