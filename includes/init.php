<?php
/**
 * Bootstrap - load config, start session, init language
 * Include at top of every PHP page
 */

// Prevent direct URL access to includes
if (!defined('VMS_INIT')) {
    define('VMS_INIT', true);
}

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/Language.php';
require_once __DIR__ . '/MailService.php';
require_once __DIR__ . '/LogService.php';

Session::start();
Language::load();
