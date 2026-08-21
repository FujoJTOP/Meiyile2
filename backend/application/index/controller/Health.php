<?php

namespace app\index\controller;

use app\common\ApiResponse;

/**
 * Operational endpoints with no domain dependencies.
 */
class Health extends ApiController
{
    /**
     * Liveness probe.
     *
     * @return mixed
     */
    public function index()
    {
        return $this->live();
    }

    /**
     * @return mixed
     */
    public function live()
    {
        $name = function_exists('app_env') ? app_env('APP_NAME', 'meiyile-api') : 'meiyile-api';
        $version = function_exists('app_env') ? app_env('APP_VERSION', '0.1.0') : '0.1.0';
        $environment = function_exists('app_env') ? app_env('APP_ENV', 'local') : 'local';

        return $this->ok(
            array(
                'status' => 'ok',
                'service' => $name,
                'version' => $version,
                'environment' => $environment,
                'php' => PHP_VERSION,
                'timestamp' => gmdate('c'),
            ),
            'ok'
        );
    }

    /**
     * Readiness probe. Database access is opt-in so liveness works before
     * credentials and migrations exist.
     *
     * @return mixed
     */
    public function ready()
    {
        $checks = array(
            'php' => array(
                'status' => 'ok',
                'version' => PHP_VERSION,
            ),
        );
        $ready = true;
        $checkDatabase = function_exists('app_env_bool')
            ? app_env_bool('HEALTH_CHECK_DB', false)
            : false;

        if (!$checkDatabase) {
            $checks['database'] = array('status' => 'skipped');
        } else {
            try {
                \think\Db::query('SELECT 1');
                $checks['database'] = array('status' => 'ok');
            } catch (\Exception $exception) {
                $ready = false;
                $checks['database'] = array(
                    'status' => 'error',
                    'message' => 'database unavailable',
                );
            }
        }

        $data = array(
            'status' => $ready ? 'ready' : 'degraded',
            'checks' => $checks,
            'timestamp' => gmdate('c'),
        );

        if (!$ready) {
            return ApiResponse::make(5030, '依赖服务不可用', $data, 503);
        }

        return $this->ok($data, 'ready');
    }
}
