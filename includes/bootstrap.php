<?php
/**
 * includes/bootstrap.php
 *
 * Every entry-point script (admin pages, verify pages) requires this file
 * once at the top. It loads configuration, starts a secure session, and
 * makes get_db_connection() available.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

// --- Secure session setup -----------------------------------------------
// Must happen before any output and before session_start().
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']), // only send cookie over HTTPS when available
        'httponly' => true,                      // JS can't read the session cookie
        'samesite' => 'Lax',                     // basic CSRF mitigation on cross-site navigation
    ]);
    session_start();
}
