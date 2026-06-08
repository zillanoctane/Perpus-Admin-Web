<?php
/** laporan.php — Reporting: Laporan Peminjaman (dengan filter & cetak). */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

// ---- Filter dari query string ----
$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$status = $_GET['status'] ?? '';
$status = in_array($status, ['dipinjam', 'dikembalikan'], true) ? $status : '';

$where  = [];
$params = [];
if ($dari !== '')   { $where[] = 't.tgl_pinjam >= ?'; $params[] = $dari; }
if ($sampai !== '') { $where[] = 't.tgl_pinjam <= ?'; $params[] = $sampai; }
if ($status !== '') { $where[] = 't.status = ?';       $params[] = $status; }
$sql = 'SELECT t.*, b.judul, k.nama_kategori, a.nama_anggota
        FROM transaksi t
        LEFT JOIN buku b ON b.id_buku = t.id_buku
        LEFT JOIN kategori k ON k.id_kategori = b.id_kategori
        LEFT JOIN anggota a ON a.id_anggota = t.id_anggota';
if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
$sql .= ' ORDER BY t.tgl_pinjam DESC, t.id_transaksi DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

// ---- Ringkasan ----
$total   = count($rows);
$pinjam  = 0;
$kembali = 0;
$anggotaSet = [];
$perKategori = [];
foreach ($rows as $r) {
    if ($r['status'] === 'dipinjam') { $pinjam++; } else { $kembali++; }
    if ($r['id_anggota']) { $anggotaSet[$r['id_anggota']] = true; }
    $kat = $r['nama_kategori'] ?: 'Tanpa kategori';
    $perKategori[$kat] = ($perKategori[$kat] ?? 0) + 1;
}
arsort($perKategori);
$maxKat = $perKategori ? max($perKategori) : 0;

$page_title    = 'Laporan Peminjaman';
$page_subtitle = 'Rekapitulasi sirkulasi buku berdasarkan rentang tanggal dan status.';
$active        = 'laporan';
include __DIR__ . '/includes/header.php';
?>
<div class="card no-print">
    <div class="card-pad">
        <form method="get" class="filterbar">
            <div class="field">
                <label for="f_dari">Dari Tanggal</label>
                <input type="date" id="f_dari" name="dari" value="<?= e($dari) ?>">
            </div>
            <div class="field">
                <label for="f_sampai">Sampai Tanggal</label>
                <input type="date" id="f_sampai" name="sampai" value="<?= e($sampai) ?>">
            </div>
            <div class="field">
                <label for="f_status">Status</label>
                <select id="f_status" name="status">
                    <option value="">Semua status</option>
                    <option value="dipinjam"     <?= $status === 'dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
                    <option value="dikembalikan" <?= $status === 'dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><?= icon('search', 16) ?> Terapkan</button>
            <a href="laporan.php" class="btn btn-ghost">Reset</a>
            <button type="button" class="btn btn-ghost" onclick="window.print()"><?= icon('printer', 16) ?> Cetak</button>
        </form>
    </div>
</div>

<div class="stats">
    <div class="stat">
        <div class="stat-ic i1"><?= icon('repeat') ?></div>
        <div><div class="num"><?= nf($total) ?></div><div class="lbl">Total Peminjaman</div></div>
    </div>
    <div class="stat">
        <div class="stat-ic i4"><?= icon('clock') ?></div>
        <div><div class="num"><?= nf($pinjam) ?></div><div class="lbl">Sedang Dipinjam</div></div>
    </div>
    <div class="stat">
        <div class="stat-ic i3"><?= icon('check') ?></div>
        <div><div class="num"><?= nf($kembali) ?></div><div class="lbl">Sudah Dikembalikan</div></div>
    </div>
    <div class="stat">
        <div class="stat-ic i2"><?= icon('users') ?></div>
        <div><div class="num"><?= nf(count($anggotaSet)) ?></div><div class="lbl">Anggota Terlibat</div></div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><h2>Rincian Transaksi</h2><div class="spacer"></div>
            <div class="sub"><?= e(fmt_date($dari ?: null)) ?> &ndash; <?= e(fmt_date($sampai ?: null)) ?></div>
        </div>
        <?php if (!$rows): ?>
            <div class="empty">
                <div class="empty-icon"><?= icon('chart') ?></div>
                <p>Tidak ada transaksi pada rentang/status yang dipilih.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data">
                    <thead>
                        <tr><th class="col-id">ID</th><th>Buku</th><th>Anggota</th><th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): $dp = $r['status'] === 'dipinjam'; ?>
                        <tr>
                            <td class="col-id">#<?= e($r['id_transaksi']) ?></td>
                            <td class="strong"><?= e($r['judul'] ?? '—') ?></td>
                            <td><?= e($r['nama_anggota'] ?? '—') ?></td>
                            <td><?= e(fmt_date($r['tgl_pinjam'])) ?></td>
                            <td><?= e(fmt_date($r['tgl_kembali'])) ?></td>
                            <td><span class="badge <?= $dp ? 'badge-amber' : 'badge-green' ?>"><?= $dp ? 'Dipinjam' : 'Dikembalikan' ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-head"><h2>Peminjaman per Kategori</h2></div>
        <?php if (!$perKategori): ?>
            <div class="empty"><p>Belum ada data.</p></div>
        <?php else: ?>
            <div class="barlist">
                <?php foreach ($perKategori as $nama => $jml):
                    $pct = $maxKat ? round($jml / $maxKat * 100) : 0; ?>
                    <div class="row">
                        <div class="top"><span><?= e($nama) ?></span><span><?= nf($jml) ?>×</span></div>
                        <div class="track"><div class="fill" style="width: <?= $pct ?>%"></div></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
