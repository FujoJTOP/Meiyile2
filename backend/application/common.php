<?php

/**
 * Read an environment value in both Docker style and ThinkPHP .env style.
 *
 * ThinkPHP 5 prefixes values loaded from .env with PHP_. Docker and most
 * process managers expose the unprefixed form, so the foundation accepts both.
 *
 * @param string $key
 * @param mixed $default
 * @return mixed
 */
function app_env($key, $default = null)
{
    $names = array($key, 'PHP_' . $key);

    foreach ($names as $name) {
        $value = getenv($name);
        if ($value !== false && $value !== '') {
            return $value;
        }

        if (isset($_ENV[$name]) && $_ENV[$name] !== '') {
            return $_ENV[$name];
        }
    }

    return $default;
}

/**
 * Read a boolean environment value.
 *
 * @param string $key
 * @param bool $default
 * @return bool
 */
function app_env_bool($key, $default = false)
{
    $value = app_env($key, null);
    if ($value === null) {
        return $default;
    }

    return in_array(
        strtolower((string)$value),
        array('1', 'true', 'yes', 'on'),
        true
    );
}

/**
 * Generate a session-safe random token on old and new PHP runtimes.
 *
 * @param int $bytes
 * @return string
 */
function app_random_token($bytes = 32)
{
    if (function_exists('random_bytes')) {
        return bin2hex(random_bytes($bytes));
    }

    if (function_exists('openssl_random_pseudo_bytes')) {
        $strong = false;
        $random = openssl_random_pseudo_bytes($bytes, $strong);
        if ($random !== false) {
            return bin2hex($random);
        }
    }

    return sha1(uniqid(mt_rand(), true) . microtime(true));
}

/**
 * Check that a browser request came from the current host.
 *
 * The first version used same-origin checks before the CSRF comparison. Keep
 * this small helper in the shared controller layer so new mutation endpoints
 * inherit the same boundary.
 *
 * @return bool
 */
function app_same_origin()
{
    $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim($_SERVER['HTTP_HOST'])) : '';
    if ($host === '') {
        return true;
    }

    foreach (array('HTTP_ORIGIN', 'HTTP_REFERER') as $header) {
        $value = isset($_SERVER[$header]) ? trim($_SERVER[$header]) : '';
        if ($value === '') {
            continue;
        }

        $parts = parse_url($value);
        if (!is_array($parts) || empty($parts['host'])) {
            return false;
        }

        $candidate = strtolower($parts['host']);
        if (!empty($parts['port'])) {
            $candidate .= ':' . $parts['port'];
        }
        if ($candidate !== $host) {
            return false;
        }
    }

    return true;
}

/**
 * API response helpers kept as global functions for legacy controllers.
 *
 * @param mixed $data
 * @param string $msg
 * @param int $code
 * @param int $status
 * @return mixed
 */
function api_success($data = null, $msg = 'ok', $code = 10001, $status = 200)
{
    return \app\common\ApiResponse::success($data, $msg, $code, $status);
}

/**
 * @param string $msg
 * @param int $code
 * @param mixed $data
 * @param int $status
 * @return mixed
 */
function api_error($msg = '请求失败', $code = 4000, $data = null, $status = 200)
{
    return \app\common\ApiResponse::error($msg, $code, $data, $status);
}

/**
 * Legacy-compatible unauthorized response. Application errors remain HTTP
 * 200 by default; callers may opt into a transport-level status when needed.
 *
 * @param string $msg
 * @param mixed $data
 * @param int $status
 * @return mixed
 */
function api_unauthorized($msg = '用户未登录', $data = null, $status = 200)
{
    return \app\common\ApiResponse::unauthorized($msg, $data, $status);
}
