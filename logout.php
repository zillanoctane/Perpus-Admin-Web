<?php
/** logout.php — akhiri sesi lalu kembali ke halaman masuk. */
require_once __DIR__ . '/includes/auth.php';

logout();

// Mulai sesi baru hanya untuk menampung pesan kilat.
session_start();
flash('success', 'Anda telah keluar dari sesi.');
redirect('login.php');
