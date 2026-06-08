<?php
/**
 * includes/sidebar.php — navigasi kiri.
 * Variabel $active menandai menu yang sedang dibuka.
 */
$active = $active ?? '';
$is = fn(string $key): string => $active === $key ? ' active' : '';
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-head">
        <span class="brand-mark"><?= icon('book-open', 20) ?></span>
        <div class="brand-text">
            <strong>Perpus Admin</strong>
            <small>Panel Administrator</small>
        </div>
    </div>

    <nav class="nav">
        <a class="nav-item<?= $is('beranda') ?>" href="index.php"><?= icon('home') ?> Beranda</a>

        <div class="nav-group">Data Master</div>
        <a class="nav-item<?= $is('anggota') ?>" href="anggota.php"><?= icon('users') ?> Kelola Anggota</a>
        <a class="nav-item<?= $is('buku') ?>" href="buku.php"><?= icon('book') ?> Kelola Buku</a>
        <a class="nav-item<?= $is('kategori') ?>" href="kategori.php"><?= icon('layers') ?> Kelola Kategori</a>
        <a class="nav-item<?= $is('user') ?>" href="user.php"><?= icon('shield') ?> Kelola User</a>

        <div class="nav-group">Sirkulasi</div>
        <a class="nav-item<?= $is('transaksi') ?>" href="transaksi.php"><?= icon('repeat') ?> Kelola Transaksi</a>

        <div class="nav-group">Reporting</div>
        <a class="nav-item<?= $is('laporan') ?>" href="laporan.php"><?= icon('chart') ?> Laporan Peminjaman</a>
    </nav>

    <div class="sidebar-foot">
        &copy; <?= date('Y') ?> Perpustakaan &middot; v1.0
    </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>
