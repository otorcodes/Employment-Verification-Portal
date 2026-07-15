<?php
/**
 * admin/index.php
 *
 * The real admin dashboard: KPI widgets, recent employees, recent
 * verification activity, and a per-department chart — all queried live
 * from the database via includes/employee_helpers.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$admin = current_admin();
$stats = get_employee_stats();
$recentEmployees = get_recent_employees(5);
$recentLogs      = get_recent_verification_logs(5);
$deptCounts      = get_department_employee_counts();

function status_pill(string $status): string
{
    return match ($status) {
        'active'  => 'pill-blue',
        default   => 'pill-gray',
    };
}

function result_pill(string $result): string
{
    return $result === 'found' ? 'pill-blue' : 'pill-red';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard &middot; <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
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
        <span>Welcome, <?= htmlspecialchars($admin['name'], ENT_QUOTES, 'UTF-8') ?></span>
        <a class="logout" href="logout.php">Logout</a>
      </div>
    </div>
    <div class="admin-tabs">
      <a href="index.php" class="active">Dashboard</a>
      <a href="employees.php">Employees</a>
      <a href="add-employee.php">Add Employee</a>
      <a href="logs.php">Verification Logs</a>
    </div>
  </div>

  <div class="admin-content">

    <div class="admin-heading">
      <h1>Dashboard</h1>
      <p>Overview of your employment verification system</p>
    </div>

    <div class="stat-grid">
      <div class="stat-card">
        <div class="label">Total Employees</div>
        <div class="value"><?= $stats['total'] ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Active</div>
        <div class="value"><?= $stats['active'] ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Inactive</div>
        <div class="value"><?= $stats['inactive'] ?></div>
      </div>
      <div class="stat-card">
        <div class="label">Departments</div>
        <div class="value"><?= $stats['departments'] ?></div>
      </div>
    </div>

    <div class="action-grid">
      <div class="action-card">
        <div class="icon blue">+</div>
        <h3>Add New Employee</h3>
        <p>Create a new employee profile for verification.</p>
        <a class="btn primary" href="add-employee.php">Get started</a>
      </div>
      <div class="action-card">
        <div class="icon green">&#128101;</div>
        <h3>View All Employees</h3>
        <p>Manage existing employee profiles and status.</p>
        <a class="btn" href="employees.php">Get started</a>
      </div>
      <div class="action-card">
        <div class="icon orange">&#128203;</div>
        <h3>Verification Logs</h3>
        <p>Review recent staff-number verification activity.</p>
        <a class="btn" href="logs.php">Get started</a>
      </div>
    </div>

    <div class="panel" style="padding: 22px;">
      <div class="panel-header" style="padding: 0 0 18px; border-bottom: none;">
        <div>
          <h2>Employees by Department</h2>
          <div class="sub">Live headcount across every department</div>
        </div>
      </div>
      <canvas id="deptChart" height="90"></canvas>
    </div>

    <div class="panel">
      <div class="panel-header">
        <div>
          <h2>Recent Employees</h2>
          <div class="sub">Most recently added profiles</div>
        </div>
        <a class="btn-primary" href="employees.php" style="text-decoration:none;">View all</a>
      </div>
      <table class="data-table">
        <thead>
          <tr><th>Employee</th><th>Staff ID</th><th>Department</th><th>Status</th><th>Added</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentEmployees)): ?>
            <tr><td colspan="5" style="text-align:center; color: var(--slate); padding: 24px;">No employees yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($recentEmployees as $e): ?>
            <tr>
              <td><?= htmlspecialchars($e['first_name'] . ' ' . $e['last_name'], ENT_QUOTES, 'UTF-8') ?></td>
              <td class="mono">#<?= htmlspecialchars($e['employee_id'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars($e['department_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
              <td><span class="pill <?= status_pill($e['employment_status']) ?>"><?= htmlspecialchars(ucfirst($e['employment_status']), ENT_QUOTES, 'UTF-8') ?></span></td>
              <td><?= htmlspecialchars(date('d M Y', strtotime($e['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="panel">
      <div class="panel-header">
        <div>
          <h2>Recent Verification Requests</h2>
          <div class="sub">Latest public lookups, found or not</div>
        </div>
        <a class="btn-primary" href="logs.php" style="text-decoration:none;">View all</a>
      </div>
      <table class="data-table">
        <thead>
          <tr><th>Searched for</th><th>Matched employee</th><th>Method</th><th>Time</th><th>Result</th></tr>
        </thead>
        <tbody>
          <?php if (empty($recentLogs)): ?>
            <tr><td colspan="5" style="text-align:center; color: var(--slate); padding: 24px;">No verification activity yet.</td></tr>
          <?php endif; ?>
          <?php foreach ($recentLogs as $log): ?>
            <tr>
              <td class="mono">#<?= htmlspecialchars($log['search_term'], ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= $log['first_name'] ? htmlspecialchars($log['first_name'] . ' ' . $log['last_name'], ENT_QUOTES, 'UTF-8') : '<span style="color: var(--slate-light);">No match</span>' ?></td>
              <td><?= htmlspecialchars(str_replace('_', ' ', $log['search_method']), ENT_QUOTES, 'UTF-8') ?></td>
              <td><?= htmlspecialchars(date('d M, H:i', strtotime($log['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
              <td><span class="pill <?= result_pill($log['result']) ?>"><?= $log['result'] === 'found' ? 'Verified' : 'Not found' ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

<script>
const ctx = document.getElementById('deptChart');
new Chart(ctx, {
  type: 'bar',
  data: {
    labels: <?= json_encode(array_column($deptCounts, 'name')) ?>,
    datasets: [{
      label: 'Employees',
      data: <?= json_encode(array_map('intval', array_column($deptCounts, 'employee_count'))) ?>,
      backgroundColor: '#2554E0',
      borderRadius: 6,
      maxBarThickness: 48
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
  }
});
</script>

</body>
</html>
