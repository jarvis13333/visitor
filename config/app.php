<?php
/**
 * Application Configuration
 * App name, URL, timezone, session, security
 */

define('APP_NAME', 'Visitor Management System');
define('APP_URL', 'http://localhost/visitor');
define('APP_TIMEZONE', 'UTC');
define('APP_DEBUG', false);

// Session
define('SESSION_LIFETIME', 3600); // 1 hour
define('SESSION_NAME', 'VMS_SESSION');

// Security
define('CSRF_TOKEN_NAME', 'csrf_token');
// Visitor check-in: only show form after opening link from entrance QR (checkin.php?e=CHECKIN_ENTRANCE_TOKEN)
define('CHECKIN_ENTRANCE_TOKEN', 'entrance');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('LANG_PATH', ROOT_PATH . '/lang');
define('UPLOAD_PATH', ROOT_PATH . '/uploads');

// Default language
define('DEFAULT_LANG', 'en');
define('SUPPORTED_LANGS', ['en', 'zh']);

date_default_timezone_set(APP_TIMEZONE);
