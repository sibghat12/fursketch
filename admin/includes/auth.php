<?php
/**
 * Fursketch admin — authentication.
 * Every admin page (except login) starts with:
 *     require __DIR__ . '/includes/auth.php';
 *     require_admin();
 */
require dirname(__DIR__, 2) . '/includes/bootstrap.php';
require dirname(__DIR__, 2) . '/includes/orders.php';

function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

function current_admin(): ?array
{
    static $admin = null;
    if ($admin !== null) {
        return $admin;
    }
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $admin = one('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin_id']]);
    return $admin ?: null;
}

function require_admin(): array
{
    $admin = current_admin();
    if (!$admin) {
        $_SESSION['admin_redirect'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('admin/login.php');
    }
    /* 8-hour idle timeout */
    if (!empty($_SESSION['admin_seen']) && time() - $_SESSION['admin_seen'] > 8 * 3600) {
        unset($_SESSION['admin_id'], $_SESSION['admin_seen']);
        flash('You were signed out after a period of inactivity.', 'info');
        redirect('admin/login.php');
    }
    $_SESSION['admin_seen'] = time();
    return $admin;
}

/** Rate-limits repeated failures from the same session. */
function admin_login_blocked(): bool
{
    $tries = $_SESSION['admin_tries'] ?? 0;
    $until = $_SESSION['admin_block_until'] ?? 0;
    return $tries >= 5 && $until > time();
}

function admin_login_failed(): void
{
    $_SESSION['admin_tries'] = ($_SESSION['admin_tries'] ?? 0) + 1;
    if ($_SESSION['admin_tries'] >= 5) {
        $_SESSION['admin_block_until'] = time() + 600;
    }
}

function admin_login_succeeded(int $adminId): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']    = $adminId;
    $_SESSION['admin_seen']  = time();
    unset($_SESSION['admin_tries'], $_SESSION['admin_block_until']);
    update('admins', ['last_login_at' => now()], 'id = ?', [$adminId]);
}
