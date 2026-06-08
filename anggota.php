<?php
/** anggota.php — Data Master: Kelola Anggota. */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['_action'] ?? '';
    try {
        if ($action === 'delete') {
            $pdo->prepare('DELETE FROM anggota WHERE id_anggota = ?')->execute([(int) ($_POST['id'] ?? 0)]);
            flash('success', 'Data anggota berhasil dihapus.');
        } else {
            $nama = trim($_POST['nama_anggota'] ?? '');
            if ($nama === '') {
                flash('error', 'Nama anggota wajib diisi.');
                list_redirect('anggota.php');
            }
            if ($action === 'edit') {
                $pdo->prepare('UPDATE anggota SET nama_anggota = ? WHERE id_anggota = ?')
                    ->execute([$nama, (int) $_POST['id_anggota']]);
                flash('success', 'Data anggota berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO anggota (nama_anggota) VALUES (?)')->execute([$nama]);
                flash('success', 'Anggota baru berhasil ditambahkan.');
            }
        }
    } catch (PDOException $ex) {
        flash('error', 'Gagal memproses data. Anggota mungkin masih terkait transaksi.');
    }
    list_redirect('anggota.php');
}

// ---- Pencarian + paginasi ----
$q     = trim($_GET['q'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));
$where = '';
$params = [];
if ($q !== '') {
    $where    = 'WHERE nama_anggota LIKE ?';
    $params[] = '%' . $q . '%';
}
$cs = $pdo->prepare("SELECT COUNT(*) FROM anggota $where");
$cs->execute($params);
$total  = (int) $cs->fetchColumn();
$pages  = max(1, (int) ceil($total / PER_PAGE));
if ($page > $pages) { $page = $pages; }
$offset = ($page - 1) * PER_PAGE;

$ls = $pdo->prepare("SELECT * FROM anggota $where ORDER BY id_anggota DESC LIMIT " . PER_PAGE . " OFFSET $offset");
$ls->execute($params);
$rows = $ls->fetchAll();

$listParams = array_filter(['q' => $q, 'page' => $page > 1 ? $page : null], fn($v) => $v !== null && $v !== '');
$formAction = 'anggota.php' . ($listParams ? '?' . http_build_query($listParams) : '');

$page_title    = 'Kelola Anggota';
$page_subtitle = 'Manajemen data master kartu anggota perpustakaan.';
$active        = 'anggota';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Daftar Anggota</h2>
            <div class="sub"><?= nf($total) ?> anggota<?= $q !== '' ? ' &middot; hasil pencarian' : ' terdaftar' ?></div>
        </div>
        <form class="search-box" method="get" action="anggota.php">
            <?= icon('search', 16) ?>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama anggota&hellip;" autocomplete="off">
            <?php if ($q !== ''): ?><a class="search-clear" href="anggota.php" title="Hapus pencarian">&times;</a><?php endif; ?>
        </form>
        <div class="spacer"></div>
        <button class="btn btn-primary" type="button" data-open="#formModal" data-mode="create">
            <?= icon('plus', 16) ?> Tambah Anggota
        </button>
    </div>

    <?php if (!$rows): ?>
        <div class="empty">
            <div class="empty-icon"><?= icon('users') ?></div>
            <?php if ($q !== ''): ?>
                <p>Tidak ada anggota cocok dengan &ldquo;<?= e($q) ?>&rdquo;.</p>
                <a class="btn btn-ghost" href="anggota.php"><?= icon('x', 16) ?> Hapus pencarian</a>
            <?php else: ?>
                <p>Belum ada data anggota.</p>
                <button class="btn btn-ghost" type="button" data-open="#formModal" data-mode="create">
                    <?= icon('plus', 16) ?> Tambah Anggota
                </button>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th class="col-id">ID</th><th>Nama Anggota</th><th class="col-act">Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="col-id">#<?= e($r['id_anggota']) ?></td>
                        <td class="strong"><?= e($r['nama_anggota']) ?></td>
                        <td class="col-act">
                            <div class="row-actions">
                                <button class="btn btn-ghost btn-sm" type="button"
                                        data-open="#formModal" data-mode="edit"
                                        data-values='<?= e(json_encode(['id_anggota' => $r['id_anggota'], 'nama_anggota' => $r['nama_anggota']], JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                    <?= icon('edit', 15) ?> Ubah
                                </button>
                                <form method="post" action="<?= e($formAction) ?>" class="js-confirm"
                                      data-confirm="Hapus anggota &quot;<?= e($r['nama_anggota']) ?>&quot;? Tindakan ini tidak dapat dibatalkan.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($r['id_anggota']) ?>">
                                    <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 15) ?> Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination('anggota.php', $page, $pages, $total, PER_PAGE, $q) ?>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="formModal" data-title-create="Tambah Anggota" data-title-edit="Ubah Anggota">
    <div class="modal">
        <form method="post" action="<?= e($formAction) ?>">
            <div class="modal-head">
                <div class="modal-ic"><?= icon('users', 20) ?></div>
                <div>
                    <h3 data-title>Tambah Anggota</h3>
                    <p class="modal-sub">Lengkapi nama anggota perpustakaan.</p>
                </div>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="create">
                <input type="hidden" name="id_anggota" value="">
                <div class="field">
                    <label for="nama_anggota">Nama Anggota</label>
                    <input type="text" id="nama_anggota" name="nama_anggota" maxlength="100"
                           placeholder="mis. Budi Santoso" required autocomplete="off">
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
