<?php
declare(strict_types=1);

namespace app\service;

use exception\BusinessException;

class Http
{
    /**
     * 生成带参数的URL
     * @param string $url 基础URL
     * @param array $params 参数数组
     * @return string 完整的URL
     */
    static function buildUrl(string $url, array $params = []): string
    {
        if (empty($params)) return $url;
        $parsedUrl = parse_url($url);//解析URL中是否已存在参数
        if (isset($parsedUrl['query'])) { //如果URL已有参数，合并参数
            parse_str($parsedUrl['query'], $existingParams);
            $params = array_merge($existingParams, $params);
        }
        $queryString = http_build_query($params); //构建查询字符串
        $scheme = isset($parsedUrl['scheme']) ? $parsedUrl['scheme'] . '://' : ''; //协议
        $host = $parsedUrl['host'] ?? ''; //域名
        $port = isset($parsedUrl['port']) ? ':' . $parsedUrl['port'] : ''; //端口
        $path = $parsedUrl['path'] ?? '';//路径
        $fragment = isset($parsedUrl['fragment']) ? '#' . $parsedUrl['fragment'] : ''; //锚点
        $separator = str_contains($url, '?') === false ? '?' : '&'; //如果有查询参数，添加问号
        if (isset($parsedUrl['query'])) {
            $url = $scheme . $host . $port . $path . '?' . $queryString . $fragment; //替换原有查询参数
        } else {
            $url .= $separator . $queryString; //追加查询参数
        }
        return $url;
    }

    /**
     * 发送 GET 请求
     * @param string $url 请求的 URL
     * @param array $data 请求的查询参数（会自动转换为 URL 参数）
     * @param array $headers 请求的头部（可选）
     * @return array 返回响应内容
     */
    static function get(string $url, array $data = [], array $headers = []): array
    {
        return self::sendRequest(self::buildUrl($url, $data), 'GET', [], $headers);
    }

    /**
     * 发送 POST 请求
     * @param string $url 请求的 URL
     * @param array $data 请求的表单参数
     * @param array $headers 请求的头部（可选）
     * @return array 返回响应内容
     */
    static function post(string $url, array $data = [], array $headers = []): array
    {
        return self::sendRequest(self::buildUrl($url), 'POST', $data, $headers);
    }

    /**
     * 发送 HTTP 请求
     * @param string $url 请求的 URL
     * @param string $method 请求的方法（GET/POST）
     * @param array $data 请求的参数
     * @param array $headers 请求的头部（可选）
     * @return array 返回响应内容
     */
    private static function sendRequest(string $url, string $method = 'GET', array $data = [], array $headers = []): array
    {
        $ch = curl_init();// 初始化 cURL
        if ($method === 'POST') { // 设置请求方法和请求参数
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        } else {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
        }
        // 设置请求 URL 和请求头
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        // 设置请求头
        if (!empty($headers)) curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        // 执行请求并获取响应
        $response = curl_exec($ch);
        // 检查是否有错误
        if (curl_errno($ch)) throw new BusinessException('curl请求出错：' . curl_error($ch));
        // 关闭
        curl_close($ch);
        return json_decode($response, true);
    }
}