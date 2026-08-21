<?php

namespace app\index\controller;

use app\common\ApiResponse;

/**
 * Environment-backed login seam for the foundation.
 *
 * This is deliberately small: once the first user/account model is approved,
 * replace the credential lookup here without changing the client contract.
 */
class Login extends ApiController
{
    /**
     * The separate Vue application owns its login screen. This endpoint keeps
     * a useful API response for probes and legacy redirects.
     *
     * @return mixed
     */
    public function index()
    {
        return $this->ok(
            array(
                'loginPath' => '/login',
                'demoEnabled' => function_exists('app_env_bool')
                    ? app_env_bool('ALLOW_DEMO_LOGIN', false)
                    : false,
            ),
            'ok'
        );
    }

    /**
     * Authenticate the local foundation user.
     *
     * @return mixed
     */
    public function login()
    {
        if (strtoupper(isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET') !== 'POST') {
            return $this->failure('非法请求', ApiResponse::ERROR_CODE);
        }

        // An anonymous login cannot yet own a CSRF token. It still requires a
        // same-origin request and issues a new token immediately on success.
        $securityError = $this->securityFailure(false);
        if ($securityError !== null) {
            return $securityError;
        }

        $username = trim((string)$this->input('username', ''));
        $password = (string)$this->input('password', '');
        if ($username === '' || $password === '') {
            return $this->failure('请输入用户名和密码', 4001);
        }

        $enabled = function_exists('app_env_bool')
            ? app_env_bool('ALLOW_DEMO_LOGIN', false)
            : false;
        if (!$enabled) {
            return $this->failure('登录用户模型尚未配置', 5010);
        }

        $expectedUsername = function_exists('app_env')
            ? (string)app_env('DEMO_USERNAME', 'demo')
            : 'demo';
        $expectedPassword = function_exists('app_env')
            ? (string)app_env('DEMO_PASSWORD', 'demo')
            : 'demo';

        $usernameMatches = function_exists('hash_equals')
            ? hash_equals($expectedUsername, $username)
            : $expectedUsername === $username;
        $passwordMatches = $this->verifyPassword($password, $expectedPassword);
        if (!$usernameMatches || !$passwordMatches) {
            return $this->failure('账号或密码错误', 4002);
        }

        $this->startSession();
        session_regenerate_id(true);

        $csrfToken = function_exists('app_random_token')
            ? app_random_token(32)
            : sha1(uniqid(mt_rand(), true));
        $_SESSION['csrf_token'] = $csrfToken;
        $_SESSION['game_manage_admin_id'] = 'local-demo';
        $_SESSION['game_manage_name'] = $username;
        $_SESSION['username'] = $username;
        $_SESSION['role_id'] = 1;
        $_SESSION['game_manage_last_active'] = time();

        return $this->ok(
            array(
                'accessToken' => null,
                'session' => true,
                'user' => array(
                    'id' => 'local-demo',
                    'username' => $username,
                    'name' => $username,
                    'roleId' => 1,
                    'roleName' => '平台管理员',
                ),
                'csrfToken' => $csrfToken,
            ),
            '登录成功'
        );
    }

    /**
     * Support either a plain local password or a password_hash value.
     *
     * @param string $password
     * @param string $expected
     * @return bool
     */
    private function verifyPassword($password, $expected)
    {
        if (function_exists('password_verify') && strpos($expected, '$') === 0) {
            return password_verify($password, $expected);
        }

        return function_exists('hash_equals')
            ? hash_equals($expected, $password)
            : $expected === $password;
    }
}
