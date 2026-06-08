<?php
/**
 * setup_database.php
 * Membuat basis data "perpus_skripsi", seluruh tabel, dan data contoh.
 *
 * Cara pakai:
 *   - Lewat terminal : php setup_database.php
 *   - Lewat browser  : http://localhost:8000/setup_database.php
 *
 * Aman dijalankan berulang: tabel dibuat bila belum ada, data contoh
 * hanya diisi saat tabel masih kosong. Tambahkan ?fresh=1 untuk membuat
 * ulang basis data dari nol (menghapus seluruh data lama).
 */

require_once __DIR__ . '/config/database.php';

$cli   = (PHP_SAPI === 'cli');
$fresh = isset($_GET['fresh']) || in_array('--fresh', $argv ?? [], true);

function out(string $line, bool $cli): void
{
    echo $cli ? ($line . "\n") : ('<div style="font:14px/1.6 monospace;color:#1d2433">' . htmlspecialchars($line) . '</div>');
}

if (!$cli) {
    echo '<meta charset="utf-8"><div style="max-width:720px;margin:40px auto;padding:24px 28px;'
        . 'border:1px solid #e7e9ef;border-radius:14px;font-family:system-ui">';
    echo '<h2 style="font-family:system-ui;margin:0 0 14px">Penyiapan Basis Data — Perpus Admin</h2>';
}

