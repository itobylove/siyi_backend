<?php
declare(strict_types=1);

namespace exception;

use helper\Api;
use Webman\Http\Request;
use Webman\Http\Response;

class BusinessException extends \support\BusinessException
{
    use ExceptionCode;

    /**
     * 获取环境数据
     * @return array
     */
    static function getEnvData(): array
    {
        $request = request();
        $user = $request->user ?? [];
        $ip = $request->getRealIp();
        return array_filter([
            'ip' => $ip,
            'location' => Api::getIpInfo($ip)['location'] ?? '',
            'ua' => $request->header('user-agent') ?? '',
            'post' => $_POST ?? [],
            'time' => date('Y-m-d H:i:s'),
            'url' => $request->url(true), // 获取当前URL
            'refer' => $request->header('referer') ?? '' . $request->header('x-api-page') ?? '',
            'uuid' => $request->header('x-api-uuid') ?? '',
            'user' => $user ? ($user['nickname'] . '(' . $user['username'] . ')') : '',
        ]);
    }

    /**
     * 获取调用栈
     * @param int $limit
     * @return array
     */
    static function getTraceData(int $limit = 0): array
    {
        ob_start();
        debug_print_backtrace(0, $limit);
        $trace = str_replace(dirname(__DIR__, 2), '', ob_get_clean());
        return array_filter(explode("\n", $trace));
    }

    /**
     * 根据错误码获取中文描述
     * @param int $code 错误码
     * @param string $default 默认提示信息
     * @return string 中文描述
     */
    static function getMsg(int $code, string $default = ''): string
    {
        $msg = config("errors.{$code}")['msg'] ?? '';
        $default = $msg === '' ? ($default ?: '') : ($default ? "，{$default}" : '');
        return $msg . $default;
    }

    /**
     * 提示
     * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
     * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
     * @param mixed $data 附加数据
     * @return self
     */
    static function info(string|int $msgOrCode = '', string|int $codeOrMsg = self::CODE_INFO, mixed $data = true): self
    {
        [$msg, $code] = info($msgOrCode, $codeOrMsg, back: true);
        return (new static($msg, $code))->setData($data);
    }

    /**
     * 警告
     * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
     * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
     * @param mixed $data
     * @return self
     */
    static function warning(string|int $msgOrCode = '', string|int $codeOrMsg = self::CODE_WARNING, mixed $data = true): self
    {
        [$msg, $code] = warning($msgOrCode, $codeOrMsg, back: true);
        return (new static($msg, $code))->setData($data);
    }

    /**
     * 错误
     * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
     * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
     * @param mixed $data
     * @return self
     */
    static function error(string|int $msgOrCode = '', string|int $codeOrMsg = self::CODE_ERROR, mixed $data = false): self
    {
        [$msg, $code] = error($msgOrCode, $codeOrMsg, back: true);
        return (new static($msg, $code))->setData($data);
    }

    /**
     * 附加数据
     * @param mixed $data
     * @return self
     */
    function setData(mixed $data = ''): self
    {
        $this->data = $data;
        return $this;
    }

    /**
     * 渲染输出错误
     * @param Request $request
     * @return Response
     */
    function render(Request $request): Response
    {
        //if ($request->expectsJson()) {} 不考虑普通页面，只考虑API返回Json
        return show($this->data, $this->getMessage(), $this->getCode());
    }
}
