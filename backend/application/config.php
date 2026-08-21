<?php

$appDebug = function_exists('app_env_bool') ? app_env_bool('APP_DEBUG', false) : false;
$timezone = function_exists('app_env') ? app_env('APP_TIMEZONE', 'Asia/Shanghai') : 'Asia/Shanghai';
$runtimePath = function_exists('app_env') ? app_env('RUNTIME_PATH', '') : '';

if ($runtimePath === '') {
    $runtimePath = defined('RUNTIME_PATH')
        ? RUNTIME_PATH
        : dirname(APP_PATH) . DIRECTORY_SEPARATOR . 'runtime' . DIRECTORY_SEPARATOR;
}

return array(
    // Application
    'app_debug' => $appDebug,
    'app_trace' => false,
    'app_status' => '',
    'app_multi_module' => true,
    'auto_bind_module' => false,
    'root_namespace' => array(),
    'extra_file_list' => array(THINK_PATH . 'helper' . EXT),
    'default_return_type' => 'json',
    'default_ajax_return' => 'json',
    'default_jsonp_handler' => 'jsonpReturn',
    'var_jsonp_handler' => 'callback',
    'default_timezone' => $timezone,
    'lang_switch_on' => false,
    'default_filter' => '',
    'default_lang' => 'zh-cn',
    'class_suffix' => false,
    'controller_suffix' => false,

    // Modules
    'default_module' => 'index',
    'deny_module_list' => array('common'),
    'default_controller' => 'Health',
    'default_action' => 'index',
    'default_validate' => '',
    'empty_controller' => 'Error',
    'action_suffix' => '',
    'controller_auto_search' => false,

    // URLs and routes
    'var_pathinfo' => 's',
    'pathinfo_fetch' => array('ORIG_PATH_INFO', 'REDIRECT_PATH_INFO', 'REDIRECT_URL'),
    'pathinfo_depr' => '/',
    'url_html_suffix' => '',
    'url_common_param' => false,
    'url_param_type' => 0,
    'url_route_on' => true,
    'route_complete_match' => false,
    'route_config_file' => array('route'),
    'route_check_cache' => false,
    'url_route_must' => true,
    'url_domain_deploy' => false,
    'url_domain_root' => '',
    'url_convert' => true,
    'url_controller_layer' => 'controller',
    'var_method' => '_method',
    'var_ajax' => '_ajax',
    'var_pjax' => '_pjax',
    'request_cache' => false,
    'request_cache_expire' => null,
    'request_cache_except' => array(),

    // No server-side templates are needed by the API foundation.
    'template' => array(
        'type' => 'Think',
        'auto_rule' => 1,
        'view_path' => '',
        'view_suffix' => 'html',
        'view_depr' => DS,
        'tpl_begin' => '{',
        'tpl_end' => '}',
        'taglib_begin' => '{',
        'taglib_end' => '}',
    ),
    'view_replace_str' => array(),
    'dispatch_success_tmpl' => THINK_PATH . 'tpl' . DS . 'dispatch_jump.tpl',
    'dispatch_error_tmpl' => THINK_PATH . 'tpl' . DS . 'dispatch_jump.tpl',
    'exception_tmpl' => THINK_PATH . 'tpl' . DS . 'think_exception.tpl',
    'error_message' => '页面错误，请稍后再试',
    'show_error_msg' => $appDebug,
    'exception_handle' => '',

    // Runtime
    'log' => array(
        'type' => 'File',
        'path' => rtrim($runtimePath, DS) . DS . 'log' . DS,
        'level' => array(),
    ),
    'trace' => array('type' => 'Html'),
    'cache' => array(
        'type' => 'File',
        'path' => rtrim($runtimePath, DS) . DS . 'cache' . DS,
        'prefix' => '',
        'expire' => 0,
    ),

    // Session and cookies
    'session' => array(
        'id' => '',
        'var_session_id' => '',
        'prefix' => 'meiyile',
        'type' => '',
        'auto_start' => false,
        'expire' => 7200,
    ),
    'cookie' => array(
        'prefix' => '',
        'expire' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => function_exists('app_env_bool') ? app_env_bool('SESSION_SECURE', false) : false,
        'httponly' => true,
        'setcookie' => true,
    ),
    'paginate' => array(
        'type' => 'bootstrap',
        'var_page' => 'page',
        'list_rows' => 15,
    ),
);
