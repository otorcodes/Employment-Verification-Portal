<?php
/**
 * admin/logs.php
 *
 * Real, filterable verification log — replaces the Module 3 stub.
 * Filters by result (found/not found), search method (staff ID, email,
 * phone, or QR code), and a date range, with pagination on top of
 * search_verification_logs().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$result   = trim($_GET['result'] ?? '');
$method   = trim($_GET['method'] ?? '');
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to'] ?? '');
$page     = max(1, (int) ($_GET['page'] ?? 1));
$perPage  = 10;

$logs = search_verification_logs($result, $method, $dateFrom, $dateTo, $page, $perPage);

function log_page_link(int $page): string
{
    $params = $_GET;
    $params['page'] = $page;
    return '?' . http_build_query($params);
}

function method_label(string $method): string
{
    return match ($method) {
        'employee_id' => 'Staff ID',
        'qr_code'     => 'QR Code',
        'email'       => 'Email',
        'phone'       => 'Phone',
        default       => ucfirst($method),
    };
}

$pageTitle = 'Verification Logs';
$activeTab = 'logs';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Verification Logs</h1>
  <p>Every public verification attempt across every channel — found or not</p>
</div>

<div class="panel">
  <div class="panel-header">
    <form method="get" class="filter-bar" style="flex:1;">
      <select name="result" onchange="this.form.submit()">
        <option value="">All results</option>
        <option value="found" <?= $result === 'found' ? 'selected' : '' ?>>Found</option>
        <option value="not_found" <?= $result === 'not_found' ? 'selected' : '' ?>>Not found</option>
      </select>
      <select name="method" onchange="this.form.submit()">
        <option value="">All methods</option>
        <?php foreach (['employee_id' => 'Staff ID', 'qr_code' => 'QR Code', 'email' => 'Email', 'phone' => 'Phone'] as $val => $label): ?>
          <option value="<?= $val ?>" <?= $method === $val ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date_from" value="<?= h($dateFrom) ?>" onchange="this.form.submit()" style="font-size:13px; padding:8px 10px; border:1px solid var(--line); border-radius:8px; background:#F8FAFC;">
      <span style="color: var(--slate); font-size:12.5px;">to</span>
      <input type="date" name="date_to" value="<?= h($dateTo) ?>" onchange="this.form.submit()" style="font-size:13px; padding:8px 10px; border:1px solid var(--line); border-radius:8px; background:#F8FAFC;">
      <?php if ($result || $method || $dateFrom || $dateTo): ?>
        <a class="btn-outline" href="logs.php">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <table class="data-table">
    <thead>
      <tr><th>Searched for</th><th>Matched employee</th><th>Method</th><th>Time</th><th>IP address</th><th>Result</th></tr>
    </thead>
    <tbody>
      <?php if (empty($logs['rows'])): ?>
        <tr><td colspan="6" style="text-align:center; color: var(--slate); padding: 28px;">No verification activity matches your filters.</td></tr>
      <?php endif; ?>
      <?php foreach ($logs['rows'] as $log): ?>
        <tr>
          <td class="mono">#<?= h($log['search_term']) ?></td>
          <td><?= $log['first_name'] ? h($log['first_name'] . ' ' . $log['last_name']) . ' <span class="mono" style="color:var(--slate);">(' . h($log['matched_employee_id']) . ')</span>' : '<span style="color: var(--slate-light);">No match</span>' ?></td>
          <td><?= h(method_label($log['search_method'])) ?></td>
          <td><?= h(short_datetime($log['created_at'])) ?></td>
          <td class="mono"><?= h($log['ip_address'] ?? '—') ?></td>
          <td><span class="pill <?= verification_pill_class($log['result']) ?>"><?= $log['result'] === 'found' ? 'Verified' : 'Not found' ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <?php if ($logs['total_pages'] > 1): ?>
    <div class="pagination">
      <?php if ($logs['page'] > 1): ?><a href="<?= log_page_link($logs['page'] - 1) ?>">&larr;</a><?php else: ?><span class="disabled">&larr;</span><?php endif; ?>
      <?php for ($p = 1; $p <= $logs['total_pages']; $p++): ?>
        <?php if ($p === $logs['page']): ?><span class="current"><?= $p ?></span><?php else: ?><a href="<?= log_page_link($p) ?>"><?= $p ?></a><?php endif; ?>
      <?php endfor; ?>
      <?php if ($logs['page'] < $logs['total_pages']): ?><a href="<?= log_page_link($logs['page'] + 1) ?>">&rarr;</a><?php else: ?><span class="disabled">&rarr;</span><?php endif; ?>
    </div>
  <?php endif; ?>

  <p style="text-align:center; font-size:12.5px; color: var(--slate); padding-bottom: 16px;">
    Showing <?= count($logs['rows']) ?> of <?= $logs['total'] ?> log entr<?= $logs['total'] === 1 ? 'y' : 'ies' ?>
  </p>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
