<?php
declare(strict_types=1);

namespace helper;

use Random\RandomException;
use support\BusinessException;

class Str
{


    /**
     * 将下划线分割的字符串转换为首字母大写的驼峰命名
     *
     * @param       $string
     * @param array $replace
     * @return string
     */
    static function underscoreToCamelCase($string, array $replace = ['Siyi', ' ']): string
    {
        return str_replace($replace, '', ucwords(str_replace('_', ' ', $string)));
    }

    /**
     * 提取注释中的标题和描述
     * @param string $docComment
     * @return string[]
     */
    static function extractTitleAndDesc(string $docComment): array
    {
        $result = ['title' => '', 'remark' => ''];
        // 匹配 title: 开头的内容
        if (preg_match('/title:([^\n\r]*)/', $docComment, $titleMatches)) {
            $result['title'] = trim($titleMatches[1]);
        }
        // 匹配 remark: 开头的内容
        if (preg_match('/remark:([^\n\r]*)/', $docComment, $descMatches)) {
            $result['remark'] = trim($descMatches[1]);
        }
        return $result;
    }
	
	/**
	 * 生成随机字符串
	 *
	 * @param int $length
	 * @throws RandomException
	 * @return string
	 */
	static function buildRandomString(int $length = 32): string {
		$chars = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
		$max = strlen($chars) - 1;
		$result = '';
		for ($i = 0; $i < $length; $i++) {
			$result .= $chars[random_int(0, $max)];
		}
		return $result;
	}
	
	
	/**
	 * 生成订单流水号
	 *
	 * @param int $length
	 * @throws RandomException
	 * @return string
	 */
    static function rand(int $length = 6): string
    {
	    $max = (10 ** $length) - 1;
	    return date('Ymd') . str_pad((string)random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
	
	
	/**
	 * 隐藏字符串中间字符
	 *
	 * @param string   $str 字符串
	 * @param int      $left
	 * @param int      $right
	 * @param int|null $middle
	 * @return string
	 */
	static function hide(string $str, int $left = 2, int $right = 2, ?int $middle = null): string {
		$len = mb_strlen($str, 'UTF-8');
		if($len <= $left + $right) return $str;
		$middle ??= $len - $left - $right;
		return mb_substr($str, 0, $left, 'UTF-8') . str_repeat('*', $middle) . ($right > 0 ? mb_substr($str, -$right, null, 'UTF-8') : '');
	}
	
	
	
	/**
     * 下划线转驼峰
     *
     * @param string $input
     * @param bool $firstIsLow 首字母是否转小写
     * @return string
     */
	static function snakeToCamel(string $input, bool $firstIsLow = true): string {
		$str = str_replace('_', '', ucwords($input, '_'));
		return $firstIsLow ? lcfirst($str) : $str;
	}
	
	/**
	 * 驼峰转下划线
	 *
	 * @param string $input
	 * @return string
	 */
	static function camelToSnake(string $input): string {
		return strtolower(
			preg_replace('/([a-z0-9])([A-Z])/', '$1_$2', $input)
		);
	}
	
	
	static function timeFormat($date, $format = 'Y-m-d H:i:s'): string {
		$timestamp = empty($date) ? 0 : (is_numeric($date) ? $date : strtotime($date));
		return $timestamp > 0 ? date($format, $timestamp) : '';
	}
	
	static function dateFormat($date, $format = 'Y-m-d'): string {
		$timestamp = empty($date) ? 0 : (is_numeric($date) ? $date : strtotime($date));
		return $timestamp > 0 ? date($format, $timestamp) : '';
	}

    /**
     * 把数字字符串转换为数字（支持数组）
     *
     * @param mixed $data
     * @param array $exclude 要排除的字段
     * @param null $default 非数字默认值
     * @return mixed
     */
    static function toNumber(mixed $data, array $exclude = [], $default = null): mixed
    {
        if (is_array($data)) {
            foreach ($data as $key => &$value) {
                if ($exclude && in_array($key, $exclude, true)) {
                    continue;
                }
                $value = self::toNumber($value, $exclude, $default);
            }
            unset($value); // 避免引用潜在问题
            return $data;
        }
        return Helper::is_numeric($data) ? $data + 0 : ($default ?? $data);
    }

    /**
     * 判断字符串是否是JSON
     *
     * @param $string
     * @return bool|array
     */
	static function isJson($string): bool|array {
		$data = @json_decode($string, true);
		return is_array($data);
	}

    /**
     * 验证身份证号码
     *
     * @param string $str 身份证号码
     * @return bool
     */
	static function isIdCard(string $str): bool {
		if(!preg_match('/^\d{17}[\dXx]$/', $str)) {
			return false;
		}
		
		// 出生日期校验
		$birth = substr($str, 6, 8);
		$dt = \DateTime::createFromFormat('Ymd', $birth);
		if(!$dt || $dt->format('Ymd') !== $birth) {
			return false;
		}
		
		// 校验位
		$weights = [7, 9, 10, 5, 8, 4, 2, 1, 6, 3, 7, 9, 10, 5, 8, 4, 2];
		$codes = ['1', '0', 'X', '9', '8', '7', '6', '5', '4', '3', '2'];
		
		$sum = 0;
		for ($i = 0; $i < 17; $i++) {
			$sum += (int)$str[$i] * $weights[$i];
		}
		
		return strtoupper($str[17]) === $codes[$sum % 11];
	}
	
	
	
	/**
     * 判断字符串是否以指定字符串结尾
     *
     * @param string $haystack 需要搜索的字符串
     * @param string $needle 需要匹配的字符串
     * @param bool $caseSensitive 是否区分大小写
     * @return bool
     */
	static function startsWith(string $haystack, string $needle, bool $caseSensitive = true): bool {
		if($needle === '') return true;
		return $caseSensitive ? str_starts_with($haystack, $needle) : stripos($haystack, $needle) === 0;
	}
	
	/**
	 * 判断字符串是否以指定字符串结尾
	 *
	 * @param string $haystack      需要搜索的字符串
	 * @param string $needle        需要匹配的字符串
	 * @param bool   $caseSensitive 是否区分大小
	 * @return bool
	 */
	static function endsWith(string $haystack, string $needle, bool $caseSensitive = true): bool {
		if($needle === '') return true;
		return $caseSensitive ? str_ends_with($haystack, $needle) : strcasecmp(substr($haystack, -strlen($needle)), $needle) === 0;
	}
	
	/**
		* 将字符串转成数组 (最多支持转2层)
	 *
	 * @param mixed $data  数据
	 * @param string $delimiter 一层分隔符
	 * @param string|null $delimiter2 二层分隔符
	 * @param bool $replace 如果重复的键，是否替换
	 * @return array
		*/
	public static function toArray(
		mixed $data = '', string $delimiter = ',', ?string $delimiter2 = null, bool $replace = true
	): array {
		// 如果 $data 已经是数组，直接返回
		if(is_array($data)) {
			return $data;
		}
		// 将字符串通过分隔符拆成数组
		$array = is_string($data) ? explode($delimiter, Helper::trim($data)) : (array)$data;
		
		// 如果 $delimiter2 存在，处理二维数组的情况
		if($delimiter2) {
			$result = [];
			foreach ($array as $i => $item) {
				// 如果包含第二个分隔符，拆成键值对
				if(str_contains($item, $delimiter2)) {
					[$key, $value] = array_pad(explode($delimiter2, $item), 2, null);
				} else {
					$key = Helper::is_numeric($i) ? $item : $i;
					$value = $item;
				}
				// 根据 $replace 控制是覆盖还是追加
				if($replace) {
					$result[$key] = $value;
				} else {
					$result[$key][] = $value;
				}
			}
		} else {
			// 否则返回一维数组
			$result = $array;
		}
		return $result;
	}
	
	
	
}
