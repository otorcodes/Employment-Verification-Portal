<?php
/**
 * admin/tools.php
 *
 * Backup & restore hub. Backups are created with mysqldump and listed
 * for download; restore runs an uploaded .sql file back through the
 * mysql client. Both shell out rather than reimplementing a dump/import
 * engine in PHP — mysqldump already handles this correctly, including
 * DROP TABLE IF EXISTS before each CREATE TABLE, which is exactly what
 * makes a restore onto an existing database safe to run.
 *
 * Credentials are never passed on the command line (which would be
 * visible to anyone who can run `ps aux` on the server) — instead a
 * temporary --defaults-extra-file is written with 0600 permissions,
 * used for the single command, then deleted immediately.
 *
 * Restore is destructive, so it's restricted to super_admin and
 * requires a typed confirmation, not just a click.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';

require_login();

define('BACKUP_DIR', BASE_PATH . '/database/backups');

/** Runs a mysqldump/mysql command with credentials in a temp file, never on the command line. */
function run_db_command(string $binary, string $direction, string $dataFile): array
{
    // Restore needs DROP/CREATE privileges the app's regular DB_USER
    // deliberately doesn't have (see config/database.php). Backups only
    // need SELECT, which the regular app user already has.
    $user = $direction === 'restore' ? DB_ADMIN_USER : DB_USER;
    $pass = $direction === 'restore' ? DB_ADMIN_PASS : DB_PASS;

    $tmpCnf = tempnam(sys_get_temp_dir(), 'evpcnf');
    file_put_contents($tmpCnf, "[client]\nhost=" . DB_HOST . "\nuser=" . $user . "\npassword=" . $pass . "\n");
    chmod($tmpCnf, 0600);

    $errFile = tempnam(sys_get_temp_dir(), 'evperr');

    $cnfArg  = escapeshellarg('--defaults-extra-file=' . $tmpCnf);
    $dbArg   = escapeshellarg(DB_NAME);
    $fileArg = escapeshellarg($dataFile);
    $errArg  = escapeshellarg($errFile);

    if ($direction === 'dump') {
        // --single-transaction takes a consistent InnoDB snapshot instead
        // of locking tables — works with the app's least-privilege DB
        // user (no LOCK TABLES grant) and doesn't block writes mid-backup.
        // stdout (the dump) and stderr (errors) go to separate files —
        // merging them with 2>&1 here would corrupt the dump file with
        // error text on failure, and leave PHP with nothing to report.
        // --defaults-extra-file MUST be the first argument — the client
        // tools only recognize it as a bootstrap option in that position.
        $cmd = "{$binary} {$cnfArg} --single-transaction --quick {$dbArg} > {$fileArg} 2> {$errArg}";
    } else {
        $cmd = "{$binary} {$cnfArg} {$dbArg} < {$fileArg} 2> {$errArg}";
    }

    exec($cmd, $output, $exitCode);

    $errorText = trim((string) file_get_contents($errFile));
    unlink($tmpCnf);
    unlink($errFile);

    return ['success' => $exitCode === 0, 'output' => $errorText];
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// --- Create a backup ---
if ($action === 'backup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        flash_set('error', 'Your session expired. Please try again.');
    } else {
        $filename = 'backup_' . date('Y-m-d_His') . '.sql';
        $result = run_db_command('mysqldump', 'dump', BACKUP_DIR . '/' . $filename);

        if ($result['success'] && filesize(BACKUP_DIR . '/' . $filename) > 0) {
            flash_set('success', "Backup created: {$filename}");
        } else {
            @unlink(BACKUP_DIR . '/' . $filename);
            flash_set('error', 'Backup failed: ' . $result['output']);
        }
    }
    header('Location: tools.php');
    exit;
}

// --- Download a backup (goes through PHP so auth is always enforced, regardless of web server config) ---
if ($action === 'download') {
    $filename = basename($_GET['file'] ?? ''); // basename() blocks path traversal
    $path = BACKUP_DIR . '/' . $filename;

    if ($filename === '' || !is_file($path) || pathinfo($path, PATHINFO_EXTENSION) !== 'sql') {
        flash_set('error', 'That backup file could not be found.');
        header('Location: tools.php');
        exit;
    }

    header('Content-Type: application/sql');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// --- Delete a backup ---
if ($action === 'delete_backup' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        flash_set('error', 'Your session expired. Please try again.');
    } else {
        $filename = basename($_POST['file'] ?? '');
        $path = BACKUP_DIR . '/' . $filename;
        if ($filename !== '' && is_file($path) && pathinfo($path, PATHINFO_EXTENSION) === 'sql') {
            unlink($path);
            flash_set('success', "Deleted {$filename}.");
        }
    }
    header('Location: tools.php');
    exit;
}

