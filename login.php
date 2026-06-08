<?php
/** login.php — halaman masuk panel admin. */
require_once __DIR__ . '/includes/auth.php';

// Sudah masuk? langsung ke beranda.
if (current_user() !== null) {
    redirect('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        flash('error', 'Username dan kata sandi wajib diisi.');
    } elseif (attempt_login($username, $password)) {
        flash('success', 'Selamat datang kembali, ' . current_user()['nama'] . '.');
        redirect('index.php');
    } else {
        flash('error', 'Username atau kata sandi salah.');
    }
    redirect('login.php');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk &middot; Perpus Admin</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23caa14a' d='M5 3h10a4 4 0 0 1 4 4v14H8a3 3 0 0 0-3 3z'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="auth">
    <section class="auth-hero">
        <div class="auth-brand">
            <span class="brand-mark"><?= icon('book-open', 20) ?></span>
            Perpus Admin
        </div>
        <div>
            <h2>Kelola perpustakaan<br>dengan satu panel.</h2>
            <p class="lead">Pusat pengelolaan anggota, koleksi buku, kategori, serta
                sirkulasi peminjaman dan pengembalian dalam satu tempat yang rapi.</p>
            <ul class="auth-points">
                <li><span class="tick"><?= icon('users', 16) ?></span> Data master anggota &amp; pengguna</li>
                <li><span class="tick"><?= icon('book', 16) ?></span> Katalog buku per kategori</li>
                <li><span class="tick"><?= icon('repeat', 16) ?></span> Pencatatan peminjaman &amp; pengembalian</li>
                <li><span class="tick"><?= icon('chart', 16) ?></span> Laporan sirkulasi siap cetak</li>
            </ul>
        </div>
        <div class="auth-foot">&copy; <?= date('Y') ?> Perpustakaan. Seluruh hak cipta dilindungi.</div>
    </section>

    <section class="auth-form-wrap">
        <div class="auth-card">
            <span class="cap">Panel Administrator</span>
            <h1>Masuk ke akun Anda</h1>
            <p class="desc">Silakan masukkan kredensial untuk melanjutkan.</p>

            <form method="post" autocomplete="off">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="username">Username</label>
                    <div class="input-group">
                        <?= icon('user', 17) ?>
                        <input type="text" id="username" name="username" placeholder="admin" required autofocus>
                    </div>
                </div>
                <div class="field">
                    <label for="password">Kata Sandi</label>
                    <div class="input-group">
                        <?= icon('lock', 17) ?>
                        <input type="password" id="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><?= icon('logout', 16) ?> Masuk</button>
            </form>

            <div class="auth-note">
                <strong>Akun demo:</strong> admin / admin123 &nbsp;•&nbsp; petugas / petugas123
            </div>
        </div>
    </section>
</div>

<div class="toaster" id="toaster">
    <?php foreach (take_flashes() as $f):
        $tIcon = $f['type'] === 'success' ? 'check' : ($f['type'] === 'error' ? 'alert' : 'clock'); ?>
        <div class="toast toast-<?= e($f['type']) ?>"><?= icon($tIcon) ?> <span><?= e($f['message']) ?></span></div>
    <?php endforeach; ?>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
