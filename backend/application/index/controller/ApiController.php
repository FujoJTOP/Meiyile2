<?php

namespace app\index\controller;

use app\common\ApiResponse;
use think\Controller;

/**
 * Shared API controller primitives.
 *
 * This class intentionally contains infrastructure only. Domain controllers
 * can inherit it as the business modules are introduced.
 */
class ApiController extends Controller
{
    private $payloadCache;

    /**
     * Return merged query, form, and JSON request data.
     *
     * JSON values win over form values, matching the legacy backend.
     *
     * @return array
     */
    protected function payload()
    {
        if ($this->payloadCache !== null) {
            return $this->payloadCache;
        }

        $payload = array();
        $request = request();
        if ($request) {
            $params = $request->param();
            if (is_array($params)) {
                $payload = $params;
            }
        }

        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $json = json_decode($raw, true);
            if (is_array($json)) {
                $payload = array_merge($payload, $json);
            }
        }

        $this->payloadCache = $payload;
        return $payload;
    }

    /**
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    protected function input($key, $default = null)
    {
        $payload = $this->payload();
        return array_key_exists($key, $payload) ? $payload[$key] : $default;
    }

    /**
     * Named `ok` because think\Controller::success is a redirect helper with
     * an incompatible, framework-fixed signature.
     *
     * @param mixed $data
     * @param string $msg
     * @return mixed
     */
    protected function ok($data = null, $msg = 'ok')
    {
        return ApiResponse::success($data, $msg);
    }

    /**
     * @param string $msg
     * @param int $code
     * @param mixed $data
     * @param int $status
     * @return mixed
     */
    protected function failure($msg = '请求失败', $code = ApiResponse::ERROR_CODE, $data = null, $status = 200)
    {
        return ApiResponse::error($msg, $code, $data, $status);
    }

    /**
     * @param string $msg
     * @param mixed $data
     * @param int $status
     * @return mixed
     */
    protected function unauthorized($msg = '用户未登录', $data = null, $status = 200)
    {
        return ApiResponse::unauthorized($msg, $data, $status);
    }

    /**
     * Start the PHP session exactly once.
     *
     * @return void
     */
    protected function startSession()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    /**
     * @return string
     */
    protected function issueCsrfToken()
    {
        $this->startSession();

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = function_exists('app_random_token')
                ? app_random_token(32)
                : sha1(uniqid(mt_rand(), true));
        }

        return (string)$_SESSION['csrf_token'];
    }

    /**
     * Validate the CSRF header against the current session.
     *
     * @return bool
     */
    protected function verifyCsrfToken()
    {
        $this->startSession();
        $headerToken = isset($_SERVER['HTTP_X_CSRF_TOKEN'])
            ? (string)$_SERVER['HTTP_X_CSRF_TOKEN']
            : '';
        $sessionToken = isset($_SESSION['csrf_token'])
            ? (string)$_SESSION['csrf_token']
            : '';

        if ($headerToken === '' || $sessionToken === '') {
            return false;
        }

        if (function_exists('hash_equals')) {
            return hash_equals($sessionToken, $headerToken);
        }

        return $sessionToken === $headerToken;
    }

    /**
     * @return bool
     */
    protected function isMutationRequest()
    {
        $method = isset($_SERVER['REQUEST_METHOD'])
            ? strtoupper($_SERVER['REQUEST_METHOD'])
            : 'GET';

        return in_array($method, array('POST', 'PUT', 'PATCH', 'DELETE'), true);
    }

    /**
     * Apply the shared same-origin and CSRF checks to a mutation request.
     *
     * @return mixed|null
     */
    protected function securityFailure($requireCsrf = true)
    {
        if (function_exists('app_same_origin') && !app_same_origin()) {
            return $this->failure('非法请求来源', ApiResponse::UNAUTHORIZED_CODE);
        }

        if ($requireCsrf && $this->isMutationRequest() && !$this->verifyCsrfToken()) {
            return $this->failure('安全校验失败', ApiResponse::UNAUTHORIZED_CODE);
        }

        return null;
    }

    /**
     * Reject a request when no admin session exists. Mirrors the first
     * version's NewBack behavior: HTTP 200 with code 5001.
     *
     * @return mixed|null
     */
    protected function authFailure()
    {
        $this->startSession();
        $adminId = isset($_SESSION['game_manage_admin_id'])
            ? $_SESSION['game_manage_admin_id']
            : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
        if ($adminId === null || $adminId === '') {
            return $this->unauthorized();
        }

        return null;
    }

    /**
     * Current admin identity for audit columns (创建人/修改人).
     *
     * @return string
     */
    protected function currentAdminName()
    {
        $this->startSession();
        foreach (array('game_manage_name', 'username', 'user_name') as $key) {
            if (!empty($_SESSION[$key])) {
                return (string)$_SESSION[$key];
            }
        }

        return '';
    }
}
