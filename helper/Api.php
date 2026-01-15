<?php
declare(strict_types=1);

namespace helper;


class Api
{

    /**
     * 获取IP信息
     *
     * @param $ip
     * @return array
     */
    static function getIpInfo($ip = null): array
    {
        $key = config('weixin.QQ_MAP_KEY');
        $url = 'https://apis.map.qq.com/ws/location/v1/ip';
        $ip = $ip ?: request()->getRealIp();
        $result = self::get($url, ['key' => $key, 'ip' => $ip], 86400 * 30, ['Referer:https://www.ltepcb.com']);
        return [
            'ip' => $result['result']['ip'] ?? '',
            'location' => trim(Arr::toString(Arr::pick($result['result']['ad_info'] ?? [], ['nation', 'province', 'city', 'district']), ' ')),
        ];
    }

    /**
     * 上传文件
     * @param string $url 请求地址
     * @param mixed $array 要上传的文件
     *                             string 文件路径
     *                             object 文件名=>文件路径
     *                             array 文件信息，数组元素可以是文件路径字符串或文件名=>文件路径的关联数组
     * @param mixed $options 配置项
     * @return array|string 响应数据
     */
    public static function upload(string $url, mixed $array, mixed $options): array|string
    {
        // 初始化 cURL 会话
        $ch = curl_init();

        // 请求头配置
        $headers = $options['headers'] ?? [];

        // 设置 cURL 选项
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);

        // 文件上传数组
        $files = [];

        // 判断上传文件的类型
        if (is_string($array)) {
            // 情况 1: 单个文件路径
            $files['file'] = new \CURLFile($array);
        } elseif (is_array($array)) {
            // 情况 3: 数组，数组元素可以是文件路径或文件名=>文件路径

            foreach ($array as $key => $file) {
                if (is_string($file)) {
                    // 情况 1: 数组元素为文件路径
                    $files[$key] = new \CURLFile($file);
                } elseif (is_array($file)) {
                    // 情况 2: 数组元素为文件名 => 文件路径
                    foreach ($file as $fileName => $filePath) {
                        $files[$fileName] = new \CURLFile($filePath);
                    }
                }
            }
        } elseif (is_object($array)) {
            // 情况 2: 文件名 => 文件路径的对象
            foreach ($array as $fileName => $filePath) {
                $files[$fileName] = new \CURLFile($filePath);
            }
        }

        // 设置文件上传
        curl_setopt($ch, CURLOPT_POSTFIELDS, $files);

        // 设置额外的配置项（如超时时间、请求头等）
        if (isset($options['timeout'])) {
            curl_setopt($ch, CURLOPT_TIMEOUT, $options['timeout']);
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        // 执行 cURL 请求
        $response = curl_exec($ch);

        // 检查是否有错误
        if ($response === false) {
            $error = curl_error($ch);
            curl_close($ch);
            return ['error' => $error];
        }

        // 关闭 cURL 会话
        curl_close($ch);

        // 返回响应数据
        return json_decode($response, true) ?: $response;
    }

}
