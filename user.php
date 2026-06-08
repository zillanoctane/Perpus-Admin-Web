<?php
/** user.php — Data Master: Kelola User (akun pengelola panel). */
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();
    $action = $_POST['_action'] ?? '';
    try {
        if ($action === 'delete') {
            $id = (int) ($_POST['id'] ?? 0);
            if ($id === (int) current_user()['id']) {
                flash('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
            } else {
                $pdo->prepare('DELETE FROM `user` WHERE id_user = ?')->execute([$id]);
                flash('success', 'User berhasil dihapus.');
            }
        } else {
            $nama     = trim($_POST['nama_user'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = (string) ($_POST['password'] ?? '');

            if ($nama === '' || $username === '') {
                flash('error', 'Nama dan username wajib diisi.');
                list_redirect('user.php');
            }

            if ($action === 'edit') {
                $id = (int) $_POST['id_user'];
                if ($password !== '') {
                    $pdo->prepare('UPDATE `user` SET nama_user = ?, username = ?, password = ? WHERE id_user = ?')
                        ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT), $id]);
                } else {
                    $pdo->prepare('UPDATE `user` SET nama_user = ?, username = ? WHERE id_user = ?')
                        ->execute([$nama, $username, $id]);
                }
                flash('success', 'Data user berhasil diperbarui.');
            } else {
                if ($password === '') {
                    flash('error', 'Kata sandi wajib diisi untuk user baru.');
                    list_redirect('user.php');
                }
                $pdo->prepare('INSERT INTO `user` (nama_user, username, password) VALUES (?, ?, ?)')
                    ->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);
                flash('success', 'User baru berhasil ditambahkan.');
            }
        }
    } catch (PDOException $ex) {
        $msg = ($ex->getCode() === '23000')
            ? 'Username sudah dipakai. Silakan gunakan username lain.'
            : 'Gagal memproses data user.';
        flash('error', $msg);
    }
    list_redirect('user.php');
}

// ---- Pencarian + paginasi (cari di nama atau username) ----
$q     = trim($_GET['q'] ?? '');
$page  = max(1, (int) ($_GET['page'] ?? 1));
$where = '';
$params = [];
if ($q !== '') {
    $where  = 'WHERE nama_user LIKE ? OR username LIKE ?';
    $like   = '%' . $q . '%';
    $params = [$like, $like];
}
$cs = $pdo->prepare("SELECT COUNT(*) FROM `user` $where");
$cs->execute($params);
$total  = (int) $cs->fetchColumn();
$pages  = max(1, (int) ceil($total / PER_PAGE));
if ($page > $pages) { $page = $pages; }
$offset = ($page - 1) * PER_PAGE;

$ls = $pdo->prepare("SELECT id_user, nama_user, username FROM `user` $where ORDER BY id_user DESC LIMIT " . PER_PAGE . " OFFSET $offset");
$ls->execute($params);
$rows = $ls->fetchAll();
$meId = (int) current_user()['id'];

$listParams = array_filter(['q' => $q, 'page' => $page > 1 ? $page : null], fn($v) => $v !== null && $v !== '');
$formAction = 'user.php' . ($listParams ? '?' . http_build_query($listParams) : '');

$page_title    = 'Kelola User';
$page_subtitle = 'Manajemen akun pengguna yang dapat mengakses panel admin.';
$active        = 'user';
include __DIR__ . '/includes/header.php';
?>
<div class="card">
    <div class="card-head">
        <div>
            <h2>Daftar User</h2>
            <div class="sub"><?= nf($total) ?> akun<?= $q !== '' ? ' &middot; hasil pencarian' : '' ?></div>
        </div>
        <form class="search-box" method="get" action="user.php">
            <?= icon('search', 16) ?>
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau username&hellip;" autocomplete="off">
            <?php if ($q !== ''): ?><a class="search-clear" href="user.php" title="Hapus pencarian">&times;</a><?php endif; ?>
        </form>
        <div class="spacer"></div>
        <button class="btn btn-primary" type="button" data-open="#formModal" data-mode="create">
            <?= icon('plus', 16) ?> Tambah User
        </button>
    </div>

    <?php if (!$rows): ?>
        <div class="empty">
            <div class="empty-icon"><?= icon('shield') ?></div>
            <?php if ($q !== ''): ?>
                <p>Tidak ada user cocok dengan &ldquo;<?= e($q) ?>&rdquo;.</p>
                <a class="btn btn-ghost" href="user.php"><?= icon('x', 16) ?> Hapus pencarian</a>
            <?php else: ?>
                <p>Belum ada data user.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr><th class="col-id">ID</th><th>Nama User</th><th>Username</th><th class="col-act">Aksi</th></tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td class="col-id">#<?= e($r['id_user']) ?></td>
                        <td class="strong">
                            <?= e($r['nama_user']) ?>
                            <?php if ((int) $r['id_user'] === $meId): ?>
                                <span class="badge badge-green" style="margin-left:6px">Anda</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge-muted">@<?= e($r['username']) ?></span></td>
                        <td class="col-act">
                            <div class="row-actions">
                                <button class="btn btn-ghost btn-sm" type="button"
                                        data-open="#formModal" data-mode="edit"
                                        data-values='<?= e(json_encode(['id_user' => $r['id_user'], 'nama_user' => $r['nama_user'], 'username' => $r['username']], JSON_HEX_APOS | JSON_HEX_QUOT)) ?>'>
                                    <?= icon('edit', 15) ?> Ubah
                                </button>
                                <?php if ((int) $r['id_user'] !== $meId): ?>
                                <form method="post" action="<?= e($formAction) ?>" class="js-confirm"
                                      data-confirm="Hapus user &quot;<?= e($r['nama_user']) ?>&quot;? Akun tidak akan bisa masuk lagi.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($r['id_user']) ?>">
                                    <button class="btn btn-danger-ghost btn-sm" type="submit"><?= icon('trash', 15) ?> Hapus</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= render_pagination('user.php', $page, $pages, $total, PER_PAGE, $q) ?>
    <?php endif; ?>
</div>

<div class="modal-backdrop" id="formModal" data-title-create="Tambah User" data-title-edit="Ubah User">
    <div class="modal">
        <form method="post" action="<?= e($formAction) ?>">
            <div class="modal-head">
                <div class="modal-ic"><?= icon('shield', 20) ?></div>
                <div>
                    <h3 data-title>Tambah User</h3>
                    <p class="modal-sub">Akun untuk mengakses panel admin.</p>
                </div>
            </div>
            <div class="modal-body">
                <?= csrf_field() ?>
                <input type="hidden" name="_action" value="create">
                <input type="hidden" name="id_user" value="">
                <div class="field">
                    <label for="nama_user">Nama User</label>
                    <input type="text" id="nama_user" name="nama_user" maxlength="50"
                           placeholder="mis. Administrator" required autocomplete="off">
                </div>
                <div class="field">
                    <label for="u_username">Username</label>
                    <input type="text" id="u_username" name="username" maxlength="50"
                           placeholder="mis. admin" required autocomplete="off">
                </div>
                <div class="field">
                    <label for="u_password">Kata Sandi</label>
                    <input type="password" id="u_password" name="password"
                           placeholder="••••••••" autocomplete="new-password">
                    <div class="hint">Saat mengubah data, kosongkan bila tidak ingin mengganti kata sandi.</div>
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
