<?php
/**
 * admin/delete-employee.php
 *
 * GET shows a confirmation page (never deletes on a bare GET — that
 * would let a crawler or link-preview bot trigger a real deletion).
 * POST, with a valid CSRF token, actually deletes the record and its
 * uploaded photo file together, so nothing gets orphaned.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';

require_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$employee = $id ? get_employee($id) : null;

if (!$employee) {
    flash_set('error', 'That employee could not be found.');
    header('Location: employees.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        flash_set('error', 'Your session expired. Please try again.');
        header('Location: delete-employee.php?id=' . $id);
        exit;
    }

    $photoPath = delete_employee($id); // returns the photo_path so we can clean up the file too
    delete_photo_file($photoPath);

    flash_set('success', "#{$employee['employee_id']} ({$employee['first_name']} {$employee['last_name']}) was deleted.");
    header('Location: employees.php');
    exit;
}

$pageTitle = 'Delete Employee';
$activeTab = 'employees';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Delete Employee</h1>
  <p><a href="view-employee.php?id=<?= $id ?>" class="icon-link">&larr; Back to profile</a></p>
</div>

<div class="not-found-card" style="max-width: 480px;">
  <div class="icon">!</div>
  <h2>Delete #<?= h($employee['employee_id']) ?>?</h2>
  <p>
    This will permanently remove <strong><?= h($employee['first_name'] . ' ' . $employee['last_name']) ?></strong>'s
    record, including their photo, from the system. This cannot be undone.
  </p>

  <form method="post" action="delete-employee.php?id=<?= $id ?>" style="margin-top: 20px; display:flex; gap:10px; justify-content:center;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <button type="submit" class="btn-danger">Yes, delete this employee</button>
    <a href="view-employee.php?id=<?= $id ?>" class="btn-secondary" style="text-decoration:none; display:inline-flex; align-items:center;">Cancel</a>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
