<?php
/**
 * admin/employees.php
 *
 * The real employee list: search (name / employee ID / email / phone),
 * department + status filters, pagination, and row actions. Replaces
 * the Module 3 placeholder stub.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$search       = trim($_GET['search'] ?? '');
$departmentId = trim($_GET['department'] ?? '');
$status       = trim($_GET['status'] ?? '');
$page         = max(1, (int) ($_GET['page'] ?? 1));
$perPage      = 10;

$result      = search_employees($search, $departmentId, $status, $page, $perPage);
$departments = get_all_departments();

/** Rebuilds the query string for pagination links, keeping current filters. */
function page_link(int $page): string
{
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}

$pageTitle = 'Employee List';
$activeTab = 'employees';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Employee List</h1>
  <p>Manage employee profiles and verification status</p>
</div>

<div class="panel">
  <div class="panel-header">
    <form method="get" class="filter-bar" style="flex:1;">
      <div class="search-box" style="max-width:280px;">
        <span>&#128269;</span>
        <input type="text" name="search" placeholder="Search by name, ID, email, phone..." value="<?= h($search) ?>">
      </div>
      <select name="department" onchange="this.form.submit()">
        <option value="">All departments</option>
        <?php foreach ($departments as $dept): ?>
          <option value="<?= (int) $dept['id'] ?>" <?= $departmentId === (string) $dept['id'] ? 'selected' : '' ?>>
            <?= h($dept['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
      <select name="status" onchange="this.form.submit()">
        <option value="">All statuses</option>
        <?php foreach (['active', 'inactive', 'suspended', 'terminated'] as $s): ?>
          <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
        <?php endforeach; ?>
      </select>
      <button type="submit" class="btn-outline" style="border:1px solid var(--line);">Filter</button>
      <?php if ($search || $departmentId || $status): ?>
        <a class="btn-outline" href="employees.php">Clear</a>
      <?php endif; ?>
    </form>
    <div class="toolbar-row">
      <a class="btn-outline" href="export-employees.php?format=csv&<?= http_build_query(['search' => $search, 'department' => $departmentId, 'status' => $status]) ?>">Export CSV</a>
      <a class="btn-outline" href="export-employees.php?format=xls&<?= http_build_query(['search' => $search, 'department' => $departmentId, 'status' => $status]) ?>">Export Excel</a>
      <a class="btn-primary" href="add-employee.php" style="text-decoration:none;">+ Add Employee</a>
    </div>
  </div>

  <table class="data-table">
    <thead>
      <tr><th>Employee</th><th>Staff ID</th><th>Department</th><th>Status</th><th>Join date</th><th>Actions</th></tr>
    </thead>
    <tbody>
      <?php if (empty($result['rows'])): ?>
        <tr><td colspan="6" style="text-align:center; color: var(--slate); padding: 28px;">No employees match your filters.</td></tr>
      <?php endif; ?>
      <?php foreach ($result['rows'] as $e): ?>
        <tr>
          <td>
            <div class="employee-cell">
              <div class="avatar"><?= employee_photo_html($e['photo_path'], $e['first_name'], $e['last_name'], UPLOAD_URL) ?></div>
              <div>
                <div class="name"><?= h($e['first_name'] . ' ' . $e['last_name']) ?></div>
                <div class="added"><?= h($e['position'] ?? '—') ?></div>
              </div>
            </div>
          </td>
          <td class="mono">#<?= h($e['employee_id']) ?></td>
          <td><?= h($e['department_name'] ?? '—') ?></td>
          <td><span class="pill <?= status_pill_class($e['employment_status']) ?>"><?= ucfirst($e['employment_status']) ?></span></td>
          <td><?= short_date($e['date_employed']) ?></td>
          <td class="row-actions">
            <a class="icon-link" href="view-employee.php?id=<?= (int) $e['id'] ?>" title="View">&#128065;</a>
            <a class="icon-link" href="edit-employee.php?id=<?= (int) $e['id'] ?>" title="Edit">&#9998;</a>
            <a class="icon-link" href="../templates/id_card_template.php?id=<?= (int) $e['id'] ?>" title="ID Card">&#127991;</a>
            <a class="icon-link" href="delete-employee.php?id=<?= (int) $e['id'] ?>" title="Delete">&#128465;</a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($result['total_pages'] > 1): ?>
    <div class="pagination">
      <?php if ($result['page'] > 1): ?>
        <a href="<?= page_link($result['page'] - 1) ?>">&larr;</a>
      <?php else: ?>
        <span class="disabled">&larr;</span>
      <?php endif; ?>

      <?php for ($p = 1; $p <= $result['total_pages']; $p++): ?>
        <?php if ($p === $result['page']): ?>
          <span class="current"><?= $p ?></span>
        <?php else: ?>
          <a href="<?= page_link($p) ?>"><?= $p ?></a>
        <?php endif; ?>
      <?php endfor; ?>

      <?php if ($result['page'] < $result['total_pages']): ?>
        <a href="<?= page_link($result['page'] + 1) ?>">&rarr;</a>
      <?php else: ?>
        <span class="disabled">&rarr;</span>
      <?php endif; ?>
    </div>
  <?php endif; ?>

  <p style="text-align:center; font-size:12.5px; color: var(--slate); padding-bottom: 16px;">
    Showing <?= count($result['rows']) ?> of <?= $result['total'] ?> employee<?= $result['total'] === 1 ? '' : 's' ?>
  </p>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
