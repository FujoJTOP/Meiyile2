<?php

namespace app\index\controller;

/**
 * 天气代理（顶栏氛围）：天气反映"使用者本地"且为中文市名。
 *
 * - 中文省/市：pconline IP 库按用户公网 IP 反查（免费、无 key、GBK 转码）
 * - 天气坐标：浏览器坐标（lat/lon 参数）优先，否则 ipwho.is 按用户 IP 定位
 * - 天气数据：wttr.in（免费、无需 key），响应精简后缓存 30 分钟
 * - 任一关键上游不可用：返回 data=null，前端自动降级为纯季节动画
 */
class Weather extends ApiController
{
    /** wttr.in weatherCode -> 中文描述 */
    private $codeZh = array(
        113 => '晴',
        116 => '多云',
        119 => '阴',
        122 => '阴',
        143 => '雾',
        176 => '小雨',
        179 => '小雪',
        182 => '雨夹雪',
        185 => '冻雨',
        200 => '雷阵雨',
        227 => '小雪',
        230 => '大雪',
        248 => '雾',
        260 => '冻雾',
        263 => '小雨',
        266 => '小雨',
        281 => '冻雨',
        284 => '冻雨',
        293 => '小雨',
        296 => '小雨',
        299 => '中雨',
        302 => '中雨',
        305 => '大雨',
        308 => '大雨',
        311 => '冻雨',
        314 => '冻雨',
        317 => '雨夹雪',
        320 => '雨夹雪',
        323 => '小雪',
        326 => '小雪',
        329 => '中雪',
        332 => '中雪',
        335 => '大雪',
        338 => '大雪',
        350 => '冻雨',
        353 => '阵雨',
        356 => '中阵雨',
        359 => '大阵雨',
        362 => '雨夹雪',
        365 => '雨夹雪',
        368 => '小雪',
        371 => '中雪',
        374 => '冻雨',
        377 => '冻雨',
        386 => '雷阵雨',
        389 => '雷雨',
        392 => '雷阵雪',
        395 => '雷雨',
    );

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

        $ip = isset($_SERVER['REMOTE_ADDR'])
            ? trim((string)$_SERVER['REMOTE_ADDR'])
            : '';

        $cacheKey = ($isCoord ? 'coord-' . $lat . ',' . $lon : 'client-ip')
            . '-' . $ip;
        $cacheFile = $this->cacheFile($cacheKey);

        $cached = @file_get_contents($cacheFile);
        if ($cached !== false) {
            $parsed = json_decode($cached, true);
            if (is_array($parsed) && isset($parsed['ts'])
                && time() - (int)$parsed['ts'] < 1800) {
                return $this->ok($parsed['data']);
            }
        }

        // 中文省/市（用户 IP）
        $cityZh = $this->cityByIp($ip);
        if ($cityZh === '') {
            return $this->ok(null, '天气暂不可用');
        }

        // 天气坐标：浏览器坐标优先，否则用户 IP 定位
        $target = '';
        if ($isCoord) {
            $target = urlencode($lat . ',' . $lon);
        } else {
            $target = $this->coordByIp($ip);
            if ($target === '') {
                // 坐标拿不到时退回按中文市名查询
                $target = urlencode($cityZh);
            }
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
        $code = isset($cond['weatherCode'])
            ? (int)$cond['weatherCode'] : null;

        $data = array(
            'city' => $cityZh,
            'region' => $this->provinceByIp($ip),
            'temp' => isset($cond['temp_C'])
                ? (int)round((float)$cond['temp_C']) : null,
            'code' => $code,
            'code_zh' => $code !== null && isset($this->codeZh[$code])
                ? $this->codeZh[$code] : '',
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
     * pconline IP 库：返回中文市名（如"衡阳市"），失败返回空串。
     *
     * @param string $ip
     * @return string
     */
    private function cityByIp($ip)
    {
        $info = $this->pconline($ip);
        return isset($info['city']) ? (string)$info['city'] : '';
    }

    /**
     * pconline IP 库：返回中文省名（如"湖南省"），失败返回空串。
     *
     * @param string $ip
     * @return string
     */
    private function provinceByIp($ip)
    {
        $info = $this->pconline($ip);
        return isset($info['pro']) ? (string)$info['pro'] : '';
    }

    /**
     * ipwho.is：按用户 IP 返回坐标串（lat,lon），失败返回空串。
     *
     * @param string $ip
     * @return string
     */
    private function coordByIp($ip)
    {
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

        return number_format($lat, 4, '.', '')
            . ',' . number_format($lon, 4, '.', '');
    }

    /**
     * 调用 pconline 中文 IP 库（返回 GBK，转码为 UTF-8 数组）。
     *
     * @param string $ip
     * @return array
     */
    private function pconline($ip)
    {
        if ($ip === '' || $ip === '127.0.0.1') {
            return array();
        }

        $url = 'https://whois.pconline.com.cn/ipJson.jsp?ip='
            . rawurlencode($ip) . '&json=true';
        $ctx = stream_context_create(array(
            'http' => array('timeout' => 6, 'ignore_errors' => true),
        ));
        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false || trim($raw) === '') {
            return array();
        }

        // pconline 返回 GBK 编码；iconv 失败时原样解析
        $utf8 = @iconv('GBK', 'UTF-8//IGNORE', $raw);
        $json = json_decode($utf8 !== false ? $utf8 : $raw, true);

        return is_array($json) ? $json : array();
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
