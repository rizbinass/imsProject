<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
$path = '/' . ltrim($path, '/');

if (PHP_SAPI === 'cli-server' && $path !== '/') {
    $candidate = realpath($root . $path);
    if (
        $candidate !== false
        && str_starts_with($candidate, $root . DIRECTORY_SEPARATOR)
        && is_file($candidate)
        && !str_ends_with($candidate, '.php')
    ) {
        return false;
    }
}

$public = ltrim($path, '/');
$page = null;

if ($path === '/' || $public === 'index.php') {
    $page = 'index.php';
} elseif (in_array($public, ['login.php', 'daftar.php', 'logout.php'], true)) {
    $page = $public;
} elseif (preg_match('#^pages/[a-z]+\.php$#', $public) && is_file($root . '/' . $public)) {
    $page = $public;
}

if ($page === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/' . $page;
$_SERVER['PHP_SELF'] = '/' . $page;
$_SERVER['SCRIPT_FILENAME'] = $root . '/' . $page;
$_SERVER['DOCUMENT_ROOT'] = $root;

require $root . '/' . $page;
