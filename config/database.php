<?php
/**
 * config/database.php
 *
 * Holds DB credentials and exposes get_db_connection(), which returns a
 * shared PDO instance configured for safe, predictable error handling.
 *
 * In a real deployment, move the constants below into environment
 * variables (or a .env file outside the web root) instead of hardcoding
 * them here. They're inline for now to keep local setup simple.
 */

declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'employee_verification_portal');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Separate, more privileged credentials used ONLY by the database
 * restore action in admin/tools.php. Restoring a dump requires DROP/
 * CREATE privileges (mysqldump's output starts each table with DROP
 * TABLE IF EXISTS) — but the app's regular DB_USER intentionally does
 * NOT have those, so a SQL injection or application bug can never drop
 * a table.
 *
 * Deliberately NOT the MySQL root user: root can touch every database
 * on the server, but restore only ever needs full control over this
 * one database. Create a scoped account instead:
 *   CREATE USER 'evp_admin'@'127.0.0.1' IDENTIFIED BY 'a-strong-password';
 *   GRANT ALL PRIVILEGES ON employee_verification_portal.* TO 'evp_admin'@'127.0.0.1';
 * (Also sidesteps root's unix_socket-only authentication on many Linux
 * MySQL/MariaDB installs, which blocks root from connecting over TCP at all.)
 */
define('DB_ADMIN_USER', 'evp_admin');
define('DB_ADMIN_PASS', 'restore-admin-change-this');

/**
 * Returns a shared PDO connection. Reuses the same instance on repeat
 * calls within a request instead of opening a new connection each time.
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            // Throw exceptions on error instead of silently failing —
            // this is what makes try/catch around queries meaningful.
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            // Return plain associative arrays from fetch(), not objects
            // or duplicated numeric+string keys.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            // Use real prepared statements (not emulated ones) so bound
            // values are never interpolated into the SQL string by PHP —
            // this is the core SQL-injection defence.
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $e) {
        // Never leak DSN/credentials or raw exception text to the browser.
        error_log('Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        die('A system error occurred. Please try again later.');
    }

    return $pdo;
}
