<?php
/**
 * includes/auth.php
 * Memuat koneksi + utilitas, lalu menyediakan fungsi autentikasi sesi.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/** Data user yang sedang masuk, atau null bila belum. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** Wajibkan sesi login; bila belum, alihkan ke halaman masuk. */
function require_login(): void
{
    if (current_user() === null) {
        flash('error', 'Silakan masuk terlebih dahulu untuk mengakses panel.');
        redirect('login.php');
    }
}

/** Coba autentikasi; kembalikan true bila berhasil. */
function attempt_login(string $username, string $password): bool
{
    $stmt = db()->prepare('SELECT * FROM `user` WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch();

    if ($row && password_verify($password, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'       => (int) $row['id_user'],
            'nama'     => $row['nama_user'],
            'username' => $row['username'],
        ];
        return true;
    }

    return false;
}

/** Akhiri sesi login. */
function logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
