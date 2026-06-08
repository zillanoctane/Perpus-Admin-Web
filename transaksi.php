<?php
/** transaksi.php — Sirkulasi: Kelola Transaksi (peminjaman & pengembalian). */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['_action'] ?? '';
    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM transaksi WHERE id_transaksi = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('success', 'Transaksi berhasil dihapus.');
        } elseif ($action === 'return') {
            $pdo->prepare("UPDATE transaksi SET status = 'dikembalikan', tgl_kembali = CURDATE() WHERE id_transaksi = ?")
                ->execute([(int) ($_POST['id'] ?? 0)]);
            flash('success', 'Buku ditandai sudah dikembalikan.');
        } else {
            $idBuku    = (int) ($_POST['id_buku'] ?? 0);
            $idAnggota = (int) ($_POST['id_anggota'] ?? 0);
            $tglPinjam = $_POST['tgl_pinjam'] ?? '';
            $status    = ($_POST['status'] ?? 'dipinjam') === 'dikembalikan' ? 'dikembalikan' : 'dipinjam';
            $tglKembali = trim($_POST['tgl_kembali'] ?? '');
            $tglKembali = ($tglKembali === '') ? null : $tglKembali;
            if ($status === 'dikembalikan' && $tglKembali === null) {
                $tglKembali = date('Y-m-d');
            }
            if ($status === 'dipinjam') {
                $tglKembali = null;
            }

            if (!$idBuku || !$idAnggota || $tglPinjam === '') {
                flash('error', 'Buku, anggota, dan tanggal pinjam wajib diisi.');
                list_redirect('transaksi.php');
            }

            if ($action === 'edit') {
                $pdo->prepare('UPDATE transaksi SET id_buku = ?, id_anggota = ?, tgl_pinjam = ?, tgl_kembali = ?, status = ? WHERE id_transaksi = ?')
                    ->execute([$idBuku, $idAnggota, $tglPinjam, $tglKembali, $status, (int) $_POST['id_transaksi']]);
                flash('success', 'Transaksi berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO transaksi (id_buku, id_anggota, tgl_pinjam, tgl_kembali, status) VALUES (?,?,?,?,?)')
                    ->execute([$idBuku, $idAnggota, $tglPinjam, $tglKembali, $status]);
                flash('success', 'Peminjaman baru berhasil dicatat.');
            }
        }
    } catch (PDOException $ex) {
        flash('error', 'Gagal memproses transaksi.');
    }
    list_redirect('transaksi.php');
}

$bukuList    = $pdo->query('SELECT id_buku, judul FROM buku ORDER BY judul')->fetchAll();
$anggotaList = $pdo->query('SELECT id_anggota, nama_anggota FROM anggota ORDER BY nama_anggota')->fetchAll();

// ---- Pencarian + paginasi (cari di judul buku atau nama anggota) ----
$q     = trim($_GET['q'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));
$where = '';
$params = [];
if ($q !== '') {
    $where  = 'WHERE b.judul LIKE ? OR a.nama_anggota LIKE ?';
    $like   = '%' . $q . '%';
    $params = [$like, $like];
}
$base = 'FROM transaksi t
         LEFT JOIN buku b ON b.id_buku = t.id_buku
         LEFT JOIN anggota a ON a.id_anggota = t.id_anggota';
$cs = $pdo->prepare("SELECT COUNT(*) $base $where");
$cs->execute($params);
$total  = (int) $cs->fetchColumn();
$pages  = max(1, (int) ceil($total / PER_PAGE));
if ($page > $pages) { $page = $pages; }
$offset = ($page - 1) * PER_PAGE;

$ls = $pdo->prepare("SELECT t.*, b.judul, a.nama_anggota $base $where ORDER BY t.id_transaksi DESC LIMIT " . PER_PAGE . " OFFSET $offset");
$ls->execute($params);
$rows = $ls->fetchAll();

$listParams = array_filter(['q' => $q, 'page' => $page > 1 ? $page : null], fn($v) => $v !== null && $v !== '');
$formAction = 'transaksi.php' . ($listParams ? '?' . http_build_query($listParams) : '');

