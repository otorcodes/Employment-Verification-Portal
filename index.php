<?php
/**
 * verify/index.php
 *
 * The public verification portal. Supports three search methods
 * (employee ID, email, phone) per the spec, while keeping the default
 * experience to a single staff-number field, matching the earlier
 * agreed design. Also the landing point for QR codes printed on ID
 * cards (a bare ?id=EMP-0001 link), which get attributed to 'qr_code'
 * in the log rather than 'employee_id', so verification_logs can tell
 * a scanned lookup apart from someone typing a number in by hand.
 *
 * Every attempt — found or not — is logged via log_verification_attempt().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

$employee = null;
$searched = false;
$method   = 'id';
$term     = '';

if (isset($_GET['id']) && trim($_GET['id']) !== '') {
    // Bare QR-style deep link: /verify/index.php?id=EMP-0001
    $term     = trim($_GET['id']);
    $method   = 'id';
    $logMethod = 'qr_code';
    $searched = true;
} elseif (isset($_GET['value']) && trim($_GET['value']) !== '') {
    $term     = trim($_GET['value']);
    $method   = in_array($_GET['method'] ?? 'id', ['id', 'email', 'phone'], true) ? $_GET['method'] : 'id';
    $logMethod = match ($method) {
        'email' => 'email',
        'phone' => 'phone',
        default => 'employee_id',
    };
    $searched = true;
}

if ($searched) {
    $employee = match ($method) {
        'email' => find_employee_by_email($term),
        'phone' => find_employee_by_phone($term),
        default => find_employee_by_code($term),
    };

    log_verification_attempt($employee['id'] ?? null, $term, $logMethod, $employee ? 'found' : 'not_found');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employment Verification &middot; <?= h(SITE_NAME) ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="split-shell">

  <div class="split-nav">
    <div class="brand">
      <img src="../assets/logo.png" alt="Company logo">
      <span>STAFF VERIFY</span>
    </div>
  </div>

  <div class="split-main">

    <div class="split-hero">
      <div class="badge"><span class="dot"></span> Trusted employment verification</div>
      <h1>Confirm any <span class="accent">staff member</span> in seconds.</h1>
      <p>Enter a staff number, email, or phone to instantly confirm identity, department, and current employment status — no paperwork, no phone calls.</p>
    </div>

    <div class="split-card">

      <?php if ($searched && $employee): ?>

        <div class="logo-circle"><img src="../assets/img/logo.png" alt=""></div>
        <p class="eyebrow">Verified employee</p>

        <div class="auth-result-header">
          <div class="avatar"><?= employee_photo_html($employee['photo_path'], $employee['first_name'], $employee['last_name'], UPLOAD_URL) ?></div>
          <div class="id-block">
            <p class="auth-result-name"><?= h($employee['first_name'] . ' ' . $employee['last_name']) ?></p>
            <p class="auth-result-role"><?= h($employee['position'] ?? 'Staff') ?></p>
          </div>
        </div>

        <div class="auth-info-row"><span class="label">Staff number</span><span class="value mono">#<?= h($employee['employee_id']) ?></span></div>
        <div class="auth-info-row"><span class="label">Department</span><span class="value"><?= h($employee['department_name'] ?? '—') ?></span></div>
        <div class="auth-info-row"><span class="label">Position</span><span class="value"><?= h($employee['position'] ?? '—') ?></span></div>
        <div class="auth-info-row"><span class="label">Status</span><span class="value"><span class="pill <?= status_pill_class($employee['employment_status']) ?>"><?= ucfirst($employee['employment_status']) ?></span></span></div>
        <div class="auth-info-row"><span class="label">Date employed</span><span class="value"><?= short_date($employee['date_employed']) ?></span></div>
        <div class="auth-info-row"><span class="label">Verified at</span><span class="value"><?= h(date('d M Y, H:i')) ?></span></div>

        <a class="auth-back-link" href="index.php">&larr; Verify another staff member</a>

      <?php elseif ($searched && !$employee): ?>

        <div class="auth-error">
          <div class="icon">!</div>
          <p class="auth-title" style="margin-bottom:0;">Employee not found</p>
          <p>We couldn't verify a match for <strong><?= h($term) ?></strong>. Check for typos, or contact the organization directly if you believe this is an error.</p>
        </div>

        <a class="auth-back-link" href="index.php">&larr; Try again</a>

      <?php else: ?>

        <div class="logo-circle"><img src="../assets/logo.png" alt=""></div>
        <p class="eyebrow">Verify a staff member</p>

        <form method="get" action="index.php">
          <div style="display:flex; gap:6px; margin-bottom:16px; justify-content:center;">
            <?php foreach (['id' => 'Staff ID', 'email' => 'Email', 'phone' => 'Phone'] as $val => $label): ?>
              <label style="flex:1;">
                <input type="radio" name="method" value="<?= $val ?>" <?= $val === 'id' ? 'checked' : '' ?> style="display:none;">
                <span class="method-pill" data-method="<?= $val ?>"><?= $label ?></span>
              </label>
            <?php endforeach; ?>
          </div>

          <label for="value">Search term</label>
          <input
            type="text"
            id="value"
            name="value"
            data-id="e.g. EMP-0001"
            data-email="e.g. name@company.com"
            data-phone="e.g. +234..."
            placeholder="e.g. EMP-0001"
            autocomplete="off"
            autofocus
            required
          >

          <button type="submit">Verify</button>
        </form>

        <p class="auth-hint">Try <code>EMP-0001</code> or <code>EMP-0002</code></p>

      <?php endif; ?>

    </div>
  </div>
</div>

<script>
  // Toggle which search method is selected + update the input placeholder/label to match
  document.querySelectorAll('.method-pill').forEach(function (pill) {
    pill.addEventListener('click', function () {
      document.querySelectorAll('.method-pill').forEach(function (p) { p.classList.remove('active'); });
      pill.classList.add('active');
      var method = pill.dataset.method;
      var radio = pill.parentElement.querySelector('input[type="radio"]');
      radio.checked = true;
      var input = document.getElementById('value');
      input.placeholder = input.dataset[method];
    });
  });
  var firstPill = document.querySelector('.method-pill[data-method="id"]');
  if (firstPill) firstPill.classList.add('active');
</script>

</body>
</html>
