<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $root = str_replace('\\', '/', dirname(__DIR__));
    $scriptFile = realpath((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $scriptFile = $scriptFile !== false ? str_replace('\\', '/', $scriptFile) : '';
    $prefix = null;
    if ($scriptFile !== '' && str_starts_with($scriptFile, $root . '/')) {
        $rel = substr($scriptFile, strlen($root));
        if (str_ends_with($scriptName, $rel)) {
            $prefix = substr($scriptName, 0, -strlen($rel));
        }
    }
    if ($prefix === null) {
        $dir = str_replace('\\', '/', dirname($scriptName));
        $prefix = $dir === '/' || $dir === '.' || $dir === '' ? '' : rtrim($dir, '/');
    }
    $base = $prefix === '' ? '/' : rtrim($prefix, '/') . '/';
    return $base;
}

function url(string $path = ''): string
{
    return base_path() . ltrim($path, '/');
}

function current_relative_page(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $base = base_path();
    return str_starts_with($script, $base) ? substr($script, strlen($base)) : ltrim($script, '/');
}

function fmt_num(mixed $number): string
{
    return number_format((float) $number, 0, ',', '.');
}

function fmt_tgl(?string $datetime): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date('d/m/Y H:i', $ts) : (string) $datetime;
}

function status_barang(array $barang): string
{
    $stok = (int) ($barang['stok'] ?? 0);
    $min = (int) ($barang['stok_minimum'] ?? 0);
    if ($stok <= 0) {
        return 'Habis';
    }
    return $stok <= $min ? 'Menipis' : 'Aman';
}

function role_label(?string $role): string
{
    return match ($role) {
        'admin' => 'Administrator',
        'petugas' => 'Petugas',
        'pimpinan' => 'Pimpinan',
        default => (string) $role,
    };
}

function role_enum(string $label): string
{
    return match ($label) {
        'Administrator' => 'admin',
        'Petugas' => 'petugas',
        'Pimpinan' => 'pimpinan',
        default => 'petugas',
    };
}

function flash(string $message, bool $error = false): void
{
    $_SESSION['flash'] = ['msg' => $message, 'err' => $error];
}

function take_flash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '" />';
}

function csrf_check(): void
{
    $expected = (string) ($_SESSION['csrf'] ?? '');
    $given = (string) ($_POST['_csrf'] ?? '');
    if ($expected === '' || !hash_equals($expected, $given)) {
        http_response_code(419);
        exit('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function page_url_with(array $changes = [], array $drop = []): string
{
    $query = $_GET;
    foreach ($drop as $key) {
        unset($query[$key]);
    }
    foreach ($changes as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    $qs = http_build_query($query);
    return url(current_relative_page()) . ($qs ? '?' . $qs : '');
}

function settings(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $rows = db()->query(
        "SELECT `nama_pengaturan`, `nilai` FROM `pengaturan`
         WHERE `nama_pengaturan` IN ('stok_minimum', 'notifikasi')"
    )->fetchAll(PDO::FETCH_KEY_PAIR);
    $cache = [
        'min' => max(0, (int) ($rows['stok_minimum'] ?? 10)),
        'notif' => (($rows['notifikasi'] ?? '1') === '1'),
    ];
    return $cache;
}

function setting_save(string $name, string $value): void
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM `pengaturan` WHERE `nama_pengaturan` = ?');
    $stmt->execute([$name]);
    if ((int) $stmt->fetchColumn() === 0) {
        $stmt = $pdo->prepare('INSERT INTO `pengaturan` (`nama_pengaturan`, `nilai`) VALUES (?, ?)');
        $stmt->execute([$name, $value]);
    } else {
        $stmt = $pdo->prepare('UPDATE `pengaturan` SET `nilai` = ? WHERE `nama_pengaturan` = ?');
        $stmt->execute([$value, $name]);
    }
}

function lokasi_kode(?string $nama): string
{
    return trim((string) preg_replace('/^Rak\s+/i', '', (string) $nama));
}

function ico(string $name): string
{
    static $icons = null;
    if ($icons === null) {
        $icons = [
            'user' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>',
            'lock' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/><circle cx="12" cy="15.5" r="1" fill="currentColor"/></svg>',
            'eye' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>',
            'eyeOff' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/><path d="M3 3l18 18"/></svg>',
            'bell' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.300 21a1.940 1.940 0 0 0 3.400 0"/></svg>',
            'trash' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.200" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M6 6l1 14a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-14M10 11v6M14 11v6"/></svg>',
            'logout' => '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4"/><path d="M10 12h10M16 8l4 4-4 4"/></svg>',
            'search' => '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4-4"/></svg>',
            'warn' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18v.5"/></svg>',
            'check' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/><path d="M8 12.5l3 3 5-6"/></svg>',
            'uncheck' => '<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9.5"/></svg>',
        ];
    }
    return $icons[$name] ?? '';
}

function logo(int $size = 48): string
{
    return '<img src="' . e(url('assets/logo.png')) . '" alt="Logo STOKPEDIA" width="' . $size . '" height="' . $size
        . '" class="rounded-full bg-white object-contain" style="width:' . $size . 'px;height:' . $size . 'px" />';
}

function search_box(string $id, string $placeholder): string
{
    return '<label class="flex-1 min-w-[200px] flex items-center gap-2 border border-gray-500 rounded-full px-4 py-2 text-gray-500">'
        . ico('search')
        . '<input id="' . e($id) . '" name="' . e($id) . '" value="' . e($_GET[$id] ?? '')
        . '" class="flex-1 bg-transparent outline-none text-[13px] text-gray-800 placeholder-gray-400" placeholder="'
        . e($placeholder) . '" /></label>';
}

function aksi_links(string $editUrl, string $deleteAction, int $id, string $confirmText, array $hidden = []): string
{
    $html = '<span class="flex gap-1 justify-center">';
    $html .= '<a href="' . e($editUrl) . '" class="btn btn-primary btn-sm">Ubah</a>';
    $html .= '<form method="post" style="display:inline" data-confirm="' . e($confirmText) . '">';
    $html .= csrf_field();
    $html .= '<input type="hidden" name="action" value="delete" />';
    $html .= '<input type="hidden" name="id" value="' . $id . '" />';
    foreach ($hidden as $key => $value) {
        $html .= '<input type="hidden" name="' . e($key) . '" value="' . e($value) . '" />';
    }
    $html .= '<button class="btn-trash" aria-label="Hapus">' . ico('trash') . '</button>';
    $html .= '</form></span>';
    return $html;
}
