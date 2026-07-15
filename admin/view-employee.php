<?php
/**
 * admin/view-employee.php
 *
 * Read-only profile view for a single employee: photo, status, and
 * every field on record, plus quick links to edit/ID card/delete.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$id = (int) ($_GET['id'] ?? 0);
$employee = $id ? get_employee($id) : null;

$pageTitle = 'Employee Profile';
$activeTab = 'employees';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Employee Profile</h1>
  <p><a href="employees.php" class="icon-link">&larr; Back to employee list</a></p>
</div>

<?php if (!$employee): ?>

  <div class="not-found-card">
    <div class="icon">!</div>
    <h2>Employee not found</h2>
    <p>This employee may have been deleted, or the link is incorrect.</p>
  </div>

<?php else: ?>

  <div class="profile-hero">
    <div class="avatar"><?= employee_photo_html($employee['photo_path'], $employee['first_name'], $employee['last_name'], UPLOAD_URL) ?></div>
    <div style="flex:1;">
      <h2><?= h($employee['first_name'] . ' ' . $employee['last_name']) ?><?= $employee['other_name'] ? ' "' . h($employee['other_name']) . '"' : '' ?></h2>
      <p class="role"><?= h($employee['position'] ?? 'No position on file') ?> &middot; <?= h($employee['department_name'] ?? 'No department') ?></p>
      <span class="pill <?= status_pill_class($employee['employment_status']) ?>"><?= ucfirst($employee['employment_status']) ?></span>
    </div>
    <div class="toolbar-row">
      <a class="btn-outline" href="edit-employee.php?id=<?= $id ?>">Edit</a>
      <a class="btn-outline" href="id-card.php?id=<?= $id ?>">ID Card</a>
      <a class="btn-outline" href="delete-employee.php?id=<?= $id ?>">Delete</a>
    </div>
  </div>

  <div class="panel" style="padding: 24px 26px;">
    <div class="detail-grid">
      <div class="item"><div class="label">Staff ID</div><div class="value mono">#<?= h($employee['employee_id']) ?></div></div>
      <div class="item"><div class="label">Gender</div><div class="value"><?= h($employee['gender'] ? ucfirst($employee['gender']) : '—') ?></div></div>

      <div class="item"><div class="label">Date of birth</div><div class="value"><?= short_date($employee['date_of_birth']) ?></div></div>
      <div class="item"><div class="label">Phone number</div><div class="value"><?= h($employee['phone_number'] ?? '—') ?></div></div>

      <div class="item"><div class="label">Email</div><div class="value"><?= h($employee['email'] ?? '—') ?></div></div>
      <div class="item"><div class="label">Employment type</div><div class="value"><?= h(ucwords(str_replace('_', ' ', $employee['employment_type']))) ?></div></div>

      <div class="item"><div class="label">Date employed</div><div class="value"><?= short_date($employee['date_employed']) ?></div></div>
      <div class="item"><div class="label">Residential address</div><div class="value"><?= h($employee['residential_address'] ?? '—') ?></div></div>

      <div class="item"><div class="label">Emergency contact</div><div class="value"><?= h($employee['emergency_contact_name'] ?? '—') ?></div></div>
      <div class="item"><div class="label">Emergency phone</div><div class="value"><?= h($employee['emergency_contact_phone'] ?? '—') ?></div></div>

      <div class="item"><div class="label">Added on</div><div class="value"><?= short_date($employee['created_at']) ?></div></div>
      <div class="item"><div class="label">Last updated</div><div class="value"><?= short_date($employee['updated_at']) ?></div></div>
    </div>
  </div>

<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
