-- Task Manager database schema
-- Import with: mysql -u root -p task_manager < task_manager.sql

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,      -- stores a bcrypt hash, never plain text
  role ENUM('manager','user') NOT NULL DEFAULT 'user',
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  description TEXT,
  status ENUM('pending','completed') NOT NULL DEFAULT 'pending',
  priority ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
  due_date DATE NULL,
  remarks TEXT,
  user_id INT NOT NULL,                -- who the task is assigned to
  created_by INT NOT NULL,             -- which manager created it
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- No seed account is included on purpose: rather than ship a hash that hasn't
-- been verified against this exact PHP/bcrypt build, just create your first
-- manager account through register.php once the app is running (select
-- "Manager" as the role on the registration form). That's the normal flow
-- and guarantees the password hash is generated correctly on your machine.
