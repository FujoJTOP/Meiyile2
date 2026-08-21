<?php

namespace app\common;

use think\Response;

/**
 * The single JSON envelope used by the API.
 *
 * Legacy clients expect HTTP 200 for application-level failures and inspect
 * the numeric code. The status argument is available for health checks and
 * future endpoints that need a transport-level status as well.
 */
class ApiResponse
{
    const SUCCESS_CODE = 10001;
    const ERROR_CODE = 4000;
    const UNAUTHORIZED_CODE = 5001;

    /**
     * @param int $code
     * @param string $msg
     * @param mixed $data
     * @param int $status
     * @param array $headers
     * @return Response
     */
    public static function make($code, $msg = '', $data = null, $status = 200, $headers = array())
    {
        $payload = array(
            'code' => (int)$code,
            'msg' => (string)$msg,
            'data' => $data,
        );

        $headers = array_merge(
            array('Content-Type' => 'application/json; charset=utf-8'),
            $headers
        );

        return Response::create($payload, 'json', (int)$status, $headers);
    }

    /**
     * @param mixed $data
     * @param string $msg
     * @param int $code
     * @param int $status
     * @return Response
     */
    public static function success($data = null, $msg = 'ok', $code = self::SUCCESS_CODE, $status = 200)
    {
        return self::make($code, $msg, $data, $status);
    }

    /**
     * @param string $msg
     * @param int $code
     * @param mixed $data
     * @param int $status
     * @return Response
     */
    public static function error($msg = '请求失败', $code = self::ERROR_CODE, $data = null, $status = 200)
    {
        return self::make($code, $msg, $data, $status);
    }

    /**
     * @param string $msg
     * @param mixed $data
     * @param int $status
     * @return Response
     */
    public static function unauthorized($msg = '用户未登录', $data = null, $status = 200)
    {
        return self::make(self::UNAUTHORIZED_CODE, $msg, $data, $status);
    }
}
