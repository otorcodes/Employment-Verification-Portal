<?php
/**
 * includes/employee_helpers.php
 *
 * Read-only + write query helpers for employees, departments, and
 * verification logs — single-organization, no company scoping.
 */

function get_employee_stats(): array
{
    $pdo = get_db_connection();

    $totals = $pdo->query(
        "SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN employment_status = 'active' THEN 1 ELSE 0 END) AS active
         FROM employees"
    )->fetch();

    $departmentCount = (int) $pdo->query('SELECT COUNT(*) FROM departments')->fetchColumn();

    $total  = (int) $totals['total'];
    $active = (int) $totals['active'];

    return [
        'total'       => $total,
        'active'      => $active,
        'inactive'    => $total - $active,
        'departments' => $departmentCount,
    ];
}

function get_recent_employees(int $limit = 5): array
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT e.employee_id, e.first_name, e.last_name, e.employment_status, e.created_at, d.name AS department_name
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id
         ORDER BY e.created_at DESC, e.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function get_recent_verification_logs(int $limit = 5): array
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT v.search_term, v.search_method, v.result, v.created_at,
                e.first_name, e.last_name
         FROM verification_logs v
         LEFT JOIN employees e ON e.id = v.employee_id
         ORDER BY v.created_at DESC, v.id DESC
         LIMIT :limit'
    );
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchAll();
}

function get_department_employee_counts(): array
{
    $pdo = get_db_connection();

    return $pdo->query(
        "SELECT d.name, COUNT(e.id) AS employee_count
         FROM departments d
         LEFT JOIN employees e ON e.department_id = d.id
         GROUP BY d.id, d.name
         ORDER BY d.name"
    )->fetchAll();
}

function get_all_departments(): array
{
    return get_db_connection()->query('SELECT id, name FROM departments ORDER BY name')->fetchAll();
}

/** Generates the next sequential employee_id, e.g. EMP-0001, EMP-0002... */
function generate_next_employee_id(): string
{
    $pdo = get_db_connection();
    $max = (int) $pdo->query(
        "SELECT MAX(CAST(SUBSTRING(employee_id, 5) AS UNSIGNED)) FROM employees WHERE employee_id LIKE 'EMP-%'"
    )->fetchColumn();

    return sprintf('EMP-%04d', $max + 1);
}

/**
 * Searchable, filterable, paginated employee list.
 *
 * @return array{rows: array, total: int, page: int, per_page: int, total_pages: int}
 */
function search_employees(string $search, string $departmentId, string $status, int $page, int $perPage): array
{
    $pdo    = get_db_connection();
    $where  = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(e.employee_id LIKE :search1 OR e.first_name LIKE :search2 OR e.last_name LIKE :search3
                     OR e.email LIKE :search4 OR e.phone_number LIKE :search5)';
        $needle = '%' . $search . '%';
        $params['search1'] = $needle;
        $params['search2'] = $needle;
        $params['search3'] = $needle;
        $params['search4'] = $needle;
        $params['search5'] = $needle;
    }

    if ($departmentId !== '') {
        $where[] = 'e.department_id = :department_id';
        $params['department_id'] = $departmentId;
    }

    if ($status !== '') {
        $where[] = 'e.employment_status = :status';
        $params['status'] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM employees e {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($total / $perPage));
    $page       = max(1, min($page, $totalPages));
    $offset     = ($page - 1) * $perPage;

    $stmt = $pdo->prepare(
        "SELECT e.*, d.name AS department_name
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id
         {$whereSql}
         ORDER BY e.created_at DESC, e.id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'rows'        => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
    ];
}

/** Same filters as search_employees(), but returns every matching row — used by exports, never paginated. */
function get_employees_for_export(string $search, string $departmentId, string $status): array
{
    $pdo    = get_db_connection();
    $where  = [];
    $params = [];

    if ($search !== '') {
        $where[] = '(e.employee_id LIKE :search1 OR e.first_name LIKE :search2 OR e.last_name LIKE :search3
                     OR e.email LIKE :search4 OR e.phone_number LIKE :search5)';
        $needle = '%' . $search . '%';
        $params['search1'] = $needle;
        $params['search2'] = $needle;
        $params['search3'] = $needle;
        $params['search4'] = $needle;
        $params['search5'] = $needle;
    }
    if ($departmentId !== '') {
        $where[] = 'e.department_id = :department_id';
        $params['department_id'] = $departmentId;
    }
    if ($status !== '') {
        $where[] = 'e.employment_status = :status';
        $params['status'] = $status;
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmt = $pdo->prepare(
        "SELECT e.*, d.name AS department_name
         FROM employees e
         LEFT JOIN departments d ON d.id = e.department_id
         {$whereSql}
         ORDER BY e.employee_id ASC"
    );
    $stmt->execute($params);

    return $stmt->fetchAll();
}

function get_employee(int $id): ?array
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT e.*, d.name AS department_name
         FROM employees e LEFT JOIN departments d ON d.id = e.department_id
         WHERE e.id = :id'
    );
    $stmt->execute(['id' => $id]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/** Single employee by public employee_id code — used by the public verification portal. */
function find_employee_by_code(string $employeeId): ?array
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT e.*, d.name AS department_name
         FROM employees e LEFT JOIN departments d ON d.id = e.department_id
         WHERE e.employee_id = :employee_id'
    );
    $stmt->execute(['employee_id' => $employeeId]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/** Single employee by email — used by the public verification portal. */
function find_employee_by_email(string $email): ?array
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT e.*, d.name AS department_name
         FROM employees e LEFT JOIN departments d ON d.id = e.department_id
         WHERE e.email = :email'
    );
    $stmt->execute(['email' => $email]);
    $row = $stmt->fetch();

    return $row ?: null;
}

