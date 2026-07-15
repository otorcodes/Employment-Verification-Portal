<?php
/**
 * admin/export-employees.php
 *
 * Exports the (optionally filtered) employee list as CSV or Excel.
 *
 * CSV is a real CSV, written with fputcsv() so quoting/escaping is
 * handled correctly. "Excel" export uses the classic native-PHP trick
 * of serving an HTML table with an .xls filename and the ms-excel MIME
 * type — Excel and Google Sheets both open this as a normal spreadsheet.
 * No PhpSpreadsheet/Composer dependency needed for either format.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

$format       = ($_GET['format'] ?? 'csv') === 'xls' ? 'xls' : 'csv';
$search       = trim($_GET['search'] ?? '');
$departmentId = trim($_GET['department'] ?? '');
$status       = trim($_GET['status'] ?? '');

$employees = get_employees_for_export($search, $departmentId, $status);
$filename  = 'employees_' . date('Y-m-d_His');

$columns = [
    'Staff ID', 'First Name', 'Last Name', 'Department', 'Position',
    'Employment Type', 'Employment Status', 'Date Employed', 'Email', 'Phone',
];

function row_values(array $e): array
{
    return [
        $e['employee_id'],
        $e['first_name'],
        $e['last_name'],
        $e['department_name'] ?? '',
        $e['position'] ?? '',
        ucwords(str_replace('_', ' ', $e['employment_type'])),
        ucfirst($e['employment_status']),
        $e['date_employed'] ?? '',
        $e['email'] ?? '',
        $e['phone_number'] ?? '',
    ];
}

if ($format === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, $columns);
    foreach ($employees as $e) {
        fputcsv($out, row_values($e));
    }
    fclose($out);
    exit;
}

// --- Excel (HTML-table trick) ---
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '.xls"');
?>
<table border="1">
  <tr><?php foreach ($columns as $col): ?><th><?= h($col) ?></th><?php endforeach; ?></tr>
  <?php foreach ($employees as $e): ?>
    <tr><?php foreach (row_values($e) as $val): ?><td><?= h((string) $val) ?></td><?php endforeach; ?></tr>
  <?php endforeach; ?>
</table>
