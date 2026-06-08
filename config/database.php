<?php
/**
 * config/database.php
 * Koneksi basis data memakai PDO (MySQL).
 *
 * Kredensial default mengikuti lingkungan Laragon (root tanpa kata sandi).
 * Ubah bila konfigurasi server Anda berbeda.
 */

const DB_HOST    = '127.0.0.1';
const DB_PORT    = '3306';
const DB_NAME    = 'perpus_skripsi';
const DB_USER    = 'root';
const DB_PASS    = '';
const DB_CHARSET = 'utf8mb4';

/**
 * Mengembalikan satu instans PDO (singleton) untuk seluruh aplikasi.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit(
            'Koneksi basis data gagal. Pastikan MySQL berjalan dan basis data "'
            . DB_NAME . '" sudah dibuat (jalankan setup_database.php). Detail: '
            . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
        );
    }

    return $pdo;
}
