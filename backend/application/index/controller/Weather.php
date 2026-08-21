<?php

namespace app\index\controller;

/**
 * 天气代理（顶栏氛围）：天气反映"使用者本地"而非服务器所在位置。
 *
 * 优先浏览器坐标（lat/lon 参数，来自 Geolocation 授权）；
 * 否则用请求方公网 IP（REMOTE_ADDR）经 ipwho.is 反查城市坐标。
 * 数据源为 wttr.in（免费、无需 key），响应精简后缓存 30 分钟；
 * 上游不可用时返回 data=null，前端自动降级为纯季节动画。
 */
class Weather extends ApiController
{
    /**
     * GET /api/weather?lat=..&lon=..（可选浏览器坐标）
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

        $cacheKey = $isCoord ? 'coord-' . $lat . ',' . $lon : 'client-ip';
        $cacheFile = $this->cacheFile($cacheKey);

        $cached = @file_get_contents($cacheFile);
        if ($cached !== false) {
            $parsed = json_decode($cached, true);
            if (is_array($parsed) && isset($parsed['ts'])
                && time() - (int)$parsed['ts'] < 1800) {
                return $this->ok($parsed['data']);
            }
        }

        $target = '';
        if ($isCoord) {
            $target = urlencode($lat . ',' . $lon);
        } else {
            $target = $this->locateByClientIp();
        }

        if ($target === '') {
            return $this->ok(null, '天气暂不可用');
        }

        $url = 'https://wttr.in/' . $target . '?format=j1';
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
     * 用请求方公网 IP 反查城市坐标（ipwho.is 免费接口）。
     *
     * @return string 坐标串（lat,lon），失败返回空串
     */
    private function locateByClientIp()
    {
        $ip = isset($_SERVER['REMOTE_ADDR'])
            ? trim((string)$_SERVER['REMOTE_ADDR'])
            : '';
        if ($ip === '' || $ip === '127.0.0.1') {
            return '';
        }

        $url = 'https://ipwho.is/' . rawurlencode($ip);
        $ctx = stream_context_create(array(
            'http' => array('timeout' => 6, 'ignore_errors' => true),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        $json = json_decode((string)$raw, true);
        if (!is_array($json) || empty($json['success'])) {
            return '';
        }

        $lat = isset($json['latitude']) ? (float)$json['latitude'] : 0;
        $lon = isset($json['longitude']) ? (float)$json['longitude'] : 0;
        if ($lat == 0 && $lon == 0) {
            return '';
        }

        return number_format($lat, 4, '.', '') . ',' . number_format($lon, 4, '.', '');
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
