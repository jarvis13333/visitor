<?php
/**
 * Language Loader
 * Loads language file from Session or URL ?lang=xx
 */

class Language
{
    private static ?array $lang = null;
    private static string $current = DEFAULT_LANG;

    /**
     * Get current language code
     */
    public static function getCurrent(): string
    {
        return self::$current;
    }

    /**
     * Set language from session or request, then load file
     */
    public static function load(): array
    {
        if (self::$lang !== null) {
            return self::$lang;
        }

        // 1. URL parameter ?lang=zh
        $requestLang = $_GET['lang'] ?? null;
        if ($requestLang && in_array($requestLang, SUPPORTED_LANGS, true)) {
            self::$current = $requestLang;
            if (session_status() === PHP_SESSION_ACTIVE) {
                $_SESSION['lang'] = $requestLang;
            }
        }
        // 2. Session
        elseif (isset($_SESSION['lang']) && in_array($_SESSION['lang'], SUPPORTED_LANGS, true)) {
            self::$current = $_SESSION['lang'];
        }
        // 3. Default
        else {
            self::$current = DEFAULT_LANG;
        }

        $file = LANG_PATH . '/' . self::$current . '.php';
        if (!is_file($file)) {
            $file = LANG_PATH . '/' . DEFAULT_LANG . '.php';
            self::$current = DEFAULT_LANG;
        }
        self::$lang = require $file;
        return self::$lang;
    }

    /**
     * Get translation by key
     */
    public static function get(string $key, string $default = ''): string
    {
        if (self::$lang === null) {
            self::load();
        }
        return self::$lang[$key] ?? $default ?: $key;
    }

    /**
     * Get all translations (for use in views: $lang['key'])
     */
    public static function all(): array
    {
        if (self::$lang === null) {
            self::load();
        }
        return self::$lang;
    }
}
