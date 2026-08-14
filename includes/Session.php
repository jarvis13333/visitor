<?php
/**
 * Session helper - secure session with timeout and CSRF
 */

class Session
{
    /**
     * Start session with secure options
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.cookie_samesite', 'Strict');
            session_name(SESSION_NAME);
            session_start();
        }
        self::checkTimeout();
    }

    /**
     * Session timeout - only expire when user was previously active (had last_activity set)
     */
    public static function checkTimeout(): void
    {
        $last = $_SESSION['last_activity'] ?? null;
        $now = time();
        if ($last !== null && ($now - $last) > SESSION_LIFETIME) {
            self::destroy();
            if (self::isAjax()) {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'session_expired']);
                exit;
            }
            header('Location: ' . APP_URL . '/login.php?expired=1');
            exit;
        }
        $_SESSION['last_activity'] = $now;
    }

    public static function isAjax(): bool
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }

    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
    }

    /**
     * Generate and store CSRF token
     */
    public static function csrfToken(): string
    {
        if (empty($_SESSION[CSRF_TOKEN_NAME])) {
            $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
        }
        return $_SESSION[CSRF_TOKEN_NAME];
    }

    /**
     * Validate CSRF token (POST)
     */
    public static function validateCsrf(): bool
    {
        $token = $_POST[CSRF_TOKEN_NAME] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        return $token !== '' && hash_equals(self::get(CSRF_TOKEN_NAME, ''), $token);
    }
}
