CREATE DATABASE IF NOT EXISTS campus_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_hub;

CREATE TABLE users (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(100) NOT NULL,
  email         VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('student','admin') NOT NULL DEFAULT 'student',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  email_verified_at DATETIME NULL,
  code_hash         VARCHAR(255) NULL,
  code_expires_at   DATETIME NULL,
  code_sent_at      DATETIME NULL,
  code_attempts     INT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE equipment (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100) NOT NULL,
  category    VARCHAR(50)  NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  quantity    INT NOT NULL,
  available   INT NOT NULL,
  CHECK (quantity >= 0),
  CHECK (available >= 0 AND available <= quantity)
) ENGINE=InnoDB;

CREATE TABLE borrowings (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  equipment_id INT NOT NULL,
  borrowed_at  DATETIME NOT NULL,
  due_date     DATE NOT NULL,
  returned_at  DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (equipment_id) REFERENCES equipment(id)
) ENGINE=InnoDB;

CREATE TABLE activities (
  id           INT AUTO_INCREMENT PRIMARY KEY,
  user_id      INT NOT NULL,
  title        VARCHAR(150) NOT NULL,
  subject      VARCHAR(80)  NOT NULL DEFAULT '',
  notes        VARCHAR(500) NOT NULL DEFAULT '',
  due_at       DATETIME NOT NULL,
  remind_days  INT NOT NULL DEFAULT 1,
  remind_at    DATETIME NOT NULL,
  completed_at DATETIME NULL,
  reminded_at  DATETIME NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO equipment (name, category, description, quantity, available) VALUES
  ('Arduino Uno R3',      'Microcontroller', 'ATmega328P development board',     10, 10),
  ('ESP32 DevKit V1',     'Microcontroller', 'Wi-Fi and Bluetooth board',          8,  8),
  ('Digital Multimeter',  'Instrument',      'Voltage, current and resistance',    6,  6),
  ('Oscilloscope 100MHz', 'Instrument',      'Two-channel digital oscilloscope',   2,  2),
  ('Soldering Iron Kit',  'Tool',            'Iron, stand and solder',             5,  5);
