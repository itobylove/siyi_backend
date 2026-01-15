<?php
declare(strict_types=1);

use support\Db;
use support\Response;
use exception\BusinessException;

/**
 * 原生SQL查询
 * @param string $sql SQL语句
 * @param array $params 绑定参数
 * @param bool $one 是否返回单条数据
 * @param ?string $keyBy 索引字段，某个字段当下标为键
 * @param string $db 数据库 默认为database配置的默认数据库
 * @return array 返回数据
 */
function select(string $sql, array $params = [], bool $one = false, ?string $keyBy = null, string $db = ''): array
{
    $db = $db === '' ? config('database.default') : $db;// 默认数据库
    $data = array_map(fn($item) => (array)$item, Db::connection($db)->select($sql, $params));// 查询数据
    $data = $keyBy && !empty($data) && $one !== true ? array_column($data, null, $keyBy) : $data;// 索引转换
    if (empty($data)) return [];
    if ($one) return reset($data);
    return $data;
}

/**
 * 响应数据
 * @param mixed $data
 * @param string $msg
 * @param int $code
 * @return Response
 */
function show(mixed $data, string $msg, int $code): Response
{
    $request = request();
    return new Response(200, [
        'x-api-key' => $request->user->token ?? '',
        'x-api-time' => empty($request->user->expire_time) ? 0 : strtotime($request->user->expire_time),
        'x-api-uuid' => $request->header('x-api-uuid'),
        'Content-Type' => 'application/json',
    ], json_encode(
        ['code' => $code, 'message' => trans($msg), 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
    ));
}

/**
 * 成功
 * @param mixed $data 数据
 * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param bool $back true 返回数组，false 返回响应
 * @return Response|array
 */
function success(mixed $data = true, string|int $msgOrCode = '', string|int $codeOrMsg = BusinessException::CODE_SUCCESS, bool $back = false): Response|array
{
    $code = is_int($msgOrCode) ? $msgOrCode : (is_int($codeOrMsg) ? $codeOrMsg : BusinessException::CODE_SUCCESS);
    $msg = BusinessException::getMsg($code, is_int($msgOrCode) ? (is_int($codeOrMsg) ? '' : $codeOrMsg) : $msgOrCode);
    return $back ? [$msg, $code, $data] : show($data, $msg, $code);
}

/**
 * 提示
 * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param mixed $data 数据
 * @param bool $back true 返回数组，false 响应
 * @return Response|array
 */
function info(string|int $msgOrCode = '', string|int $codeOrMsg = BusinessException::CODE_INFO, mixed $data = true, bool $back = false): Response|array
{
    $code = is_int($msgOrCode) ? $msgOrCode : (is_int($codeOrMsg) ? $codeOrMsg : BusinessException::CODE_INFO);
    $msg = BusinessException::getMsg($code, is_int($msgOrCode) ? (is_int($codeOrMsg) ? '' : $codeOrMsg) : $msgOrCode);
    return $back ? [$msg, $code, $data] : show($data, $msg, $code);
}

/**
 * 警告
 * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param mixed $data 数据
 * @param bool $back true 返回数组，false 响应
 * @return Response|array
 */
function warning(string|int $msgOrCode = '', string|int $codeOrMsg = BusinessException::CODE_WARNING, mixed $data = true, bool $back = false): Response|array
{
    $code = is_int($msgOrCode) ? $msgOrCode : (is_int($codeOrMsg) ? $codeOrMsg : BusinessException::CODE_WARNING);
    $msg = BusinessException::getMsg($code, is_int($msgOrCode) ? (is_int($codeOrMsg) ? '' : $codeOrMsg) : $msgOrCode);
    return $back ? [$msg, $code, $data] : show($data, $msg, $code);
}

/**
 * 错误
 * @param string|int $msgOrCode 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param string|int $codeOrMsg 如果是字符串就是提示信息，如果是整型数字就是错误代码
 * @param mixed $data 数据
 * @param bool $back true 返回数组，false 响应
 * @return Response|array
 */
function error(string|int $msgOrCode = '', string|int $codeOrMsg = BusinessException::CODE_ERROR, mixed $data = false, bool $back = false): Response|array
{
    $code = is_int($msgOrCode) ? $msgOrCode : (is_int($codeOrMsg) ? $codeOrMsg : BusinessException::CODE_ERROR);
    $msg = BusinessException::getMsg($code, is_int($msgOrCode) ? (is_int($codeOrMsg) ? '' : $codeOrMsg) : $msgOrCode);
    return $back ? [$msg, $code, $data] : show($data, $msg, $code);
}