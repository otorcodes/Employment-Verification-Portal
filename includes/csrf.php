<?php
/**
 * includes/csrf.php
 *
 * Minimal CSRF protection: one token per session, embedded as a hidden
 * field in every state-changing form, checked before the action runs.
 *
 * Usage in a form:
 *   <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
 *
 * Usage in the handler:
 *   if (!csrf_verify($_POST['csrf_token'] ?? '')) { ... reject ... }
 */

declare(strict_types=1);

/** Returns the current session's CSRF token, generating one if needed. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted token against the session token using a
 * timing-safe comparison (hash_equals prevents timing attacks that
 * could otherwise leak the token byte-by-byte).
 */
function csrf_verify(string $submittedToken): bool
{
    if (empty($_SESSION['csrf_token']) || $submittedToken === '') {
        return false;
    }

    return hash_equals($_SESSION['csrf_token'], $submittedToken);
}

/** Convenience: renders the hidden input field directly. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}
