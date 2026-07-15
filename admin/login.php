<?php
/**
 * admin/login.php
 *
 * Public-facing admin login. Redirects to index.php immediately if
 * already logged in. On POST, verifies CSRF, then delegates to
 * attempt_login() for the actual auth logic (lockout, password check,
 * logging, session creation).
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/auth.php';

if (current_admin() !== null) {
    header('Location: index.php');
    exit;
}

$error    = null;
$redirect = $_GET['redirect'] ?? 'index.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $error = 'Your session expired. Please refresh and try again.';
    } else {
        $result = attempt_login($_POST['username'] ?? '', $_POST['password'] ?? '');

        if ($result['success']) {
            header('Location: ' . $redirect);
            exit;
        }

        $error = $result['message'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login &middot; <?= htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="split-shell">

  <div class="split-nav">
    <div class="brand">
      <img src="../assets/logo.png" alt="Company logo">
      <span>STAFF VERIFY</span>
    </div>
    <div class="links">
      <a href="../index.php">Public Verification</a>
    </div>
  </div>

  <div class="split-main">

    <div class="split-hero">
      <div class="badge">&#9679; Admin access</div>
      <h1>Manage your <span class="accent">workforce</span> with confidence.</h1>
      <p>Sign in to add employees, update records, and review verification activity across every location.</p>
    </div>

    <div class="split-card">

      <div class="logo-circle"><img src="../assets/logo.png" alt=""></div>

      <p class="eyebrow">Admin login</p>

      <?php if ($error): ?>
        <p style="color: var(--red-text); font-size: 13.5px; text-align:center; margin: 0 0 16px;"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
      <?php endif; ?>

      <form method="post" action="login.php?redirect=<?= urlencode($redirect) ?>">
        <?= csrf_field() ?>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" autocomplete="username" autofocus required>

        <label for="password" style="margin-top: 14px; display:block;">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>

        <button type="submit" style="margin-top: 18px;">Log in</button>
      </form>

      <p class="auth-hint">Default demo login: <code>admin</code> / <code>Admin@12345</code></p>

    </div>

  </div>
</div>

</body>
</html>
