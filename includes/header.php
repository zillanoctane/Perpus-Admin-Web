<?php
/**
 * includes/header.php — kerangka atas tiap halaman terproteksi.
 * Variabel yang dipakai: $page_title, $page_subtitle, $active.
 */
$u = current_user();
$initial = strtoupper(mb_substr($u['nama'] ?? 'A', 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Beranda') ?> &middot; Perpus Admin</title>
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath fill='%23caa14a' d='M5 3h10a4 4 0 0 1 4 4v14H8a3 3 0 0 0-3 3z'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app" id="app">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn" id="sidebarToggle" type="button" aria-label="Buka atau tutup menu">
                <?= icon('menu', 20) ?>
            </button>
            <a class="topbar-brand" href="index.php">
                <span class="brand-mark"><?= icon('book-open', 18) ?></span>
                Perpus Admin
            </a>

            <div class="topbar-right">
                <div class="user-chip">
                    <span class="user-avatar"><?= e($initial) ?></span>
                    <span class="user-meta">
                        <span class="user-name"><?= e($u['nama'] ?? 'Admin') ?></span>
                        <span class="user-role">Administrator</span>
                    </span>
                </div>
                <a class="logout-link" href="logout.php"><?= icon('logout', 17) ?> Keluar</a>
            </div>
        </header>

        <main class="content">
            <?php if (!empty($page_title)): ?>
            <div class="page-head">
                <h1><?= e($page_title) ?></h1>
                <?php if (!empty($page_subtitle)): ?><p><?= e($page_subtitle) ?></p><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php /* Isi halaman dilanjutkan oleh masing-masing file, ditutup di footer.php */ ?>
