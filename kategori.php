<?php
/** kategori.php — Data Master: Kelola Kategori. */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['_action'] ?? '';
    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM kategori WHERE id_kategori = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('success', 'Kategori berhasil dihapus.');
        } else {
            $nama = trim($_POST['nama_kategori'] ?? '');
            if ($nama === '') {
                flash('error', 'Nama kategori wajib diisi.');
                list_redirect('kategori.php');
            }
            if ($action === 'edit') {
                $pdo->prepare('UPDATE kategori SET nama_kategori = ? WHERE id_kategori = ?')
                    ->execute([$nama, (int) $_POST['id_kategori']]);
                flash('success', 'Kategori berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO kategori (nama_kategori) VALUES (?)')->execute([$nama]);
                flash('success', 'Kategori baru berhasil ditambahkan.');
            }
        }
    } catch (PDOException $ex) {
        flash('error', 'Gagal memproses data kategori.');
    }
    list_redirect('kategori.php');
}

// ---- Pencarian + paginasi ----
$q     = trim($_GET['q'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));
$where = '';
$params = [];
if ($q !== '') {
    $where    = 'WHERE nama_kategori LIKE ?';
    $params[] = '%' . $q . '%';
}
$cs = $pdo->prepare("SELECT COUNT(*) FROM kategori $where");
$cs->execute($params);
$total  = (int) $cs->fetchColumn();
$pages  = max(1, (int) ceil($total / PER_PAGE));
if ($page > $pages) { $page = $pages; }
$offset = ($page - 1) * PER_PAGE;

$ls = $pdo->prepare(
    "SELECT k.*, (SELECT COUNT(*) FROM buku b WHERE b.id_kategori = k.id_kategori) AS jml_buku
     FROM kategori k $where ORDER BY k.id_kategori DESC LIMIT " . PER_PAGE . " OFFSET $offset"
);
$ls->execute($params);
$rows = $ls->fetchAll();

$listParams = array_filter(['q' => $q, 'page' => $page > 1 ? $page : null], fn($v) => $v !== null && $v !== '');
$formAction = 'kategori.php' . ($listParams ? '?' . http_build_query($listParams) : '');

$page_title    = 'Kelola Kategori';
$page_subtitle = 'Manajemen data master kategori koleksi buku.';
$active        = 'kategori';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Daftar Kategori</h2>
            <div class="sub"><?= nf($total) ?> kategori<?= $q !== '' ? ' &middot; hasil pencarian' : '' ?></div>
        </div>
        <form class="search-box" method="get" action="kategori.php">
            <?= icon('search', 16) ?>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari kategori&hellip;" autocomplete="off">
            <?php if ($q !== ''): ?><a class="search-clear" href="kategori.php" title="Hapus pencarian">&times;</a><?php endif; ?>
        </form>
        <div class="spacer"></div>
        <button class="btn btn-primary" type="button" data-open="#formModal" data-mode="create">
            <?= icon('plus', 16) ?> Tambah Kategori
        </button>
    </div>

    <?php if (!$rows): ?>
        <div class="empty">
            <div class="empty-icon"><?= icon('layers') ?></div>
            <?php if ($q !== ''): ?>
                <p>Tidak ada kategori cocok dengan &ldquo;<?= e($q) ?>&rdquo;.</p>
                <a class="btn btn-ghost" href="kategori.php"><?= icon('x', 16) ?> Hapus pencarian</a>
            <?php else: ?>
                <p>Belum ada data kategori.</p>
                <button class="btn btn-ghost" type="button" data-open="#formModal" data-mode="create">
                    <?= icon('plus', 16) ?> Tambah Kategori
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th class="col-id">ID</th><th>Kategori</th><th>Jumlah Buku</th><th class="col-act">Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="col-id">#<?= e($r['id_kategori']) ?></td>
                        <td class="strong"><?= e($r['nama_kategori']) ?></td>
                        <td><span class="badge badge-muted"><?= e($r['jml_buku']) ?> buku</span></td>
                        <td class="col-act">
                            <div class="row-actions">
                                <button class="btn btn-ghost btn-sm" type="button"
                                        data-open="#formModal" data-mode="edit"
                                        data-values='<?= e(json_encode(['id_kategori' => $r['id_kategori'], 'nama_kategori' => $r['nama_kategori']], JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                    <?= icon('edit', 15) ?> Ubah
                                </button>
                                <form method="post" action="<?= e($formAction) ?>" class="js-confirm"
                                      data-confirm="Hapus kategori &quot;<?= e($r['nama_kategori']) ?>&quot;? Buku terkait akan menjadi tanpa kategori.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($r['id_kategori']) ?>">
                                    <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 15) ?> Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination('kategori.php', $page, $pages, $total, PER_PAGE, $q) ?>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="formModal" data-title-create="Tambah Kategori" data-title-edit="Ubah Kategori">
    <div class="modal">
        <form method="post" action="<?= e($formAction) ?>">
            <div class="modal-head">
                <div class="modal-ic"><?= icon('layers', 20) ?></div>
                <div>
                    <h3 data-title>Tambah Kategori</h3>
                    <p class="modal-sub">Beri nama kategori koleksi.</p>
                </div>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="create">
                <input type="hidden" name="id_kategori" value="">
                <div class="field">
                    <label for="nama_kategori">Nama Kategori</label>
                    <input type="text" id="nama_kategori" name="nama_kategori" maxlength="50"
                           placeholder="mis. Fiksi" required autocomplete="off">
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
