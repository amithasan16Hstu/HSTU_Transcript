-- MySQL schema for HSTU Online Academic Transcript Distribution System
CREATE DATABASE IF NOT EXISTS transcript_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE transcript_db;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  student_id VARCHAR(64) NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  program VARCHAR(120) NOT NULL,
  session VARCHAR(40) NOT NULL,
  copies INT NOT NULL DEFAULT 1,
  delivery_method ENUM('pickup','courier','email') NOT NULL,
  address VARCHAR(255) NULL,
  status ENUM('pending','approved','rejected','issued') NOT NULL DEFAULT 'pending',
  remarks VARCHAR(255) NULL,
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  payment_txn VARCHAR(120) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Seed admin (password: Admin@123)
INSERT INTO users (name,email,student_id,role,password_hash,created_at)
VALUES ('Administrator','admin@hstu.edu',NULL,'admin', 
        '$2y$10$4CHV.Ac8D/6DcxQrf1eP/eOeGqV537h2Yx1dF5e.FbQtiY8c7lYuy', NOW());
-- The above hash is bcrypt for Admin@123
