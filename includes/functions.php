<?php
/**
 * includes/functions.php
 * Kumpulan utilitas: sesi, escaping, redirect, flash message, token CSRF,
 * pemformat tanggal/angka, dan ikon SVG inline.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Jumlah baris per halaman untuk tabel berpaginasi. */
const PER_PAGE = 8;

/** Escape nilai untuk keluaran HTML (mencegah XSS). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Alihkan ke halaman lain lalu hentikan eksekusi. */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/** Simpan pesan kilat untuk ditampilkan setelah redirect. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Ambil sekaligus kosongkan seluruh pesan kilat. */
function take_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/** Token CSRF per-sesi. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Field tersembunyi berisi token CSRF untuk disisipkan ke dalam form. */
function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** Verifikasi token CSRF; bila gagal hentikan dan kembalikan ke halaman asal. */
function require_csrf(): void
{
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        flash('error', 'Sesi tidak valid. Silakan muat ulang halaman dan coba lagi.');
        redirect($_SERVER['PHP_SELF']);
    }
}

/** Format tanggal ke bentuk Indonesia singkat, mis. "07 Jun 2026". */
function fmt_date(?string $date): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return e($date);
    }
    $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
}

/** Format angka ribuan gaya Indonesia. */
function nf($number): string
{
    return number_format((float) $number, 0, ',', '.');
}

/**
 * Redirect kembali ke daftar dengan mempertahankan query (q & page)
 * yang ikut terbawa pada atribut action form.
 */
function list_redirect(string $page): void
{
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect($qs !== '' ? $page . '?' . $qs : $page);
}

/**
 * Markup footer tabel: keterangan jumlah + navigasi halaman.
 * Navigasi hanya tampil bila lebih dari satu halaman.
 */
function render_pagination(string $base, int $page, int $pages, int $total, int $perPage, string $q = ''): string
{
    $from = $total === 0 ? 0 : ($page - 1) * $perPage + 1;
    $to   = min($total, $page * $perPage);

    $link = function (int $n) use ($base, $q): string {
        $params = array_filter(
            ['q' => $q, 'page' => $n > 1 ? $n : null],
            fn($v) => $v !== null && $v !== ''
        );
        $qs = http_build_query($params);
        return e($base . ($qs !== '' ? '?' . $qs : ''));
    };

    $html  = '<div class="table-foot">';
    $html .= '<div class="info">Menampilkan <strong>' . nf($from) . '</strong>&ndash;<strong>'
           . nf($to) . '</strong> dari <strong>' . nf($total) . '</strong> data</div>';

    if ($pages > 1) {
        $html .= '<nav class="pagination">';
        $html .= $page > 1
            ? '<a href="' . $link($page - 1) . '" aria-label="Sebelumnya">&lsaquo;</a>'
            : '<span class="disabled">&lsaquo;</span>';

        $nums = [1];
        for ($i = $page - 1; $i <= $page + 1; $i++) {
            if ($i > 1 && $i < $pages) {
                $nums[] = $i;
            }
        }
        $nums[] = $pages;
        $nums = array_values(array_unique($nums));
        sort($nums);

        $prev = 0;
        foreach ($nums as $n) {
            if ($prev && $n - $prev > 1) {
                $html .= '<span class="gap">&hellip;</span>';
            }
            $html .= ($n === $page)
                ? '<span class="current">' . $n . '</span>'
                : '<a href="' . $link($n) . '">' . $n . '</a>';
            $prev = $n;
        }

        $html .= $page < $pages
            ? '<a href="' . $link($page + 1) . '" aria-label="Berikutnya">&rsaquo;</a>'
            : '<span class="disabled">&rsaquo;</span>';
        $html .= '</nav>';
    }

    $html .= '</div>';
    return $html;
}

/**
 * Ikon SVG inline (gaya garis). Mengembalikan markup <svg>.
 */
function icon(string $name, int $size = 18): string
{
    $paths = [
        'home'    => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
        'users'   => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'book'    => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'book-open' => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
        'tag'     => '<path d="M20.59 13.41 13.42 20.6a2 2 0 0 1-2.83 0L3 13V3h10l7.59 7.59a2 2 0 0 1 0 2.82z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
        'shield'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'repeat'  => '<path d="m17 2 4 4-4 4"/><path d="M3 11v-1a4 4 0 0 1 4-4h14"/><path d="m7 22-4-4 4-4"/><path d="M21 13v1a4 4 0 0 1-4 4H3"/>',
        'chart'   => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
        'menu'    => '<line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'logout'  => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'plus'    => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'edit'    => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'trash'   => '<polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'search'  => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'check'   => '<polyline points="20 6 9 17 4 12"/>',
        'x'       => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'undo'    => '<polyline points="9 14 4 9 9 4"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/>',
        'calendar'=> '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'layers'  => '<polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/>',
        'alert'   => '<path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
        'printer' => '<polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
        'clock'   => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'arrow-up'=> '<line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/>',
        'lock'    => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'user'    => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    ];

    $d = $paths[$name] ?? '';

    return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
        . 'stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" '
        . 'class="ic ic-' . e($name) . '">' . $d . '</svg>';
}
