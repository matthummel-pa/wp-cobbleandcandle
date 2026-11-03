<?php
/**
 * Router for `php -S` in the zip smoke test (.github/workflows/zip-smoke.yml).
 *
 * Serves real files as they are and sends everything else to WordPress, which is what the .htaccess or nginx
 * rules do on a real host. CI only; it is not part of the theme zip.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$root = $_SERVER['DOCUMENT_ROOT']; // The docroot passed to `php -S -t`, not this script's folder.
$file = $root.$path;

if ($path !== '/' && is_file($file)) {
    return false; // Let the built-in server send static files and run real PHP entry points (wp-login.php, ...).
}

if (is_dir($file) && is_file(rtrim($file, '/').'/index.php')) {
    $_SERVER['SCRIPT_NAME'] = rtrim($path, '/').'/index.php';
    require rtrim($file, '/').'/index.php';

    return;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $root.'/index.php';
require $root.'/index.php';
