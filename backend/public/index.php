<?php

// Harden the session before ThinkPHP can start it.
ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    ini_set('session.cookie_secure', '1');
}
if (getenv('SESSION_SECURE') === '1') {
    ini_set('session.cookie_secure', '1');
}
$sessionSameSite = getenv('SESSION_SAMESITE');
if ($sessionSameSite !== false && $sessionSameSite !== '') {
    ini_set('session.cookie_samesite', $sessionSameSite);
}
$sessionName = getenv('SESSION_NAME');
if ($sessionName !== false && $sessionName !== '') {
    session_name($sessionName);
}

$rootPath = dirname(__DIR__) . DIRECTORY_SEPARATOR;
defined('ROOT_PATH') or define('ROOT_PATH', $rootPath);
defined('APP_PATH') or define('APP_PATH', ROOT_PATH . 'application' . DIRECTORY_SEPARATOR);

$runtimePath = getenv('RUNTIME_PATH');
if ($runtimePath === false || $runtimePath === '') {
    $runtimePath = ROOT_PATH . 'runtime' . DIRECTORY_SEPARATOR;
}
defined('RUNTIME_PATH') or define('RUNTIME_PATH', $runtimePath);

if (!is_dir(RUNTIME_PATH)) {
    @mkdir(RUNTIME_PATH, 0775, true);
}

// Allow an explicit origin list for local development and reverse proxies.
$origin = isset($_SERVER['HTTP_ORIGIN']) ? trim($_SERVER['HTTP_ORIGIN']) : '';
$allowedOrigins = getenv('CORS_ORIGINS');
if ($allowedOrigins === false || $allowedOrigins === '') {
    $allowedOrigins = getenv('PHP_CORS_ORIGINS');
}
if ($origin !== '' && $allowedOrigins !== false && $allowedOrigins !== '') {
    $allowed = array_map('trim', explode(',', $allowedOrigins));
    if (in_array('*', $allowed, true) || in_array($origin, $allowed, true)) {
        header('Access-Control-Allow-Origin: ' . $origin);
        header('Access-Control-Allow-Credentials: true');
        header('Vary: Origin');
    }
}
if (isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'OPTIONS') {
    header('Access-Control-Allow-Headers: Content-Type, Authorization, X-CSRF-Token');
    header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
    http_response_code(204);
    exit;
}

$scheme = 'http';
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    $scheme = 'https';
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
    $scheme = strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']);
}
$host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '127.0.0.1';
defined('BASE_URL') or define('BASE_URL', $scheme . '://' . $host);
defined('LOCAL_LOGIN') or define('LOCAL_LOGIN', false);
defined('LOCAL_DEBUG') or define('LOCAL_DEBUG', false);

// The ThinkPHP installer places the framework at thinkphp/. Keep a vendor
// fallback for deployments that install the framework without the installer.
$frameworkStart = ROOT_PATH . 'thinkphp' . DIRECTORY_SEPARATOR . 'start.php';
if (!is_file($frameworkStart)) {
    $autoload = ROOT_PATH . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (is_file($autoload)) {
        require_once $autoload;
    }

    $frameworkCandidates = array(
        ROOT_PATH . 'vendor' . DIRECTORY_SEPARATOR . 'topthink' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'start.php',
        ROOT_PATH . 'vendor' . DIRECTORY_SEPARATOR . 'topthink' . DIRECTORY_SEPARATOR . 'framework' . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'start.php',
    );
    foreach ($frameworkCandidates as $candidate) {
        if (is_file($candidate)) {
            $frameworkStart = $candidate;
            break;
        }
    }
}

if (!is_file($frameworkStart)) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        array(
            'code' => 5031,
            'msg' => 'ThinkPHP framework is not installed; run composer install',
            'data' => null,
        )
    );
    exit;
}

require $frameworkStart;
