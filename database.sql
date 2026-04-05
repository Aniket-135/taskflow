-- ============================================================
--  TaskFlow Database Setup
--  Run this in phpMyAdmin or MySQL CLI
-- ============================================================

CREATE DATABASE IF NOT EXISTS taskflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE taskflow;

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,
    role        ENUM('manager','employee') NOT NULL DEFAULT 'employee',
    manager_id  INT           NULL,
    avatar      VARCHAR(5)    NOT NULL DEFAULT 'U',
    created_at  TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (manager_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Tasks ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS tasks (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    title        VARCHAR(200)  NOT NULL,
    description  TEXT,
    assigned_to  INT           NOT NULL,
    assigned_by  INT           NOT NULL,
    status       ENUM('pending','in-progress','done') NOT NULL DEFAULT 'pending',
    priority     ENUM('low','medium','high')          NOT NULL DEFAULT 'medium',
    brand        ENUM('Acwo','Mobilla','Cellcom')     NULL,
    due_date     DATE          NOT NULL,
    created_at   TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP     NULL,
    attachment   VARCHAR(255)  NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (assigned_by) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Upgrade: add attachment column if upgrading from older version ──
ALTER TABLE tasks ADD COLUMN IF NOT EXISTS attachment VARCHAR(255) NULL AFTER completed_at;


INSERT INTO users (name, email, password, role, manager_id, avatar) VALUES
('Priya Sharma',  'priya@taskflow.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager',  NULL, 'PS'),
('Arjun Mehta',   'arjun@taskflow.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'manager',  NULL, 'AM'),
('Sneha Patel',   'sneha@taskflow.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 1,    'SP'),
('Rahul Verma',   'rahul@taskflow.com',    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 1,    'RV'),
('Kavita Nair',   'kavita@taskflow.com',   '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 2,    'KN'),
('Dev Joshi',     'dev@taskflow.com',      '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'employee', 2,    'DJ');

-- ── Demo Tasks ────────────────────────────────────────────────
-- assigned_to/assigned_by IDs: 1=Priya(mgr), 2=Arjun(mgr), 3=Sneha(emp), 4=Rahul(emp), 5=Kavita(emp), 6=Dev(emp)
INSERT INTO tasks (title, description, assigned_to, assigned_by, status, priority, due_date, completed_at) VALUES
('Q3 Financial Report',     'Compile and review all Q3 numbers',        3, 1, 'done',        'high',   '2025-03-15', '2025-03-14 10:00:00'),
('Client Onboarding Deck',  'Prepare slides for new client Zenith Corp', 4, 1, 'in-progress', 'high',   CURDATE(),    NULL),
('Database Optimization',   'Reduce query response time by 30%',        5, 2, 'done',        'medium', '2025-02-28', '2025-02-27 15:30:00'),
('UI Bug Fixes Sprint',     'Fix 15 open bugs from backlog',            6, 2, 'pending',     'low',    DATE_ADD(CURDATE(), INTERVAL 5 DAY), NULL),
('Social Media Content',    'Write posts for April calendar',           3, 1, 'in-progress', 'medium', DATE_ADD(CURDATE(), INTERVAL 2 DAY), NULL),
('API Documentation',       'Document all v2 endpoints',               5, 2, 'done',        'high',   '2025-01-20', '2025-01-19 09:00:00'),
('Team Performance Review', 'Evaluate Q1 employee metrics',            4, 1, 'done',        'high',   '2025-02-10', '2025-02-09 17:00:00');
