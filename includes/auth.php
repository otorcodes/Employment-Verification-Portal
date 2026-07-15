<?php
/**
 * includes/auth.php
 *
 * Core authentication logic for the admin portal:
 *   - attempt_login()   handles one login POST: lockout check, password
 *                       verification, logging, session creation
 *   - require_login()   guard other admin pages call at the top
 *   - current_admin()   the logged-in admin's basic info, from session
 *   - logout()          destroys the session cleanly
 *
 * Every attempt (success or failure) is written to login_logs, which is
 * also what the lockout check reads from — so the audit trail and the
 * brute-force defence are backed by the same data, not two systems that
 * can drift out of sync.
 */

declare(strict_types=1);

/**
 * Counts recent failed attempts for a username within the lockout
 * window, and reports whether that count has crossed the threshold.
 */
function is_locked_out(string $username): bool
{
    $pdo = get_db_connection();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) AS attempts, MAX(created_at) AS last_attempt
         FROM login_logs
         WHERE username_tried = :username
           AND status = "failed"
           AND created_at > (NOW() - INTERVAL :window SECOND)'
    );
    $stmt->execute([
        'username' => $username,
        'window'   => LOGIN_LOCKOUT_WINDOW,
    ]);
    $row = $stmt->fetch();

    if ((int) $row['attempts'] < LOGIN_MAX_ATTEMPTS) {
        return false;
    }

    // Threshold crossed — but only actually locked while the most recent
    // failure is still within the lockout duration. This lets a username
    // recover automatically once LOGIN_LOCKOUT_DURATION has passed,
    // instead of staying locked forever.
    $lastAttemptTime = strtotime($row['last_attempt']);
    return (time() - $lastAttemptTime) < LOGIN_LOCKOUT_DURATION;
}

/** Writes one row to login_logs — called for every attempt, pass or fail. */
function record_login_log(?int $adminId, string $usernameTried, string $status): void
{
    $pdo = get_db_connection();

    $stmt = $pdo->prepare(
        'INSERT INTO login_logs (admin_id, username_tried, status, ip_address, user_agent)
         VALUES (:admin_id, :username, :status, :ip, :agent)'
    );
    $stmt->execute([
        'admin_id' => $adminId,
        'username' => $usernameTried,
        'status'   => $status,
        'ip'       => $_SERVER['REMOTE_ADDR'] ?? null,
        'agent'    => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

/**
 * Attempts to log a username/password in. Always returns an array with
 * 'success' (bool) and 'message' (string safe to show the user) — never
 * throws for expected failure cases like wrong password.
 */
function attempt_login(string $username, string $password): array
{
    $username = trim($username);

    if ($username === '' || $password === '') {
        return ['success' => false, 'message' => 'Please enter both username and password.'];
    }

    if (is_locked_out($username)) {
        // Deliberately don't log this as another attempt — it would keep
        // pushing the lockout window forward and never let it expire.
        return [
            'success' => false,
            'message' => 'Too many failed attempts. Please try again in 15 minutes.',
        ];
    }

    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT id, full_name, username, password_hash, role, is_active
         FROM admins WHERE username = :username LIMIT 1'
    );
    $stmt->execute(['username' => $username]);
    $admin = $stmt->fetch();

    // Same generic message whether the username doesn't exist or the
    // password is wrong — don't reveal which one it was.
    $invalidMessage = 'Invalid username or password.';

    if (!$admin || !$admin['is_active']) {
        record_login_log(null, $username, 'failed');
        return ['success' => false, 'message' => $invalidMessage];
    }

    if (!password_verify($password, $admin['password_hash'])) {
        record_login_log((int) $admin['id'], $username, 'failed');
        return ['success' => false, 'message' => $invalidMessage];
    }

    // --- Success: log it, update last_login_at, start the session ---
    record_login_log((int) $admin['id'], $username, 'success');

    $update = $pdo->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = :id');
    $update->execute(['id' => $admin['id']]);

    // Regenerate the session ID on privilege change — prevents session
    // fixation (an attacker pre-setting a session ID before login).
    session_regenerate_id(true);

    $_SESSION['admin_id']       = (int) $admin['id'];
    $_SESSION['admin_username'] = $admin['username'];
    $_SESSION['admin_name']     = $admin['full_name'];
    $_SESSION['admin_role']     = $admin['role'];

    return ['success' => true, 'message' => 'Login successful.'];
}

/** Returns the logged-in admin's basic info, or null if not logged in. */
function current_admin(): ?array
{
    if (empty($_SESSION['admin_id'])) {
        return null;
    }

    return [
        'id'       => $_SESSION['admin_id'],
        'username' => $_SESSION['admin_username'],
        'name'     => $_SESSION['admin_name'],
        'role'     => $_SESSION['admin_role'],
    ];
}

/**
 * Guard for the top of every protected admin page. Redirects to the
 * login page (preserving where the admin was headed) if not logged in.
 */
function require_login(): void
{
    if (current_admin() === null) {
        $returnTo = $_SERVER['REQUEST_URI'] ?? 'index.php';
        header('Location: login.php?redirect=' . urlencode($returnTo));
        exit;
    }
}

/**
 * Restricts a page to specific admin roles, e.g. require_role(['super_admin']).
 * Assumes require_login() already ran.
 */
function require_role(array $allowedRoles): void
{
    $admin = current_admin();
    if ($admin === null || !in_array($admin['role'], $allowedRoles, true)) {
        http_response_code(403);
        die('You do not have permission to access this page.');
    }
}

/** Destroys the session cleanly on logout. */
function logout(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie('PHPSESSID', '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}
