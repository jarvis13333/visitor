<?php
/**
 * Auth - login check and user helpers
 */

class Auth
{
    /**
     * Require login; redirect to login if not authenticated
     */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            $basePath = rtrim(parse_url(APP_URL, PHP_URL_PATH) ?: '', '/');
            $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $rel = ($basePath !== '' && strpos($uri, $basePath) === 0) ? substr($uri, strlen($basePath)) : '/admin/index.php';
            if ($rel === '' || $rel === false) $rel = '/';
            header('Location: ' . APP_URL . '/login.php?redirect=' . urlencode($rel));
            exit;
        }
    }

    /**
     * Require admin role
     */
    public static function requireAdmin(): void
    {
        self::requireLogin();
        if ((Session::get('user_role') ?? '') !== 'admin') {
            header('Location: ' . APP_URL . '/admin/index.php');
            exit;
        }
    }

    /**
     * Require one of the given roles; otherwise redirect to dashboard with access denied
     */
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        $role = Session::get('user_role', '');
        if (!in_array($role, $roles, true)) {
            Session::set('flash_error', 'access_denied');
            header('Location: ' . APP_URL . '/admin/index.php');
            exit;
        }
    }

    /** Can approve/reject/delete visitors (admin, security) */
    public static function canManageVisitors(): bool
    {
        return self::check() && in_array(Session::get('user_role', ''), ['admin', 'security'], true);
    }

    /** Can view blacklist page (admin, security). Security can only view, not add/remove. */
    public static function canViewBlacklist(): bool
    {
        return self::check() && in_array(Session::get('user_role', ''), ['admin', 'security'], true);
    }

    /** Can add to blacklist (admin, security). */
    public static function canAddBlacklist(): bool
    {
        return self::check() && in_array(Session::get('user_role', ''), ['admin', 'security'], true);
    }

    /** Can remove from blacklist (admin only). */
    public static function canRemoveBlacklist(): bool
    {
        return self::check() && Session::get('user_role', '') === 'admin';
    }

    /** Can manage users (security/staff accounts) - admin only. */
    public static function canManageUsers(): bool
    {
        return self::check() && Session::get('user_role', '') === 'admin';
    }

    /** Can view activity log (admin only). Security cannot see audit trail. */
    public static function canViewActivityLog(): bool
    {
        return self::check() && Session::get('user_role', '') === 'admin';
    }

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    public static function id(): ?int
    {
        return Session::get('user_id');
    }

    public static function user(): ?array
    {
        if (!self::check()) return null;
        return [
            'id'       => Session::get('user_id'),
            'username' => Session::get('username'),
            'full_name'=> Session::get('full_name'),
            'role'     => Session::get('user_role'),
        ];
    }

    public static function isAdmin(): bool
    {
        return Session::get('user_role') === 'admin';
    }

    public static function isSecurity(): bool
    {
        return Session::get('user_role') === 'security';
    }

    public static function isStaff(): bool
    {
        return Session::get('user_role') === 'staff';
    }
}
