<?php

namespace app\index\controller;

/**
 * Session plumbing shared by future authentication modules.
 */
class Session extends ApiController
{
    /**
     * Issue or return the current session CSRF token.
     *
     * @return mixed
     */
    public function csrf()
    {
        return $this->ok(
            array('token' => $this->issueCsrfToken()),
            'ok'
        );
    }

    /**
     * Return the legacy session user shape when a caller is authenticated.
     *
     * @return mixed
     */
    public function me()
    {
        $this->startSession();

        $id = isset($_SESSION['game_manage_admin_id'])
            ? $_SESSION['game_manage_admin_id']
            : (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null);
        if ($id === null || $id === '') {
            return $this->unauthorized();
        }

        $_SESSION['game_manage_last_active'] = time();
        $name = isset($_SESSION['game_manage_name'])
            ? $_SESSION['game_manage_name']
            : (isset($_SESSION['user_name']) ? $_SESSION['user_name'] : '');
        $username = isset($_SESSION['username'])
            ? $_SESSION['username']
            : $name;
        $roleId = isset($_SESSION['role_id']) ? $_SESSION['role_id'] : null;

        return $this->ok(
            array(
                'user' => array(
                    'id' => (string)$id,
                    'username' => (string)$username,
                    'name' => (string)$name,
                    'roleId' => $roleId === null ? null : (int)$roleId,
                ),
            ),
            'ok'
        );
    }

    /**
     * Clear the current session. CSRF is required for state-changing logout.
     *
     * @return mixed
     */
    public function logout()
    {
        $method = isset($_SERVER['REQUEST_METHOD'])
            ? strtoupper($_SERVER['REQUEST_METHOD'])
            : 'GET';
        if ($method !== 'POST') {
            return $this->failure('非法请求', 5001);
        }

        $securityError = $this->securityFailure();
        if ($securityError !== null) {
            return $securityError;
        }

        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();

        return $this->ok(null, '已退出');
    }
}
