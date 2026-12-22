<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $cached = false;
    if ($cached !== false) {
        return $cached;
    }
    $id = (int) ($_SESSION['user_id'] ?? 0);
    if ($id <= 0) {
        return $cached = null;
    }
    $stmt = db()->prepare('SELECT * FROM pengguna WHERE id_pengguna = ? LIMIT 1');
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    if (!$user || (int) $user['status'] !== 1) {
        unset($_SESSION['user_id']);
        return $cached = null;
    }
    return $cached = $user;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && $user['role'] === 'admin';
}

const ROLE_PERMISSIONS = [
    'admin'    => ['master.write', 'transaksi.write'],
    'petugas'  => ['transaksi.write'],
    'pimpinan' => [],
];

function can(string $permission): bool
{
    $user = current_user();
    return $user !== null
        && in_array($permission, ROLE_PERMISSIONS[$user['role']] ?? [], true);
}

function require_permission(string $permission): void
{
    if (!can($permission)) {
        flash('Anda tidak memiliki akses ke halaman ini', true);
        redirect(url('pages/dashboard.php'));
    }
}

/** Dipakai di halaman master data. Mengembalikan true jika boleh mengubah data. */
function guard_master_write(string $page): bool
{
    if (can('master.write')) {
        return true;
    }
    if (is_post() || isset($_GET['add']) || isset($_GET['edit'])) {
        flash('Anda hanya bisa melihat data di halaman ini', true);
        redirect(url($page));
    }
    return false;
}

/** Halaman tujuan setelah login, per role. */
function home_page(?string $role = null): string
{
    $role ??= current_user()['role'] ?? '';
    return match ($role) {
        'petugas' => 'pages/masuk.php',
        default   => 'pages/dashboard.php',
    };
}
function require_login(): void
{
    if (!current_user()) {
        redirect(url('login.php'));
    }
}

function guest_only(): void
{
    if (current_user()) {
        redirect(url(home_page())); 
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('Halaman ini hanya untuk Administrator', true);
        redirect(url('pages/dashboard.php'));
    }
}
