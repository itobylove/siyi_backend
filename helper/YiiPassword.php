<?php
declare(strict_types=1);

namespace helper;

use Exception;
use InvalidArgumentException;

/**
 * Yii 中的密码哈希算法兼容类
 */
class YiiPassword
{
    public static int $defaultCost = 13;  // 默认密码哈希成本

    /**
     * 生成密码哈希（兼容 Yii）
     *
     * @throws Exception
     */
 /*   public static function generatePasswordHash(string $password, int $cost = null): string
    {
        $cost = $cost ?? self::$defaultCost;

        if (function_exists('password_hash')) {
            return password_hash($password, PASSWORD_DEFAULT, ['cost' => $cost]);
        }

        $salt = self::generateSalt($cost);
        $hash = crypt($password, $salt);

        if (!is_string($hash) || strlen($hash) !== 60) {
            throw new Exception('Error generating password hash.');
        }

        return $hash;
    }*/

    /**
     * 验证密码（兼容 Yii）
     */
    public static function validatePassword(string $password, string $hash): bool
    {
        if ($password === '') {
            throw new InvalidArgumentException('Password must be a string and cannot be empty.');
        }

        if (
            !preg_match('/^\$2[axy]\$(\d\d)\$[\.\/0-9A-Za-z]{22}/', $hash, $matches)
            || $matches[1] < 4
            || $matches[1] > 30
        ) {
            throw new InvalidArgumentException('Hash is invalid.');
        }

        // 优先使用 PHP 内置方式
        if (function_exists('password_verify')) {
            return password_verify($password, $hash);
        }

        // bcrypt fallback
        $test = crypt($password, $hash);
        if (strlen($test) !== 60) {
            return false;
        }

        // constant-time 比较（已合并）
        if (strlen($test) !== strlen($hash)) {
            return false;
        }

        $r = 0;
        for ($i = 0, $len = strlen($test); $i < $len; $i++) {
            $r |= (ord($test[$i]) ^ ord($hash[$i]));
        }

        return $r === 0;
    }

    /**
     * 生成 bcrypt 盐（兼容 Yii）
     */
/*    private static function generateSalt(int $cost): string
    {
        if ($cost < 4 || $cost > 30) {
            throw new Exception('Cost must be between 4 and 30.');
        }

        $rand = random_bytes(16);
        $salt = sprintf(
            '$2y$%02d$%s',
            $cost,
            substr(str_replace('+', '.', base64_encode($rand)), 0, 22)
        );

        return $salt;
    }*/
}
