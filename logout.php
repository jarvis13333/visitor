<?php
define('VMS_INIT', true);
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/includes/Session.php';
require_once __DIR__ . '/includes/helpers.php';

Session::start();
Session::destroy();
header('Location: ' . APP_URL . '/login.php');
exit;