try {
    // Koneksi tanpa memilih database dulu.
    $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    if ($fresh) {
        $pdo->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
        out('• Basis data lama dihapus (mode fresh).', $cli);
    }

    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    out('• Basis data "' . DB_NAME . '" siap.', $cli);

    // ---- Skema (mengikuti rancangan perpus_skripsi.sql) ----
    $pdo->exec('CREATE TABLE IF NOT EXISTS kategori (
        id_kategori   INT AUTO_INCREMENT PRIMARY KEY,
        nama_kategori VARCHAR(50) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec('CREATE TABLE IF NOT EXISTS buku (
        id_buku     INT AUTO_INCREMENT PRIMARY KEY,
        id_kategori INT NULL,
        judul       VARCHAR(150) NOT NULL,
        CONSTRAINT fk_buku_kategori FOREIGN KEY (id_kategori)
            REFERENCES kategori(id_kategori) ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec('CREATE TABLE IF NOT EXISTS anggota (
        id_anggota   INT AUTO_INCREMENT PRIMARY KEY,
        nama_anggota VARCHAR(100) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec('CREATE TABLE IF NOT EXISTS `user` (
        id_user   INT AUTO_INCREMENT PRIMARY KEY,
        nama_user VARCHAR(50) NOT NULL,
        username  VARCHAR(50) NOT NULL,
        password  VARCHAR(255) NOT NULL,
        UNIQUE KEY uq_user_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');

    $pdo->exec("CREATE TABLE IF NOT EXISTS transaksi (
        id_transaksi INT AUTO_INCREMENT PRIMARY KEY,
        id_buku      INT NULL,
        id_anggota   INT NULL,
        tgl_pinjam   DATE NOT NULL,
        tgl_kembali  DATE NULL,
        status       ENUM('dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
        CONSTRAINT fk_transaksi_buku FOREIGN KEY (id_buku)
            REFERENCES buku(id_buku) ON UPDATE CASCADE ON DELETE SET NULL,
        CONSTRAINT fk_transaksi_anggota FOREIGN KEY (id_anggota)
            REFERENCES anggota(id_anggota) ON UPDATE CASCADE ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    out('• Lima tabel siap: kategori, buku, anggota, user, transaksi.', $cli);

    // ---- Data contoh ----
    // USER
    if ((int) $pdo->query('SELECT COUNT(*) c FROM `user`')->fetch()['c'] === 0) {
        $ins = $pdo->prepare('INSERT INTO `user` (nama_user, username, password) VALUES (?,?,?)');
        $ins->execute(['Administrator', 'admin', password_hash('admin123', PASSWORD_DEFAULT)]);
        $ins->execute(['Staf Sirkulasi', 'petugas', password_hash('petugas123', PASSWORD_DEFAULT)]);
        out('• Akun dibuat — admin / admin123  dan  petugas / petugas123', $cli);
    }

    // KATEGORI
    if ((int) $pdo->query('SELECT COUNT(*) c FROM kategori')->fetch()['c'] === 0) {
        $kat = ['Fiksi', 'Non-Fiksi', 'Pelajaran', 'Teknologi', 'Sejarah', 'Sains', 'Agama'];
        $ins = $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)');
        foreach ($kat as $k) {
            $ins->execute([$k]);
        }
        out('• ' . count($kat) . ' kategori contoh ditambahkan.', $cli);
    }

    // BUKU
    if ((int) $pdo->query('SELECT COUNT(*) c FROM buku')->fetch()['c'] === 0) {
        $katMap = [];
        foreach ($pdo->query('SELECT id_kategori, nama_kategori FROM kategori') as $r) {
            $katMap[$r['nama_kategori']] = (int) $r['id_kategori'];
        }
        $buku = [
            ['Laskar Pelangi', 'Fiksi'],
            ['Bumi Manusia', 'Fiksi'],
            ['Negeri 5 Menara', 'Fiksi'],
            ['Atomic Habits', 'Non-Fiksi'],
            ['Filosofi Teras', 'Non-Fiksi'],
            ['Sapiens: Riwayat Singkat Umat Manusia', 'Sejarah'],
            ['Sejarah Indonesia Modern', 'Sejarah'],
            ['Pemrograman Web dengan PHP & MySQL', 'Teknologi'],
            ['Algoritma dan Struktur Data', 'Teknologi'],
            ['Dasar-Dasar Pemrograman Python', 'Teknologi'],
            ['Matematika untuk SMA Kelas XII', 'Pelajaran'],
            ['Fisika Dasar untuk Perguruan Tinggi', 'Sains'],
        ];
        $ins = $pdo->prepare('INSERT INTO buku (judul, id_kategori) VALUES (?,?)');
        foreach ($buku as $b) {
            $ins->execute([$b[0], $katMap[$b[1]] ?? null]);
        }
        out('• ' . count($buku) . ' judul buku contoh ditambahkan.', $cli);
    }

    // ANGGOTA
    if ((int) $pdo->query('SELECT COUNT(*) c FROM anggota')->fetch()['c'] === 0) {
        $anggota = [
            'Budi Santoso', 'Siti Nurhaliza', 'Ahmad Fauzi', 'Dewi Lestari',
            'Rizki Ramadhan', 'Putri Maharani', 'Eko Prasetyo', 'Indah Permatasari',
            'Agus Salim', 'Maya Anggraini',
        ];
        $ins = $pdo->prepare('INSERT INTO anggota (nama_anggota) VALUES (?)');
        foreach ($anggota as $a) {
            $ins->execute([$a]);
        }
        out('• ' . count($anggota) . ' anggota contoh ditambahkan.', $cli);
    }

    // TRANSAKSI
    if ((int) $pdo->query('SELECT COUNT(*) c FROM transaksi')->fetch()['c'] === 0) {
        $bukuIds    = array_column($pdo->query('SELECT id_buku FROM buku ORDER BY id_buku')->fetchAll(), 'id_buku');
        $anggotaIds = array_column($pdo->query('SELECT id_anggota FROM anggota ORDER BY id_anggota')->fetchAll(), 'id_anggota');

        if ($bukuIds && $anggotaIds) {
            $today = new DateTime('today');
            $mk = function (int $bi, int $ai, int $pinjamLalu, ?int $kembaliLalu) use ($bukuIds, $anggotaIds, $today) {
                $pinjam = (clone $today)->modify("-{$pinjamLalu} day")->format('Y-m-d');
                if ($kembaliLalu === null) {
                    return [$bukuIds[$bi], $anggotaIds[$ai], $pinjam, null, 'dipinjam'];
                }
                $kembali = (clone $today)->modify("-{$kembaliLalu} day")->format('Y-m-d');
                return [$bukuIds[$bi], $anggotaIds[$ai], $pinjam, $kembali, 'dikembalikan'];
            };

            $tx = [
                $mk(0, 0, 3, null),
                $mk(7, 1, 5, null),
                $mk(3, 2, 2, null),
                $mk(10, 4, 14, 7),
                $mk(5, 3, 20, 12),
                $mk(8, 6, 1, null),
                $mk(2, 5, 30, 23),
                $mk(11, 7, 9, null),
            ];

            $ins = $pdo->prepare('INSERT INTO transaksi (id_buku, id_anggota, tgl_pinjam, tgl_kembali, status) VALUES (?,?,?,?,?)');
            foreach ($tx as $t) {
                $ins->execute($t);
            }
            out('• ' . count($tx) . ' transaksi peminjaman contoh ditambahkan.', $cli);
        }
    }

    out('', $cli);
    out('SELESAI. Buka login.php lalu masuk dengan admin / admin123.', $cli);
} catch (Throwable $ex) {
    http_response_code(500);
    out('GAGAL: ' . $ex->getMessage(), $cli);
}

if (!$cli) {
    echo '<p style="font-family:system-ui;margin-top:18px"><a href="login.php" '
        . 'style="color:#b88f38;font-weight:600">→ Lanjut ke halaman masuk</a></p></div>';
}
