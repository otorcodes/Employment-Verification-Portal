<?php
/**
 * includes/admin_header.php
 *
 * Included by every admin page after auth/data logic runs. Expects
 * $pageTitle (string) and $activeTab (one of: dashboard, employees,
 * add, logs) to already be set by the including page.
 */

declare(strict_types=1);

$admin = current_admin();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($pageTitle) ?> &middot; <?= h(SITE_NAME) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<script>
  // Applied before paint so there's no flash of the wrong theme.
  (function () {
    var saved = localStorage.getItem('evp_theme');
    if (saved === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
  })();
</script>
</head>
<body>

<div class="admin-shell">
  <div class="admin-topbar">
    <div class="admin-topbar-row">
      <div class="admin-brand">
        <div class="mark logo-mark"><img src="../assets/logo.png" alt="Company logo"></div>
        <div class="text">
          <div class="title">Staff Verify Admin</div>
          <div class="subtitle">Employee verification management</div>
        </div>
      </div>
      <div class="admin-topbar-actions">
        <button type="button" class="theme-toggle" id="themeToggle" onclick="toggleTheme()">
          <span id="themeIcon">&#9789;</span> <span id="themeLabel">Dark mode</span>
        </button>
        <span>Welcome, <?= h($admin['name']) ?></span>
        <a class="logout" href="logout.php">Logout</a>
      </div>
    </div>
    <div class="admin-tabs">
      <a href="index.php" class="<?= $activeTab === 'dashboard' ? 'active' : '' ?>">Dashboard</a>
      <a href="employees.php" class="<?= $activeTab === 'employees' ? 'active' : '' ?>">Employees</a>
      <a href="add-employee.php" class="<?= $activeTab === 'add' ? 'active' : '' ?>">Add Employee</a>
      <a href="logs.php" class="<?= $activeTab === 'logs' ? 'active' : '' ?>">Verification Logs</a>
      <a href="tools.php" class="<?= $activeTab === 'tools' ? 'active' : '' ?>">Tools</a>
    </div>
  </div>

  <div class="admin-content">
    <?= flash_render() ?>