$page_title    = 'Kelola Transaksi';
$page_subtitle = 'Pencatatan peminjaman dan pengembalian buku oleh anggota.';
$active        = 'transaksi';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Daftar Transaksi</h2>
            <div class="sub"><?= nf($total) ?> transaksi<?= $q !== '' ? ' &middot; hasil pencarian' : ' tercatat' ?></div>
        </div>
        <form class="search-box" method="get" action="transaksi.php">
            <?= icon('search', 16) ?>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari buku atau anggota&hellip;" autocomplete="off">
            <?php if ($q !== ''): ?><a class="search-clear" href="transaksi.php" title="Hapus pencarian">&times;</a><?php endif; ?>
        </form>
        <div class="spacer"></div>
        <button class="btn btn-primary" type="button" data-open="#formModal" data-mode="create">
            <?= icon('plus', 16) ?> Catat Peminjaman
        </button>
    </div>

    <?php if (!$rows): ?>
        <div class="empty">
            <div class="empty-icon"><?= icon('repeat') ?></div>
            <?php if ($q !== ''): ?>
                <p>Tidak ada transaksi cocok dengan &ldquo;<?= e($q) ?>&rdquo;.</p>
                <a class="btn btn-ghost" href="transaksi.php"><?= icon('x', 16) ?> Hapus pencarian</a>
            <?php else: ?>
                <p>Belum ada data transaksi.</p>
                <button class="btn btn-ghost" type="button" data-open="#formModal" data-mode="create">
                    <?= icon('plus', 16) ?> Catat Peminjaman
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th class="col-id">ID</th><th>Buku</th><th>Anggota</th>
                        <th>Tgl Pinjam</th><th>Tgl Kembali</th><th>Status</th><th class="col-act">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): $dipinjam = $r['status'] === 'dipinjam'; ?>
                    <tr>
                        <td class="col-id">#<?= e($r['id_transaksi']) ?></td>
                        <td class="strong"><?= e($r['judul'] ?? '(buku dihapus)') ?></td>
                        <td><?= e($r['nama_anggota'] ?? '(anggota dihapus)') ?></td>
                        <td><?= e(fmt_date($r['tgl_pinjam'])) ?></td>
                        <td><?= e(fmt_date($r['tgl_kembali'])) ?></td>
                        <td>
                            <span class="badge <?= $dipinjam ? 'badge-amber' : 'badge-green' ?>">
                                <?= $dipinjam ? 'Dipinjam' : 'Dikembalikan' ?>
                            </span>
                        </td>
                        <td class="col-act">
                            <div class="row-actions">
                                <?php if ($dipinjam): ?>
                                <form method="post" action="<?= e($formAction) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_action" value="return">
                                    <input type="hidden" name="id" value="<?= e($r['id_transaksi']) ?>">
                                    <button class="btn btn-success btn-sm" type="submit" title="Tandai dikembalikan">
                                        <?= icon('undo', 15) ?> Kembalikan
                                    </button>
                                </form>
                                <?php endif; ?>
                                <button class="btn btn-ghost btn-sm" type="button"
                                        data-open="#formModal" data-mode="edit"
                                        data-values='<?= e(json_encode([
                                            'id_transaksi' => $r['id_transaksi'],
                                            'id_buku'      => $r['id_buku'],
                                            'id_anggota'   => $r['id_anggota'],
                                            'tgl_pinjam'   => $r['tgl_pinjam'],
                                            'tgl_kembali'  => $r['tgl_kembali'],
                                            'status'       => $r['status'],
                                        ], JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                    <?= icon('edit', 15) ?> Ubah
                                </button>
                                <form method="post" action="<?= e($formAction) ?>" class="js-confirm"
                                      data-confirm="Hapus transaksi #<?= e($r['id_transaksi']) ?>? Tindakan ini tidak dapat dibatalkan.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($r['id_transaksi']) ?>">
                                    <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 15) ?> Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination('transaksi.php', $page, $pages, $total, PER_PAGE, $q) ?>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="formModal" data-title-create="Catat Peminjaman" data-title-edit="Ubah Transaksi">
    <div class="modal">
        <form method="post" action="<?= e($formAction) ?>">
            <div class="modal-head">
                <div class="modal-ic"><?= icon('repeat', 20) ?></div>
                <div>
                    <h3 data-title>Catat Peminjaman</h3>
                    <p class="modal-sub">Pilih buku dan anggota, lalu tetapkan tanggal.</p>
                </div>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="create">
                <input type="hidden" name="id_transaksi" value="">
                <div class="field">
                    <label for="t_buku">Buku</label>
                    <select id="t_buku" name="id_buku" required>
                        <option value="">— Pilih buku —</option>
                        <?php foreach ($bukuList as $b): ?>
                            <option value="<?= e($b['id_buku']) ?>"><?= e($b['judul']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="t_anggota">Anggota</label>
                    <select id="t_anggota" name="id_anggota" required>
                        <option value="">— Pilih anggota —</option>
                        <?php foreach ($anggotaList as $a): ?>
                            <option value="<?= e($a['id_anggota']) ?>"><?= e($a['nama_anggota']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="t_pinjam">Tanggal Pinjam</label>
                        <input type="date" id="t_pinjam" name="tgl_pinjam" value="<?= e(date('Y-m-d')) ?>" required>
                    </div>
                    <div class="field">
                        <label for="t_kembali">Tanggal Kembali</label>
                        <input type="date" id="t_kembali" name="tgl_kembali">
                    </div>
                </div>
                <div class="field">
                    <label for="t_status">Status</label>
                    <select id="t_status" name="status">
                        <option value="dipinjam">Dipinjam</option>
                        <option value="dikembalikan">Dikembalikan</option>
                    </select>
                </div>
            </div>
            <div class="modal-foot">
                <button type="button" class="btn btn-ghost" data-close>Batal</button>
                <button type="submit" class="btn btn-primary"><?= icon('check', 16) ?> Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
