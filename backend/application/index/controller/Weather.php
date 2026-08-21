<?php

namespace app\index\controller;

/**
 * 天气代理（顶栏氛围）：优先按浏览器坐标查询，否则按服务器 IP 定位。
 *
 * 数据源为 wttr.in（免费、无需 key），响应精简后缓存 30 分钟；
 * 上游不可用时返回 data=null，前端自动降级为纯季节动画。
 */
class Weather extends ApiController
{
    /**
     * GET /api/weather?lat=..&lon=..（可选坐标）
     *
     * @return mixed
     */
    public function index()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $lat = trim((string)$this->input('lat', ''));
        $lon = trim((string)$this->input('lon', ''));
        $isCoord = $lat !== '' && $lon !== '';

        $cacheFile = $this->cacheFile($isCoord ? $lat . ',' . $lon : 'ip');

        $cached = @file_get_contents($cacheFile);
        if ($cached !== false) {
            $parsed = json_decode($cached, true);
            if (is_array($parsed) && isset($parsed['ts'])
                && time() - (int)$parsed['ts'] < 1800) {
                return $this->ok($parsed['data']);
            }
        }

        $url = 'https://wttr.in/'
            . ($isCoord ? urlencode($lat . ',' . $lon) : '')
            . '?format=j1';

        $ctx = stream_context_create(array(
            'http' => array('timeout' => 8, 'ignore_errors' => true),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        $json = json_decode((string)$raw, true);
        if (!is_array($json)) {
            return $this->ok(null, '天气暂不可用');
        }

        $cond = isset($json['current_condition'][0])
            ? $json['current_condition'][0]
            : array();
        $area = isset($json['nearest_area'][0])
            ? $json['nearest_area'][0]
            : array();

        $data = array(
            'city' => isset($area['areaName'][0]['value'])
                ? (string)$area['areaName'][0]['value'] : '',
            'region' => isset($area['region'][0]['value'])
                ? (string)$area['region'][0]['value'] : '',
            'temp' => isset($cond['temp_C'])
                ? (int)round((float)$cond['temp_C']) : null,
            'code' => isset($cond['weatherCode'])
                ? (int)$cond['weatherCode'] : null,
            'desc' => isset($cond['weatherDesc'][0]['value'])
                ? (string)$cond['weatherDesc'][0]['value'] : '',
        );

        @file_put_contents(
            $cacheFile,
            json_encode(array('ts' => time(), 'data' => $data))
        );

        return $this->ok($data);
    }

    /**
     * @param string $key
     * @return string
     */
    private function cacheFile($key)
    {
        $dir = rtrim(sys_get_temp_dir(), '/\\');
        return $dir . '/meiyile-weather-' . md5($key) . '.json';
    }
}
