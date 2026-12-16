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

function require_login(): void
{
    if (!current_user()) {
        redirect(url('login.php'));
    }
}

function guest_only(): void
{
    if (current_user()) {
        redirect(url('pages/dashboard.php'));
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('Halaman ini hanya untuk Administrator', true);
        redirect(url('pages/dashboard.php'));
    }
}
