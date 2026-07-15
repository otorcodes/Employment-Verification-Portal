<?php
/**
 * admin/export-pdf.php
 *
 * "PDF export" without a PDF library: a print-optimized HTML page.
 * The admin clicks Print, picks "Save as PDF" in the browser's print
 * dialog — same end result as a server-generated PDF, no Composer/
 * dompdf dependency required. Handles two modes:
 *   ?id=X          -> single employee's printable profile
 *   (no id)        -> the current filtered employee list, printable
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);

if ($id) {
    $employee = get_employee($id);
    $mode = 'single';
} else {
    $search       = trim($_GET['search'] ?? '');
    $departmentId = trim($_GET['department'] ?? '');
    $status       = trim($_GET['status'] ?? '');
    $employees    = get_employees_for_export($search, $departmentId, $status);
    $mode = 'list';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Export &middot; <?= h(SITE_NAME) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
<style>
  body { background: #fff; padding: 32px; }
  .print-header { display:flex; align-items:center; gap:10px; margin-bottom: 24px; }
  .print-header img { height: 32px; }
  .print-header .title { font-weight: 800; font-size: 16px; }
  .print-meta { font-size: 12px; color: var(--slate); margin-bottom: 20px; }
</style>
</head>
<body>

<div class="toolbar-row no-print" style="margin-bottom: 20px;">
  <button type="button" class="btn-primary" onclick="window.print()">Print / Save as PDF</button>
  <a class="btn-outline" href="<?= $mode === 'single' ? 'view-employee.php?id=' . $id : 'employees.php' ?>">Back</a>
</div>

<div class="print-header">
  <img src="../assets/img/logo.png" alt="">
  <span class="title"><?= h(SITE_NAME) ?></span>
</div>

<?php if ($mode === 'single'): ?>

  <?php if (!$employee): ?>
    <p>Employee not found.</p>
  <?php else: ?>
    <p class="print-meta">Employee profile &middot; generated <?= h(date('d M Y, H:i')) ?></p>

    <div class="profile-hero">
      <div class="avatar"><?= employee_photo_html($employee['photo_path'], $employee['first_name'], $employee['last_name'], UPLOAD_URL) ?></div>
      <div>
        <h2><?= h($employee['first_name'] . ' ' . $employee['last_name']) ?></h2>
        <p class="role"><?= h($employee['position'] ?? '—') ?> &middot; <?= h($employee['department_name'] ?? '—') ?></p>
        <span class="pill <?= status_pill_class($employee['employment_status']) ?>"><?= ucfirst($employee['employment_status']) ?></span>
      </div>
    </div>

    <div class="panel" style="padding: 24px 26px; border: 1px solid var(--line);">
      <div class="detail-grid">
        <div class="item"><div class="label">Staff ID</div><div class="value">#<?= h($employee['employee_id']) ?></div></div>
        <div class="item"><div class="label">Gender</div><div class="value"><?= h($employee['gender'] ? ucfirst($employee['gender']) : '—') ?></div></div>
        <div class="item"><div class="label">Date of birth</div><div class="value"><?= short_date($employee['date_of_birth']) ?></div></div>
        <div class="item"><div class="label">Phone number</div><div class="value"><?= h($employee['phone_number'] ?? '—') ?></div></div>
        <div class="item"><div class="label">Email</div><div class="value"><?= h($employee['email'] ?? '—') ?></div></div>
        <div class="item"><div class="label">Employment type</div><div class="value"><?= h(ucwords(str_replace('_', ' ', $employee['employment_type']))) ?></div></div>
        <div class="item"><div class="label">Date employed</div><div class="value"><?= short_date($employee['date_employed']) ?></div></div>
        <div class="item"><div class="label">Address</div><div class="value"><?= h($employee['residential_address'] ?? '—') ?></div></div>
      </div>
    </div>
  <?php endif; ?>

<?php else: ?>

  <p class="print-meta">Employee list &middot; <?= count($employees) ?> record<?= count($employees) === 1 ? '' : 's' ?> &middot; generated <?= h(date('d M Y, H:i')) ?></p>

  <table class="data-table" style="border: 1px solid var(--line);">
    <thead>
      <tr><th>Staff ID</th><th>Name</th><th>Department</th><th>Position</th><th>Status</th><th>Date employed</th></tr>
    </thead>
    <tbody>
      <?php foreach ($employees as $e): ?>
        <tr>
          <td class="mono">#<?= h($e['employee_id']) ?></td>
          <td><?= h($e['first_name'] . ' ' . $e['last_name']) ?></td>
          <td><?= h($e['department_name'] ?? '—') ?></td>
          <td><?= h($e['position'] ?? '—') ?></td>
          <td><?= ucfirst($e['employment_status']) ?></td>
          <td><?= short_date($e['date_employed']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

<?php endif; ?>

</body>
</html>