// --- Restore from an uploaded .sql file (destructive — super_admin only) ---
$restoreError = null;
if ($action === 'restore' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_role(['super_admin']);

    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        flash_set('error', 'Your session expired. Please try again.');
        header('Location: tools.php');
        exit;
    }

    if (($_POST['confirm_text'] ?? '') !== 'RESTORE') {
        $restoreError = 'You must type RESTORE exactly to confirm this destructive action.';
    } else {
        $file = $_FILES['restore_file'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            $restoreError = 'Please choose a valid .sql file to restore.';
        } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'sql') {
            $restoreError = 'The restore file must be a .sql file.';
        } else {
            $result = run_db_command('mysql', 'restore', $file['tmp_name']);
            if ($result['success']) {
                flash_set('success', 'Database restored successfully from ' . h($file['name']) . '.');
                header('Location: tools.php');
                exit;
            }
            $restoreError = 'Restore failed: ' . $result['output'];
        }
    }
}

// --- List existing backups for the page ---
$backups = [];
foreach (glob(BACKUP_DIR . '/*.sql') as $path) {
    $backups[] = [
        'name' => basename($path),
        'size' => filesize($path),
        'time' => filemtime($path),
    ];
}
usort($backups, fn($a, $b) => $b['time'] <=> $a['time']);

function format_bytes(int $bytes): string
{
    return $bytes > 1024 * 1024
        ? round($bytes / 1024 / 1024, 2) . ' MB'
        : round($bytes / 1024, 1) . ' KB';
}

$pageTitle = 'Backup & Restore';
$activeTab = 'tools';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Backup &amp; Restore</h1>
  <p>Download a snapshot of the database, or restore from a previous backup</p>
</div>

<div class="tool-section">
  <h2>Create a backup</h2>
  <p class="sub">Generates a full SQL dump of the current database — schema and data together.</p>
  <form method="post" action="tools.php">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="backup">
    <button type="submit" class="btn-primary">Create backup now</button>
  </form>
</div>

<div class="tool-section">
  <h2>Existing backups</h2>
  <p class="sub"><?= count($backups) ?> backup file<?= count($backups) === 1 ? '' : 's' ?> stored on this server</p>

  <?php if (empty($backups)): ?>
    <p style="font-size:13.5px; color: var(--slate);">No backups yet — create one above.</p>
  <?php else: ?>
    <table class="data-table">
      <thead><tr><th>File</th><th>Size</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody>
        <?php foreach ($backups as $b): ?>
          <tr>
            <td class="mono"><?= h($b['name']) ?></td>
            <td><?= format_bytes($b['size']) ?></td>
            <td><?= h(date('d M Y, H:i', $b['time'])) ?></td>
            <td class="row-actions">
              <a class="icon-link" href="tools.php?action=download&file=<?= urlencode($b['name']) ?>" title="Download">&#11015;</a>
              <form method="post" action="tools.php" style="display:inline;" onsubmit="return confirm('Delete this backup permanently?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_backup">
                <input type="hidden" name="file" value="<?= h($b['name']) ?>">
                <button type="submit" class="icon-link" style="background:none; border:none; cursor:pointer; padding:0;" title="Delete">&#128465;</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="tool-section" style="border-color: var(--red-bg);">
  <h2 style="color: var(--red-text);">Restore from backup</h2>
  <p class="sub">This <strong>replaces all current data</strong> with the contents of the uploaded file. This cannot be undone. Super admin only.</p>

  <?php if ($restoreError): ?>
    <div class="flash-banner flash-error"><?= h($restoreError) ?></div>
  <?php endif; ?>

  <form method="post" action="tools.php" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="restore">

    <div class="file-drop" style="margin-bottom: 16px;">
      <input type="file" name="restore_file" accept=".sql" required>
    </div>

    <label for="confirm_text">Type <strong>RESTORE</strong> to confirm</label>
    <input type="text" id="confirm_text" name="confirm_text" placeholder="RESTORE" style="max-width:220px; font-family: var(--font-mono); padding:10px 12px; border:1px solid var(--line); border-radius:8px; margin-bottom:16px;">

    <div class="form-actions" style="margin-top:0;">
      <button type="submit" class="btn-danger">Restore database</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
n