/** Single employee by phone number — used by the public verification portal. */
function find_employee_by_phone(string $phone): ?array
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare(
        'SELECT e.*, d.name AS department_name
         FROM employees e LEFT JOIN departments d ON d.id = e.department_id
         WHERE e.phone_number = :phone'
    );
    $stmt->execute(['phone' => $phone]);
    $row = $stmt->fetch();

    return $row ?: null;
}

function create_employee(array $data): int
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare(
        'INSERT INTO employees
            (employee_id, first_name, last_name, other_name, gender, date_of_birth, photo_path,
             phone_number, email, department_id, position, employment_type, employment_status,
             date_employed, residential_address, emergency_contact_name, emergency_contact_phone)
         VALUES
            (:employee_id, :first_name, :last_name, :other_name, :gender, :date_of_birth, :photo_path,
             :phone_number, :email, :department_id, :position, :employment_type, :employment_status,
             :date_employed, :residential_address, :emergency_contact_name, :emergency_contact_phone)'
    );
    $stmt->execute($data);

    return (int) $pdo->lastInsertId();
}

function update_employee(int $id, array $data): void
{
    $pdo = get_db_connection();
    $data['id'] = $id;

    $stmt = $pdo->prepare(
        'UPDATE employees SET
            first_name = :first_name, last_name = :last_name, other_name = :other_name,
            gender = :gender, date_of_birth = :date_of_birth,
            phone_number = :phone_number, email = :email, department_id = :department_id,
            position = :position, employment_type = :employment_type, employment_status = :employment_status,
            date_employed = :date_employed, residential_address = :residential_address,
            emergency_contact_name = :emergency_contact_name, emergency_contact_phone = :emergency_contact_phone
         WHERE id = :id'
    );
    $stmt->execute($data);
}

function update_employee_photo(int $id, ?string $photoPath): void
{
    $stmt = get_db_connection()->prepare('UPDATE employees SET photo_path = :photo WHERE id = :id');
    $stmt->execute(['photo' => $photoPath, 'id' => $id]);
}

function update_employee_status(int $id, string $status): void
{
    $stmt = get_db_connection()->prepare('UPDATE employees SET employment_status = :status WHERE id = :id');
    $stmt->execute(['status' => $status, 'id' => $id]);
}

/** Deletes an employee record. Returns the photo_path so the caller can delete the file too. */
function delete_employee(int $id): ?string
{
    $pdo  = get_db_connection();
    $stmt = $pdo->prepare('SELECT photo_path FROM employees WHERE id = :id');
    $stmt->execute(['id' => $id]);
    $photoPath = $stmt->fetchColumn();

    $pdo->prepare('DELETE FROM employees WHERE id = :id')->execute(['id' => $id]);

    return $photoPath ?: null;
}

function log_verification_attempt(?int $employeeId, string $searchTerm, string $method, string $result): void
{
    $stmt = get_db_connection()->prepare(
        'INSERT INTO verification_logs (employee_id, search_term, search_method, result, ip_address, user_agent)
         VALUES (:employee_id, :search_term, :method, :result, :ip, :agent)'
    );
    $stmt->execute([
        'employee_id' => $employeeId,
        'search_term' => $searchTerm,
        'method'      => $method,
        'result'      => $result,
        'ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
        'agent'       => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
    ]);
}

/** Filterable, paginated verification log list for the admin logs page. */
function search_verification_logs(string $result, string $method, string $dateFrom, string $dateTo, int $page, int $perPage): array
{
    $pdo    = get_db_connection();
    $where  = [];
    $params = [];

    if ($result !== '') {
        $where[] = 'v.result = :result';
        $params['result'] = $result;
    }
    if ($method !== '') {
        $where[] = 'v.search_method = :method';
        $params['method'] = $method;
    }
    if ($dateFrom !== '') {
        $where[] = 'v.created_at >= :date_from';
        $params['date_from'] = $dateFrom . ' 00:00:00';
    }
    if ($dateTo !== '') {
        $where[] = 'v.created_at <= :date_to';
        $params['date_to'] = $dateTo . ' 23:59:59';
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM verification_logs v {$whereSql}");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($total / $perPage));
    $page       = max(1, min($page, $totalPages));
    $offset     = ($page - 1) * $perPage;

    $stmt = $pdo->prepare(
        "SELECT v.*, e.first_name, e.last_name, e.employee_id AS matched_employee_id
         FROM verification_logs v
         LEFT JOIN employees e ON e.id = v.employee_id
         {$whereSql}
         ORDER BY v.created_at DESC, v.id DESC
         LIMIT :limit OFFSET :offset"
    );
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue('limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue('offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return [
        'rows'        => $stmt->fetchAll(),
        'total'       => $total,
        'page'        => $page,
        'per_page'    => $perPage,
        'total_pages' => $totalPages,
    ];
}
