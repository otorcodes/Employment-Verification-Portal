-- ============================================================================
-- Seed data — for local development/testing only.
-- Default admin login: username "admin", password "Admin@12345"
-- CHANGE THIS PASSWORD before deploying anywhere near production.
-- ============================================================================

USE employee_verification_portal;

INSERT INTO departments (name, description) VALUES
    ('Finance & Treasury',       'Budgeting, payments, and financial reporting'),
    ('Information Technology',   'Systems, infrastructure, and support'),
    ('Human Resources',          'Recruitment, staff welfare, and policy'),
    ('Operations',               'Logistics and day-to-day operations'),
    ('Legal & Compliance',       'Regulatory and contractual matters');

-- Password hash below is password_hash('Admin@12345', PASSWORD_DEFAULT)
INSERT INTO admins (full_name, username, email, password_hash, role) VALUES
    ('System Administrator', 'admin', 'admin@company.com',
     '$2y$10$E/zlEon2TsA5YffbcVD9oeh25NLD1n6I6PBzZ5DuHUL3dTwmmAfpW', 'super_admin');

INSERT INTO employees
    (employee_id, first_name, last_name, gender, date_of_birth, phone_number, email,
     department_id, position, employment_type, employment_status, date_employed, residential_address)
VALUES
    ('EMP-0001', 'Adaeze', 'Okonkwo', 'female', '1990-04-12', '+2348035550142', 'a.okonkwo@company.com',
     (SELECT id FROM departments WHERE name = 'Finance & Treasury'),
     'Senior Financial Analyst', 'full_time', 'active', '2019-03-11', 'Enugu, Nigeria'),
    ('EMP-0002', 'Tunde', 'Bakare', 'male', '1993-09-02', '+2348035550198', 't.bakare@company.com',
     (SELECT id FROM departments WHERE name = 'Information Technology'),
     'IT Support Engineer', 'full_time', 'active', '2021-07-02', 'Lagos, Nigeria'),
    ('EMP-0003', 'Grace', 'Umeh', 'female', '1988-01-23', '+2348035550221', 'g.umeh@company.com',
     (SELECT id FROM departments WHERE name = 'Human Resources'),
     'HR Business Partner', 'full_time', 'active', '2017-11-20', 'Enugu, Nigeria'),
    ('EMP-0004', 'Ifeanyi', 'Nwachukwu', 'male', '1995-06-15', '+2348035550309', 'i.nwachukwu@company.com',
     (SELECT id FROM departments WHERE name = 'Operations'),
     'Logistics Coordinator', 'full_time', 'inactive', '2022-01-15', 'Port Harcourt, Nigeria'),
    ('EMP-0005', 'Blessing', 'Eze', 'female', '1991-12-08', '+2348035550456', 'b.eze@company.com',
     (SELECT id FROM departments WHERE name = 'Legal & Compliance'),
     'Compliance Officer', 'full_time', 'suspended', '2020-06-08', 'Abuja, Nigeria');

INSERT INTO settings (setting_key, setting_value) VALUES
    ('company_name', 'Your Company Ltd'),
    ('company_logo', 'assets/img/logo.png'),
    ('theme_color', '#2554E0');

-- Sample verification attempts, so the dashboard's "Recent Verification
-- Requests" widget has real activity to display.
INSERT INTO verification_logs (employee_id, search_term, search_method, result, ip_address, user_agent, created_at) VALUES
    (1, 'EMP-0001', 'employee_id', 'found',     '105.112.4.21',  'Mozilla/5.0', NOW() - INTERVAL 2 HOUR),
    (2, 'EMP-0002', 'employee_id', 'found',     '197.210.5.8',   'Mozilla/5.0', NOW() - INTERVAL 5 HOUR),
    (NULL, 'EMP-9981', 'employee_id', 'not_found', '41.203.88.14', 'Mozilla/5.0', NOW() - INTERVAL 1 DAY),
    (3, 'EMP-0003', 'employee_id', 'found',     '105.112.4.21',  'Mozilla/5.0', NOW() - INTERVAL 1 DAY),
    (5, 'EMP-0005', 'employee_id', 'found',     '154.113.16.2',  'Mozilla/5.0', NOW() - INTERVAL 2 DAY);
