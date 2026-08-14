<?php
/**
 * Global helper functions (XSS escape, etc.)
 */

function e(?string $s): string
{
    return $s === null ? '' : htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url, int $code = 302): void
{
    header('Location: ' . $url, true, $code);
    exit;
}
