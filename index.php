<?php
/**
 * Public index - redirect to visitor registration or login
 */
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/Auth.php';
require_once __DIR__ . '/includes/helpers.php';

if (Auth::check()) {
    redirect(APP_URL . '/admin/index.php');
}
// Default: login page (visitors can use "Visitor Entrance" link on login page to go to check-in)
redirect(APP_URL . '/login.php');
