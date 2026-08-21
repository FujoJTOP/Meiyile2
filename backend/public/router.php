<?php

// PHP's built-in server calls this file for every request.
$path = parse_url(
    isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/',
    PHP_URL_PATH
);
$path = $path ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

if (!isset($_SERVER['PATH_INFO'])) {
    $_SERVER['PATH_INFO'] = $path;
}

require __DIR__ . DIRECTORY_SEPARATOR . 'index.php';
