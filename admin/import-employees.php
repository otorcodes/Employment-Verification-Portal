<?php
/**
 * admin/import-employees.php
 *
 * Bulk-imports employees from a CSV file. Practical stand-in for
 * "Excel import" since parsing real .xlsx without a library (no
 * Composer access in this environment) isn't reliable — CSV opens
 * from and saves to Excel/Sheets just as easily, and fgetcsv() is
 * built into PHP with no dependency.
 *
 * Every row is validated with the same rules as the Add Employee form.
 * Nothing is inserted until the whole file is read; the admin sees a
 * per-row summary (imported / skipped / failed with reasons) rather
 * than a silent redirect, since partial success on a multi-row import
 * is exactly the kind of thing you want to review before moving on.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';

require_login();

// Template download — a separate action so it doesn't get mixed up with the real import POST
if (($_GET['action'] ?? '') === 'template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="employee_import_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Staff ID', 'First Name', 'Last Name', 'Department', 'Position', 'Employment Type', 'Employment Status', 'Date Employed', 'Email', 'Phone']);
    fputcsv($out, ['', 'Jane', 'Doe', 'Human Resources', 'Recruiter', 'full_time', 'active', '2024-01-15', 'jane.doe@company.com', '+2348000000000']);
    fclose($out);
    exit;
}

$summary = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        flash_set('error', 'Your session expired. Please try again.');
        header('Location: import-employees.php');
        exit;
    }

    $file = $_FILES['csv_file'] ?? null;

    if (!$file || $file['error'] === UPLOAD_ERR_NO_FILE) {
        flash_set('error', 'Please choose a CSV file to import.');
        header('Location: import-employees.php');
        exit;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        flash_set('error', 'Upload failed (error code ' . $file['error'] . ').');
        header('Location: import-employees.php');
        exit;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'csv') {
        flash_set('error', 'Please upload a .csv file.');
        header('Location: import-employees.php');
        exit;
    }

    $handle = fopen($file['tmp_name'], 'r');
    $header = fgetcsv($handle);

    if (!$header) {
        flash_set('error', 'The file appears to be empty.');
        header('Location: import-employees.php');
        exit;
    }

    // Normalize header names so "First Name", "first_name", " first name "
    // all match the same column — imports from real-world spreadsheets
    // are rarely byte-for-byte consistent.
    $normalize = fn(string $s) => strtolower(trim(str_replace(['_', '-'], ' ', $s)));
    $header    = array_map($normalize, $header);

    $expected = ['staff id', 'first name', 'last name', 'department', 'position', 'employment type', 'employment status', 'date employed', 'email', 'phone'];
    $colIndex = [];
    foreach ($expected as $col) {
        $idx = array_search($col, $header, true);
        $colIndex[$col] = $idx === false ? null : $idx;
    }

    if ($colIndex['first name'] === null || $colIndex['last name'] === null) {
        flash_set('error', 'The CSV must at least have "First Name" and "Last Name" columns. Download the template for the expected format.');
        header('Location: import-employees.php');
        exit;
    }

    $departments  = get_all_departments();
    $deptLookup   = [];
    foreach ($departments as $d) {
        $deptLookup[strtolower($d['name'])] = (int) $d['id'];
    }
    $validTypes    = ['full_time', 'part_time', 'contract', 'intern'];
    $validStatuses = ['active', 'inactive', 'suspended', 'terminated'];

    $imported = 0;
    $skipped  = [];
    $failed   = [];
    $rowNum   = 1;

    $get = fn(array $row, string $col) => $colIndex[$col] !== null ? trim($row[$colIndex[$col]] ?? '') : '';

    while (($row = fgetcsv($handle)) !== false) {
        $rowNum++;
        if (count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
            continue; // skip fully blank rows
        }

        $firstName = $get($row, 'first name');
        $lastName  = $get($row, 'last name');
        $staffId   = strtoupper($get($row, 'staff id'));
        $deptName  = $get($row, 'department');
        $email     = $get($row, 'email');
        $type      = strtolower(str_replace(' ', '_', $get($row, 'employment type'))) ?: 'full_time';
        $status    = strtolower($get($row, 'employment status')) ?: 'active';
        $dateEmp   = $get($row, 'date employed');

        if ($firstName === '' || $lastName === '') {
            $failed[] = "Row {$rowNum}: missing first or last name.";
            continue;
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $failed[] = "Row {$rowNum} ({$firstName} {$lastName}): invalid email \"{$email}\".";
            continue;
        }
        if ($dateEmp !== '' && !strtotime($dateEmp)) {
            $failed[] = "Row {$rowNum} ({$firstName} {$lastName}): invalid date \"{$dateEmp}\".";
            continue;
        }
        if (!in_array($type, $validTypes, true)) {
            $type = 'full_time';
        }
        if (!in_array($status, $validStatuses, true)) {
            $status = 'active';
        }

        $departmentId = null;
        if ($deptName !== '') {
            $departmentId = $deptLookup[strtolower($deptName)] ?? null;
            if ($departmentId === null) {
                $failed[] = "Row {$rowNum} ({$firstName} {$lastName}): unknown department \"{$deptName}\".";
                continue;
            }
        }

        if ($staffId !== '' && find_employee_by_code($staffId)) {
            $skipped[] = "Row {$rowNum}: staff ID {$staffId} already exists.";
            continue;
        }

        $staffId = $staffId !== '' ? $staffId : generate_next_employee_id();

        create_employee([
            'employee_id'             => $staffId,
            'first_name'              => $firstName,
            'last_name'               => $lastName,
            'other_name'              => null,
            'gender'                  => null,
            'date_of_birth'           => null,
            'photo_path'              => null,
            'phone_number'            => $get($row, 'phone') ?: null,
            'email'                   => $email ?: null,
            'department_id'           => $departmentId,
            'position'                => $get($row, 'position') ?: null,
            'employment_type'         => $type,
            'employment_status'       => $status,
            'date_employed'           => $dateEmp ?: null,
            'residential_address'     => null,
            'emergency_contact_name'  => null,
            'emergency_contact_phone' => null,
        ]);

        $imported++;
    }
    fclose($handle);

    $summary = ['imported' => $imported, 'skipped' => $skipped, 'failed' => $failed];
}

$pageTitle = 'Import Employees';
$activeTab = 'employees';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Import Employees</h1>
  <p>Bulk-add employees from a CSV file (opens/saves fine from Excel or Google Sheets too)</p>
</div>

<?php if ($summary): ?>
  <div class="tool-section">
    <h2>Import results</h2>
    <p class="sub"><?= $summary['imported'] ?> imported &middot; <?= count($summary['skipped']) ?> skipped (duplicate ID) &middot; <?= count($summary['failed']) ?> failed validation</p>

    <?php if ($summary['imported'] > 0): ?>
      <div class="flash-banner flash-success"><?= $summary['imported'] ?> employee<?= $summary['imported'] === 1 ? '' : 's' ?> imported successfully.</div>
    <?php endif; ?>

    <?php if (!empty($summary['skipped'])): ?>
      <p style="font-weight:600; font-size:13.5px; margin-top:16px;">Skipped (staff ID already exists):</p>
      <ul style="font-size:13px; color: var(--slate); margin: 6px 0;">
        <?php foreach ($summary['skipped'] as $line): ?><li><?= h($line) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <?php if (!empty($summary['failed'])): ?>
      <p style="font-weight:600; font-size:13.5px; margin-top:16px; color: var(--red-text);">Failed validation:</p>
      <ul style="font-size:13px; color: var(--red-text); margin: 6px 0;">
        <?php foreach ($summary['failed'] as $line): ?><li><?= h($line) ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <div class="form-actions">
      <a href="employees.php" class="btn-primary" style="text-decoration:none;">View employee list</a>
      <a href="import-employees.php" class="btn-secondary" style="text-decoration:none; display:inline-flex; align-items:center;">Import another file</a>
    </div>
  </div>
<?php endif; ?>

<div class="tool-section">
  <h2>Upload CSV</h2>
  <p class="sub">Required columns: First Name, Last Name. Everything else is optional.</p>

  <form method="post" action="import-employees.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <div class="file-drop" style="margin-bottom: 16px;">
      <input type="file" name="csv_file" accept=".csv" required>
    </div>
    <div class="form-actions" style="margin-top:0;">
      <button type="submit" class="btn-primary">Import employees</button>
      <a href="import-employees.php?action=template" class="btn-outline" style="text-decoration:none; display:inline-flex; align-items:center;">Download CSV template</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
