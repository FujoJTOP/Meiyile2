<?php

$env = function ($key, $default = null) {
    if (function_exists('app_env')) {
        return app_env($key, $default);
    }

    $value = getenv($key);
    return ($value === false || $value === '') ? $default : $value;
};

return array(
    'type' => 'mysql',
    'hostname' => $env('DB_HOST', '127.0.0.1'),
    'database' => $env('DB_NAME', 'meiyile'),
    'username' => $env('DB_USER', 'meiyile'),
    'password' => $env('DB_PASS', ''),
    'hostport' => $env('DB_PORT', '3306'),
    'dsn' => '',
    'params' => array(),
    'charset' => 'utf8mb4',
    'prefix' => $env('DB_PREFIX', 'myl_'),
    'debug' => function_exists('app_env_bool') ? app_env_bool('APP_DEBUG', false) : false,
    'deploy' => 0,
    'rw_separate' => false,
    'master_num' => 1,
    'slave_no' => '',
    'read_master' => false,
    'fields_strict' => true,
    'resultset_type' => 'array',
    'auto_timestamp' => false,
    'datetime_format' => 'Y-m-d H:i:s',
    'sql_explain' => false,
);
