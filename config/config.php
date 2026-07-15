<?php
/**
 * config/config.php
 *
 * App-wide constants. Nothing secret lives here (see database.php for
 * credentials) — this file is safe to read when debugging paths/URLs.
 */

declare(strict_types=1);

// Base filesystem path of the project root (one level up from /config)
define('BASE_PATH', dirname(__DIR__));

// Change this to match your actual deployment URL (no trailing slash)
define('BASE_URL', 'http://localhost:/Employment%20Verification%20Portal');

define('SITE_NAME', 'Employee Verification Portal');

// Where employee photos are stored, both as a filesystem path and a public URL
define('UPLOAD_PATH', BASE_PATH . '/uploads/photos');
define('UPLOAD_URL', BASE_URL . '/uploads/photos');

// Accepted photo uploads
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2MB
define('UPLOAD_ALLOWED_MIME', ['image/jpeg', 'image/png', 'image/webp']);
define('UPLOAD_ALLOWED_EXT', ['jpg', 'jpeg', 'png', 'webp']);

// Session cookie lifetime for the admin portal (seconds)
define('SESSION_LIFETIME', 60 * 60 * 4); // 4 hours

// How many failed login attempts (within LOGIN_LOCKOUT_WINDOW) before we
// temporarily lock a username out — slows down brute-force attempts.
define('LOGIN_MAX_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_WINDOW', 15 * 60); // 15 minutes
define('LOGIN_LOCKOUT_DURATION', 15 * 60); // 15 minutes

// Central place to flip error display off in production
define('APP_DEBUG', true); // set to false in production

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/logs/php_errors.log');
