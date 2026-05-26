CREATE DATABASE IF NOT EXISTS task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE task_manager;

CREATE TABLE IF NOT EXISTS roles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  label VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS permissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  label VARCHAR(140) NOT NULL
);

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id INT NOT NULL,
  permission_id INT NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS departments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  department_id INT NULL,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  email VARCHAR(180) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'employee') NOT NULL DEFAULT 'employee',
  status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  email_verified_at TIMESTAMP NULL,
  reset_token VARCHAR(120) NULL,
  reset_token_expires_at TIMESTAMP NULL,
  last_login_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_users_role_status (role, status),
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
);

DELIMITER //
CREATE PROCEDURE add_user_column_if_missing(IN p_column_name VARCHAR(64), IN p_column_definition TEXT)
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = p_column_name
  ) THEN
    SET @sql = CONCAT('ALTER TABLE users ADD COLUMN ', p_column_name, ' ', p_column_definition);
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
  END IF;
END//
DELIMITER ;

CALL add_user_column_if_missing('department_id', 'INT NULL');
CALL add_user_column_if_missing('email', 'VARCHAR(180) NULL');
CALL add_user_column_if_missing('status', 'ENUM(''active'', ''inactive'') NOT NULL DEFAULT ''active''');
CALL add_user_column_if_missing('email_verified_at', 'TIMESTAMP NULL');
CALL add_user_column_if_missing('reset_token', 'VARCHAR(120) NULL');
CALL add_user_column_if_missing('reset_token_expires_at', 'TIMESTAMP NULL');
CALL add_user_column_if_missing('last_login_at', 'TIMESTAMP NULL');
CALL add_user_column_if_missing('updated_at', 'TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP');
DROP PROCEDURE add_user_column_if_missing;

CREATE TABLE IF NOT EXISTS task_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  color VARCHAR(20) DEFAULT '#137c8b'
);

CREATE TABLE IF NOT EXISTS tasks (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  parent_task_id BIGINT NULL,
  category_id INT NULL,
  created_by INT NOT NULL,
  title VARCHAR(180) NOT NULL,
  description TEXT NOT NULL,
  priority ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium',
  status ENUM('pending', 'in_progress', 'completed', 'validated') NOT NULL DEFAULT 'pending',
  due_date DATE NOT NULL,
  progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
  recurrence_rule VARCHAR(120) NULL,
  ai_priority_score DECIMAL(5,2) DEFAULT 0,
  estimated_minutes INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FULLTEXT INDEX ft_tasks_search (title, description),
  INDEX idx_tasks_status_due (status, due_date),
  INDEX idx_tasks_priority_due (priority, due_date),
  FOREIGN KEY (parent_task_id) REFERENCES tasks(id) ON DELETE SET NULL,
  FOREIGN KEY (category_id) REFERENCES task_categories(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS task_assignments (
  task_id BIGINT NOT NULL,
  user_id INT NOT NULL,
  assigned_by INT NOT NULL,
  assigned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (task_id, user_id),
  INDEX idx_assignment_user (user_id),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (assigned_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS task_dependencies (
  task_id BIGINT NOT NULL,
  depends_on_task_id BIGINT NOT NULL,
  PRIMARY KEY (task_id, depends_on_task_id),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (depends_on_task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS tags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS task_tags (
  task_id BIGINT NOT NULL,
  tag_id INT NOT NULL,
  PRIMARY KEY (task_id, tag_id),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (tag_id) REFERENCES tags(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS task_comments (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  task_id BIGINT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_comments_task (task_id, created_at),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS files (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  task_id BIGINT NULL,
  uploaded_by INT NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  size_bytes BIGINT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS task_history (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  task_id BIGINT NOT NULL,
  user_id INT NULL,
  field_name VARCHAR(80) NOT NULL,
  old_value TEXT NULL,
  new_value TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_history_task (task_id, created_at),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  task_id BIGINT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  type VARCHAR(60) NOT NULL DEFAULT 'system',
  read_at TIMESTAMP NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user_read (user_id, read_at, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS activity_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(160) NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_logs_created (created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

INSERT IGNORE INTO roles (name, label) VALUES ('admin', 'Administrateur'), ('employee', 'Utilisateur');
INSERT IGNORE INTO permissions (name, label) VALUES
('users.manage', 'Gerer les utilisateurs'),
('tasks.manage', 'Gerer toutes les taches'),
('tasks.own', 'Gerer ses taches'),
('stats.view', 'Voir les statistiques'),
('logs.view', 'Voir les journaux');

INSERT IGNORE INTO departments (name) VALUES ('Direction'), ('Operations'), ('Support'), ('Informatique');
INSERT IGNORE INTO task_categories (name, color) VALUES ('Operations', '#137c8b'), ('Finance', '#d97706'), ('Support', '#15803d'), ('Projet', '#4f46e5');

INSERT INTO users (id, department_id, full_name, username, email, password, role, status, email_verified_at) VALUES
(1, 1, 'Admin Principal', 'admin', 'admin@example.com', '$2y$10$Ag.Wo7HPHdXYI/04GLkrbuNSXCbqKsuiID0kKDGPd7Du6r4HqOu36', 'admin', 'active', NOW()),
(2, 2, 'Utilisateur Demo', 'user', 'user@example.com', '$2y$10$cTn9zI0OfYLl2g4q4IYEGuunLAeiiJ8l1/Bmx/HlUTjS56bElH/Si', 'employee', 'active', NOW())
ON DUPLICATE KEY UPDATE
department_id = VALUES(department_id),
full_name = VALUES(full_name),
username = VALUES(username),
email = VALUES(email),
password = VALUES(password),
role = VALUES(role),
status = VALUES(status),
email_verified_at = VALUES(email_verified_at);

INSERT IGNORE INTO tasks (id, category_id, created_by, title, description, priority, status, due_date, progress, estimated_minutes) VALUES
(1, 4, 1, 'Preparer le rapport hebdomadaire', 'Compiler les indicateurs, commenter les risques et envoyer le rapport de suivi.', 'high', 'in_progress', DATE_ADD(CURDATE(), INTERVAL 2 DAY), 55, 180),
(2, 3, 1, 'Verifier les tickets critiques', 'Analyser les incidents urgents et valider le plan de resolution.', 'urgent', 'pending', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 10, 120),
(3, 2, 1, 'Cloturer les validations budget', 'Controler les pieces et marquer la tache comme validee apres verification.', 'medium', 'completed', DATE_SUB(CURDATE(), INTERVAL 1 DAY), 100, 90);

INSERT IGNORE INTO task_assignments (task_id, user_id, assigned_by) VALUES (1, 2, 1), (2, 2, 1), (3, 2, 1);
INSERT IGNORE INTO notifications (user_id, task_id, title, body, type) VALUES
(2, 1, 'Tache en cours', 'Le rapport hebdomadaire attend une mise a jour.', 'deadline'),
(2, 2, 'Tache urgente', 'Un ticket critique vous a ete assigne.', 'task_assigned');
