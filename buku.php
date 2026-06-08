<?php
/** buku.php — Data Master: Kelola Buku. */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['_action'] ?? '';
    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM buku WHERE id_buku = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('success', 'Buku berhasil dihapus.');
        } else {
            $judul = trim($_POST['judul'] ?? '');
            $idKat = $_POST['id_kategori'] ?? '';
            $idKat = ($idKat === '') ? null : (int) $idKat;
            if ($judul === '') {
                flash('error', 'Judul buku wajib diisi.');
                list_redirect('buku.php');
            }
            if ($action === 'edit') {
                $pdo->prepare('UPDATE buku SET judul = ?, id_kategori = ? WHERE id_buku = ?')
                    ->execute([$judul, $idKat, (int) $_POST['id_buku']]);
                flash('success', 'Data buku berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO buku (judul, id_kategori) VALUES (?, ?)')->execute([$judul, $idKat]);
                flash('success', 'Buku baru berhasil ditambahkan.');
            }
        }
    } catch (PDOException $ex) {
        flash('error', 'Gagal memproses data. Buku mungkin masih terkait transaksi.');
    }
    list_redirect('buku.php');
}

$kategori = $pdo->query('SELECT * FROM kategori ORDER BY nama_kategori')->fetchAll();

// ---- Pencarian + paginasi (cari di judul atau nama kategori) ----
$q     = trim($_GET['q'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));
$where = '';
$params = [];
if ($q !== '') {
    $where    = 'WHERE b.judul LIKE ? OR k.nama_kategori LIKE ?';
    $like     = '%' . $q . '%';
    $params   = [$like, $like];
}
$base = 'FROM buku b LEFT JOIN kategori k ON k.id_kategori = b.id_kategori';
$cs = $pdo->prepare("SELECT COUNT(*) $base $where");
$cs->execute($params);
$total  = (int) $cs->fetchColumn();
$pages  = max(1, (int) ceil($total / PER_PAGE));
if ($page > $pages) { $page = $pages; }
$offset = ($page - 1) * PER_PAGE;

$ls = $pdo->prepare("SELECT b.*, k.nama_kategori $base $where ORDER BY b.id_buku DESC LIMIT " . PER_PAGE . " OFFSET $offset");
$ls->execute($params);
$rows = $ls->fetchAll();

$listParams = array_filter(['q' => $q, 'page' => $page > 1 ? $page : null], fn($v) => $v !== null && $v !== '');
$formAction = 'buku.php' . ($listParams ? '?' . http_build_query($listParams) : '');

$page_title    = 'Kelola Buku';
$page_subtitle = 'Manajemen data master koleksi buku perpustakaan.';
$active        = 'buku';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Daftar Buku</h2>
            <div class="sub"><?= nf($total) ?> judul<?= $q !== '' ? ' &middot; hasil pencarian' : ' koleksi' ?></div>
        </div>
        <form class="search-box" method="get" action="buku.php">
            <?= icon('search', 16) ?>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari judul atau kategori&hellip;" autocomplete="off">
            <?php if ($q !== ''): ?><a class="search-clear" href="buku.php" title="Hapus pencarian">&times;</a><?php endif; ?>
        </form>
        <div class="spacer"></div>
        <button class="btn btn-primary" type="button" data-open="#formModal" data-mode="create">
            <?= icon('plus', 16) ?> Tambah Buku
        </button>
    </div>

    <?php if (!$rows): ?>
        <div class="empty">
            <div class="empty-icon"><?= icon('book') ?></div>
            <?php if ($q !== ''): ?>
                <p>Tidak ada buku cocok dengan &ldquo;<?= e($q) ?>&rdquo;.</p>
                <a class="btn btn-ghost" href="buku.php"><?= icon('x', 16) ?> Hapus pencarian</a>
            <?php else: ?>
                <p>Belum ada data buku.</p>
                <button class="btn btn-ghost" type="button" data-open="#formModal" data-mode="create">
                    <?= icon('plus', 16) ?> Tambah Buku
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th class="col-id">ID</th><th>Judul</th><th>Kategori</th><th class="col-act">Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="col-id">#<?= e($r['id_buku']) ?></td>
                        <td class="strong"><?= e($r['judul']) ?></td>
                        <td>
                            <?php if ($r['nama_kategori']): ?>
                                <span class="badge badge-blue"><?= e($r['nama_kategori']) ?></span>
                            <?php else: ?>
                                <span class="badge badge-muted">Tanpa kategori</span>
                            <?php endif; ?>
                        </td>
                        <td class="col-act">
                            <div class="row-actions">
                                <button class="btn btn-ghost btn-sm" type="button"
                                        data-open="#formModal" data-mode="edit"
                                        data-values='<?= e(json_encode(['id_buku' => $r['id_buku'], 'judul' => $r['judul'], 'id_kategori' => $r['id_kategori']], JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                    <?= icon('edit', 15) ?> Ubah
                                </button>
                                <form method="post" action="<?= e($formAction) ?>" class="js-confirm"
                                      data-confirm="Hapus buku &quot;<?= e($r['judul']) ?>&quot;? Tindakan ini tidak dapat dibatalkan.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($r['id_buku']) ?>">
                                    <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 15) ?> Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination('buku.php', $page, $pages, $total, PER_PAGE, $q) ?>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="formModal" data-title-create="Tambah Buku" data-title-edit="Ubah Buku">
    <div class="modal">
        <form method="post" action="<?= e($formAction) ?>">
            <div class="modal-head">
                <div class="modal-ic"><?= icon('book', 20) ?></div>
                <div>
                    <h3 data-title>Tambah Buku</h3>
                    <p class="modal-sub">Lengkapi judul dan kategori buku.</p>
                </div>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="create">
                <input type="hidden" name="id_buku" value="">
                <div class="field">
                    <label for="judul">Judul Buku</label>
                    <input type="text" id="judul" name="judul" maxlength="150"
                           placeholder="mis. Laskar Pelangi" required autocomplete="off">
                </div>
                <div class="field">
                    <label for="id_kategori">Kategori</label>
                    <select id="id_kategori" name="id_kategori">
                        <option value="">— Tanpa kategori —</option>
                        <?php foreach ($kategori as $k): ?>
                            <option value="<?= e($k['id_kategori']) ?>"><?= e($k['nama_kategori']) ?></option>
                        <?php endforeach; ?>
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
