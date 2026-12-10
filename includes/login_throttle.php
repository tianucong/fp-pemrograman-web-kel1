<?php
// Pembatasan percobaan login yang gagal (anti tebak-password / brute force).
// Dipakai oleh auth/login.php dan api/login.php. Datanya disimpan di tabel login_attempts.
//
// Aturan:
//   - 5 kali gagal untuk kombinasi IP + email dalam 15 menit -> diblokir
//   - 20 kali gagal dari satu IP (email apa pun) dalam 15 menit -> diblokir
//
// Kalau tabel login_attempts belum dibuat, pembatasan dilewati (tidak error) dan dicatat di log.
// Jalankan database/tambah_login_attempts.sql untuk membuat tabelnya.

const LOGIN_MAX_FAILS_PER_EMAIL = 5;
const LOGIN_MAX_FAILS_PER_IP    = 20;
const LOGIN_WINDOW_MINUTES      = 15;

function loginThrottleEmail(string $email): string
{
    return mb_substr(mb_strtolower(trim($email)), 0, 150);
}

// Apakah IP/email ini sedang diblokir?
function loginThrottleBlocked(PDO $pdo, string $ip, string $email): bool
{
    try {
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS per_ip,
                    COALESCE(SUM(email = ?), 0) AS per_email
             FROM login_attempts
             WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE)'
        );
        $stmt->execute([loginThrottleEmail($email), $ip]);
        $row = $stmt->fetch();
        return (int) $row['per_email'] >= LOGIN_MAX_FAILS_PER_EMAIL
            || (int) $row['per_ip'] >= LOGIN_MAX_FAILS_PER_IP;
    } catch (PDOException $e) {
        error_log('login_throttle: ' . $e->getMessage());
        return false;
    }
}

// Catat satu percobaan gagal.
function loginThrottleFail(PDO $pdo, string $ip, string $email): void
{
    try {
        $pdo->prepare('INSERT INTO login_attempts (ip, email) VALUES (?, ?)')
            ->execute([$ip, loginThrottleEmail($email)]);

        // Sesekali bersihkan catatan lama supaya tabel tidak membengkak
        if (random_int(1, 50) === 1) {
            $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
        }
    } catch (PDOException $e) {
        error_log('login_throttle: ' . $e->getMessage());
    }
}

// Login berhasil -> hapus catatan gagal untuk IP + email ini.
function loginThrottleClear(PDO $pdo, string $ip, string $email): void
{
    try {
        $pdo->prepare('DELETE FROM login_attempts WHERE ip = ? AND email = ?')
            ->execute([$ip, loginThrottleEmail($email)]);
    } catch (PDOException $e) {
        error_log('login_throttle: ' . $e->getMessage());
    }
}
