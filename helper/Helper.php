<?php
declare(strict_types=1);

namespace helper;

class Helper
{
    /**
     * 判断变量是否是数字
     *
     * @param mixed $var 要判断的值
     * @param bool $allowE 是否允许科学计数法（默认不允许）
     * @return bool
     */
    static function is_numeric(mixed $var, bool $allowE = false): bool
    {
        $preg = $allowE ? '/^[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?$/' : '/^[+-]?(\d+(\.\d*)?|\.\d+)$/';
        return is_int($var) || is_float($var) || (is_string($var) && preg_match($preg, $var));
    }


    /**
     * 判断是否为空
     * <code>
     * <?php
     *  Helper::isEmpty(0); // true 不传参数，同PHP的empty方法
     *  Helper::isEmpty(0, false); // false 0不为空
     *  Helper::isEmpty(0, true); // true 0为空
     *  Helper::isEmpty('', ['0',0,'',null,false]); // false    自定义排除
     *
     * ?>
     * </code>
     *
     * @param mixed $value
     * @param bool|array $ignore bool:是否忽略数字0，array:忽略的值
     * @return bool
     */
    static function isEmpty(mixed $value, bool|array $ignore = true): bool
    {
        // 如果 $ignore 是布尔值且 $value 是数字且为空，直接返回 $ignore
        if (is_bool($ignore) && is_numeric($value) && empty($value)) {
            return $ignore;
        }
        // 如果 $ignore 是数组，检查 $value 是否在 $ignore 列表中
        return empty($value) && !(is_array($ignore) && in_array($value, $ignore, true));
    }


    /**
     * json_encode（增加兼容字符串和null）
     *
     * @param $data
     * @return string
     */
    static function json_encode($data): string
    {
        return is_string($data) ? $data : ((string)json_encode(is_null($data) ? [] : $data, JSON_UNESCAPED_UNICODE));
    }

    /**
     * json_decode（增加兼容array和null）
     *
     * @param mixed $data
     * @return array
     */
    static function json_decode(mixed $data): array
    {
        return is_array($data) ? $data : (array)json_decode($data ?? '', true);
    }

    /**
     * 字符串去除首尾字符（支持数组）
     *
     * @param mixed $var
     * @param string $charList
     * @return string|array
     */
    public static function trim(mixed $var, string $charList = " \t\n\r\0\x0B"): array|string
    {
        // 如果数据是数组，则循环
        if (is_array($var)) {
            return array_map(fn($value) => self::trim($value, $charList), $var);
        }
        // 如果是字符串，则去除首尾字符，否则原样返回
        return is_string($var) ? trim($var, $charList) : (string)$var;
    }

}
