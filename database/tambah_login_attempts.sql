-- Jalankan SEKALI di phpMyAdmin (tab SQL) kalau database foodiehub sudah terlanjur diimpor sebelum
-- tabel login_attempts ada. Aman dijalankan ulang. Dipakai untuk membatasi percobaan login yang gagal.
USE foodiehub;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip           VARCHAR(45)  NOT NULL,
  email        VARCHAR(150) NOT NULL,
  attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_email_time (ip, email, attempted_at),
  INDEX idx_ip_time (ip, attempted_at)
) ENGINE=InnoDB;
