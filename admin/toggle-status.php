<?php
/**
 * admin/toggle-status.php
 *
 * Quick activate/deactivate action. POST-only and CSRF-protected since
 * it changes state — a bare GET link would let a crawler or a prefetch
 * accidentally flip an employee's status. The server decides the new
 * status itself (active <-> inactive) rather than trusting a client-
 * supplied target status.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$redirect = $_POST['redirect'] ?? 'employees.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('This action requires a form submission.');
}

if (!csrf_verify($_POST['csrf_token'] ?? '')) {
    flash_set('error', 'Your session expired. Please try again.');
    header('Location: ' . $redirect);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
$employee = $id ? get_employee($id) : null;

if (!$employee) {
    flash_set('error', 'That employee could not be found.');
    header('Location: ' . $redirect);
    exit;
}

$newStatus = $employee['employment_status'] === 'active' ? 'inactive' : 'active';
update_employee_status($id, $newStatus);

flash_set('success', "#{$employee['employee_id']} ({$employee['first_name']} {$employee['last_name']}) is now " . ucfirst($newStatus) . '.');
header('Location: ' . $redirect);
exit;
