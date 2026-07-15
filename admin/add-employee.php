<?php
/**
 * admin/add-employee.php
 *
 * Creates a new employee: auto-generates the employee_id, validates
 * every field server-side, validates/stores an optional photo upload,
 * then inserts via create_employee().
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/flash.php';
require_once __DIR__ . '/../includes/employee_helpers.php';
require_once __DIR__ . '/../includes/upload_helpers.php';

require_login();

$departments = get_all_departments();
$errors = [];

// Pre-fill values: start blank, but keep whatever was submitted if validation fails
$values = [
    'first_name' => '', 'last_name' => '', 'other_name' => '', 'gender' => '',
    'date_of_birth' => '', 'phone_number' => '', 'email' => '', 'department_id' => '',
    'position' => '', 'employment_type' => 'full_time', 'employment_status' => 'active',
    'date_employed' => '', 'residential_address' => '',
    'emergency_contact_name' => '', 'emergency_contact_phone' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? '')) {
        $errors['form'] = 'Your session expired. Please try again.';
    } else {
        foreach ($values as $key => $default) {
            $values[$key] = trim($_POST[$key] ?? '');
        }

        // <select> fields should always arrive with a value from a real
        // browser, but never trust that — fall back to a safe default
        // rather than let an empty string hit a MySQL ENUM column.
        $validTypes    = ['full_time', 'part_time', 'contract', 'intern'];
        $validStatuses = ['active', 'inactive', 'suspended', 'terminated'];

        if (!in_array($values['employment_type'], $validTypes, true)) {
            $values['employment_type'] = 'full_time';
        }
        if (!in_array($values['employment_status'], $validStatuses, true)) {
            $values['employment_status'] = 'active';
        }

        // --- Server-side validation (never trust the client) ---
        if ($values['first_name'] === '') {
            $errors['first_name'] = 'First name is required.';
        }
        if ($values['last_name'] === '') {
            $errors['last_name'] = 'Last name is required.';
        }
        if ($values['email'] !== '' && !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($values['date_of_birth'] !== '' && !strtotime($values['date_of_birth'])) {
            $errors['date_of_birth'] = 'Enter a valid date.';
        }
        if ($values['date_employed'] !== '' && !strtotime($values['date_employed'])) {
            $errors['date_employed'] = 'Enter a valid date.';
        }
        if ($values['department_id'] !== '' && !in_array((int) $values['department_id'], array_column($departments, 'id'), true)) {
            $errors['department_id'] = 'Select a valid department.';
        }

        // --- Photo upload (validated regardless of other errors, so we
        // can report a photo problem alongside everything else) ---
        $photoResult = handle_photo_upload($_FILES['photo'] ?? []);
        if (!$photoResult['success']) {
            $errors['photo'] = $photoResult['error'];
        }

        if (empty($errors)) {
            $employeeId = generate_next_employee_id();

            create_employee([
                'employee_id'             => $employeeId,
                'first_name'              => $values['first_name'],
                'last_name'               => $values['last_name'],
                'other_name'              => $values['other_name'] ?: null,
                'gender'                  => $values['gender'] ?: null,
                'date_of_birth'           => $values['date_of_birth'] ?: null,
                'photo_path'              => $photoResult['filename'] ?? null,
                'phone_number'            => $values['phone_number'] ?: null,
                'email'                   => $values['email'] ?: null,
                'department_id'           => $values['department_id'] ?: null,
                'position'                => $values['position'] ?: null,
                'employment_type'         => $values['employment_type'],
                'employment_status'       => $values['employment_status'],
                'date_employed'           => $values['date_employed'] ?: null,
                'residential_address'     => $values['residential_address'] ?: null,
                'emergency_contact_name'  => $values['emergency_contact_name'] ?: null,
                'emergency_contact_phone' => $values['emergency_contact_phone'] ?: null,
            ]);

            flash_set('success', "Employee {$employeeId} ({$values['first_name']} {$values['last_name']}) added successfully.");
            header('Location: employees.php');
            exit;
        }

        // A failed photo upload shouldn't leave an orphaned file if some
        // other field also failed validation on the same submission.
        if (empty($errors['photo']) && !empty($photoResult['filename'])) {
            delete_photo_file($photoResult['filename']);
        }
    }
}

$nextId = generate_next_employee_id();

$pageTitle = 'Add New Employee';
$activeTab = 'add';
require __DIR__ . '/../includes/admin_header.php';
?>

<div class="admin-heading">
  <h1>Add New Employee</h1>
  <p>Create a new employee profile for verification. Staff ID <strong class="mono">#<?= h($nextId) ?></strong> will be assigned automatically.</p>
</div>

<?php if (!empty($errors['form'])): ?>
  <div class="flash-banner flash-error"><?= h($errors['form']) ?></div>
<?php endif; ?>

<form class="form-panel" method="post" action="add-employee.php" enctype="multipart/form-data" style="max-width: 720px;">
  <?= csrf_field() ?>

  <div class="form-grid">
    <div>
      <label for="first_name">First name *</label>
      <input type="text" id="first_name" name="first_name" value="<?= h($values['first_name']) ?>">
      <?php if (!empty($errors['first_name'])): ?><span class="field-error"><?= h($errors['first_name']) ?></span><?php endif; ?>
    </div>
    <div>
      <label for="last_name">Last name *</label>
      <input type="text" id="last_name" name="last_name" value="<?= h($values['last_name']) ?>">
      <?php if (!empty($errors['last_name'])): ?><span class="field-error"><?= h($errors['last_name']) ?></span><?php endif; ?>
    </div>

    <div>
      <label for="other_name">Other name</label>
      <input type="text" id="other_name" name="other_name" value="<?= h($values['other_name']) ?>">
    </div>
    <div>
      <label for="gender">Gender</label>
      <select id="gender" name="gender">
        <option value="">Select</option>
        <option value="male" <?= $values['gender'] === 'male' ? 'selected' : '' ?>>Male</option>
        <option value="female" <?= $values['gender'] === 'female' ? 'selected' : '' ?>>Female</option>
        <option value="other" <?= $values['gender'] === 'other' ? 'selected' : '' ?>>Other</option>
      </select>
    </div>

    <div>
      <label for="date_of_birth">Date of birth</label>
      <input type="date" id="date_of_birth" name="date_of_birth" value="<?= h($values['date_of_birth']) ?>">
      <?php if (!empty($errors['date_of_birth'])): ?><span class="field-error"><?= h($errors['date_of_birth']) ?></span><?php endif; ?>
    </div>
    <div>
      <label for="phone_number">Phone number</label>
      <input type="text" id="phone_number" name="phone_number" value="<?= h($values['phone_number']) ?>" placeholder="+234...">
    </div>

    <div class="full">
      <label for="email">Email address</label>
      <input type="text" id="email" name="email" value="<?= h($values['email']) ?>" placeholder="name@company.com">
      <?php if (!empty($errors['email'])): ?><span class="field-error"><?= h($errors['email']) ?></span><?php endif; ?>
    </div>

    <div>
      <label for="department_id">Department</label>
      <select id="department_id" name="department_id">
        <option value="">Select department</option>
        <?php foreach ($departments as $dept): ?>
          <option value="<?= (int) $dept['id'] ?>" <?= $values['department_id'] === (string) $dept['id'] ? 'selected' : '' ?>><?= h($dept['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <?php if (!empty($errors['department_id'])): ?><span class="field-error"><?= h($errors['department_id']) ?></span><?php endif; ?>
    </div>
    <div>
      <label for="position">Position</label>
      <input type="text" id="position" name="position" value="<?= h($values['position']) ?>" placeholder="e.g. Financial Analyst">
    </div>

    <div>
      <label for="employment_type">Employment type</label>
      <select id="employment_type" name="employment_type">
        <?php foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'intern' => 'Intern'] as $val => $label): ?>
          <option value="<?= $val ?>" <?= $values['employment_type'] === $val ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label for="employment_status">Employment status</label>
      <select id="employment_status" name="employment_status">
        <?php foreach (['active' => 'Active', 'inactive' => 'Inactive', 'suspended' => 'Suspended', 'terminated' => 'Terminated'] as $val => $label): ?>
          <option value="<?= $val ?>" <?= $values['employment_status'] === $val ? 'selected' : '' ?>><?= $label ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="full">
      <label for="date_employed">Date employed</label>
      <input type="date" id="date_employed" name="date_employed" value="<?= h($values['date_employed']) ?>">
      <?php if (!empty($errors['date_employed'])): ?><span class="field-error"><?= h($errors['date_employed']) ?></span><?php endif; ?>
    </div>

    <div class="full">
      <label for="residential_address">Residential address</label>
      <input type="text" id="residential_address" name="residential_address" value="<?= h($values['residential_address']) ?>">
    </div>

    <div>
      <label for="emergency_contact_name">Emergency contact name</label>
      <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="<?= h($values['emergency_contact_name']) ?>">
    </div>
    <div>
      <label for="emergency_contact_phone">Emergency contact phone</label>
      <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" value="<?= h($values['emergency_contact_phone']) ?>">
    </div>

    <div class="full">
      <label for="photo">Employee photo</label>
      <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">
      <p style="font-size:12px; color: var(--slate); margin: 6px 0 0;">JPEG, PNG, or WebP. Max 2MB. Optional — an initials avatar is used if left blank.</p>
      <?php if (!empty($errors['photo'])): ?><span class="field-error"><?= h($errors['photo']) ?></span><?php endif; ?>
    </div>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn-primary">Create employee</button>
    <a href="employees.php" class="btn-secondary" style="text-decoration:none; display:inline-flex; align-items:center;">Cancel</a>
  </div>
</form>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
