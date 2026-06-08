<?php
/** index.php — Beranda / Dashboard. */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

$totAnggota  = (int) $pdo->query('SELECT COUNT(*) FROM anggota')->fetchColumn();
$totBuku     = (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$totKategori = (int) $pdo->query('SELECT COUNT(*) FROM kategori')->fetchColumn();
$totPinjam   = (int) $pdo->query("SELECT COUNT(*) FROM transaksi WHERE status = 'dipinjam'")->fetchColumn();

$recent = $pdo->query(
    "SELECT t.*, b.judul, a.nama_anggota
     FROM transaksi t
     LEFT JOIN buku b ON b.id_buku = t.id_buku
     LEFT JOIN anggota a ON a.id_anggota = t.id_anggota
     ORDER BY t.tgl_pinjam DESC, t.id_transaksi DESC LIMIT 6"
)->fetchAll();

$perKategori = $pdo->query(
    'SELECT k.nama_kategori, COUNT(b.id_buku) AS jml
     FROM kategori k LEFT JOIN buku b ON b.id_kategori = k.id_kategori
     GROUP BY k.id_kategori, k.nama_kategori
     ORDER BY jml DESC, k.nama_kategori ASC LIMIT 6'
)->fetchAll();
$maxKat = 0;
foreach ($perKategori as $pk) { $maxKat = max($maxKat, (int) $pk['jml']); }

$hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
$today = $hari[(int) date('w')] . ', ' . fmt_date(date('Y-m-d'));

$page_title    = 'Beranda';
$page_subtitle = 'Halo, ' . current_user()['nama'] . '! Berikut ringkasan aktivitas perpustakaan — ' . $today . '.';
$active        = 'beranda';
include __DIR__ . '/includes/header.php';
?>
<div class="stats">
    <div class="stat">
        <div class="stat-ic i1"><?= icon('users') ?></div>
        <div><div class="num"><?= nf($totAnggota) ?></div><div class="lbl">Total Anggota</div></div>
    </div>
    <div class="stat">
        <div class="stat-ic i2"><?= icon('book') ?></div>
        <div><div class="num"><?= nf($totBuku) ?></div><div class="lbl">Total Buku</div></div>
    </div>
    <div class="stat">
        <div class="stat-ic i3"><?= icon('layers') ?></div>
        <div><div class="num"><?= nf($totKategori) ?></div><div class="lbl">Total Kategori</div></div>
    </div>
    <div class="stat">
        <div class="stat-ic i4"><?= icon('repeat') ?></div>
        <div><div class="num"><?= nf($totPinjam) ?></div><div class="lbl">Sedang Dipinjam</div></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <h2>Peminjaman Terbaru</h2>
            <div class="spacer"></div>
            <a href="transaksi.php" class="btn btn-ghost btn-sm">Lihat semua</a>
        </div>
        <?php if (!$recent): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('repeat') ?></div>
                <p>Belum ada transaksi peminjaman.</p>
                <a href="transaksi.php" class="btn btn-ghost"><?= icon('plus', 16) ?> Catat Peminjaman</a>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Buku</th><th>Anggota</th><th>Tgl Pinjam</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($recent as $r): $dp = $r['status'] === 'dipinjam'; ?>
                        <tr>
                            <td class="strong"><?= e($r['judul'] ?? '—') ?></td>
                            <td><?= e($r['nama_anggota'] ?? '—') ?></td>
                            <td><?= e(fmt_date($r['tgl_pinjam'])) ?></td>
                            <td><span class="badge <?= $dp ? 'badge-amber' : 'badge-green' ?>"><?= $dp ? 'Dipinjam' : 'Dikembalikan' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h2>Koleksi per Kategori</h2></div>
        <?php if (!$perKategori): ?>
            <div class="empty"><p>Belum ada kategori.</p></div>
        <?php else: ?>
            <div class="barlist">
                <?php foreach ($perKategori as $pk):
                    $jml = (int) $pk['jml'];
                    $pct = $maxKat ? round($jml / $maxKat * 100) : 0; ?>
                    <div class="row">
                        <div class="top"><span><?= e($pk['nama_kategori']) ?></span><span><?= nf($jml) ?> buku</span></div>
                        <div class="track"><div class="fill" style="width: <?= max($pct, 4) ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="card-pad" style="border-top:1px solid var(--line);display:flex;gap:10px;flex-wrap:wrap">
                <a href="anggota.php" class="btn btn-ghost btn-sm"><?= icon('users', 15) ?> Tambah Anggota</a>
                <a href="buku.php" class="btn btn-ghost btn-sm"><?= icon('book', 15) ?> Tambah Buku</a>
                <a href="transaksi.php" class="btn btn-ghost btn-sm"><?= icon('repeat', 15) ?> Catat Pinjam</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
