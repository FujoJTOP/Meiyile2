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

/**
 * 适用价格类型：键为 myl_product 的价格字段名，值是界面显示名。
 *
 * 单位信息的「适用价格」与商品信息的价格体系共用这一份定义：业务方
 * （如后续的销售单）拿到单位的 price_type 后，直接取商品行上同名字段
 * 的价格即可。参考成本/最近折后进价属于成本口径，不参与对外售价选择。
 *
 * @return array<string,string>
 */
function app_apply_price_types()
{
    return array(
        'retail_price' => '零售价',
        'transfer_price' => '调拨价',
        'counter_price' => '上柜价',
        'member_price' => '会员价',
        'delivery_price' => '配送价',
        'min_price' => '最低售价',
        'factory_price_xd' => '出厂价（雪帝）',
        'second_station_price_xd' => '二级站价（雪帝）',
        'factory_price' => '出厂价',
        'fresh_price' => '鲜果价',
    );
}
