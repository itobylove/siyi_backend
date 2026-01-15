<?php
declare(strict_types=1);

namespace app\service;

use support\Db;

/**
 * 缓存服务
 */
class Cache extends \support\Cache
{
    /**
     * 缓存时间(秒)
     */
    const TIME = 3600;
    /**
     * 所有表缓存KEY的集合 前缀
     */
    const TABLE_CACHE_LIST_PREFIX = 'TABLE_';
    /**
     * 表缓存KEY 前缀
     */
    const TABLE_CACHE_PREFIX = 'TABLE_CACHE_';
    /**
     * SQL缓存KEY 前缀
     */
    const SQL_CACHE_PREFIX = 'SQL_CACHE_';

    /**
     * 获取缓存或写入缓存
     *
     * @param string $key 缓存键
     * @param mixed $value 缓存值
     * @param int $cacheTime 缓存时间 秒
     *  - $cacheTime 如果传负数，则清空缓存
     * @param mixed $default 默认值
     * @param string|array $group 缓存分组
     * @return mixed 缓存数据
     */
    public static function getOrSet(string $key, mixed $value, int $cacheTime = self::TIME, mixed $default = null, array|string $group = []): mixed
    {
        if ($cacheTime < 0) {
            static::delete($key);
            return $default;
        }
        $data = static::get($key);
        if ($data === null) {
            foreach (is_string($group) ? [$group] : $group as $table) {
                $tableCache = static::get(static::TABLE_CACHE_LIST_PREFIX . $table, []);
                $tableCache[$key] = $key;
                static::set(static::TABLE_CACHE_LIST_PREFIX . $table, $tableCache);
            }
            static::set($key, $data = is_callable($value) ? $value() : $value, $cacheTime);
        }
        return $data === null ? $default : $data;
    }

    /**
     * 清空表缓存
     *
     * @param string $table
     * @return void
     */
    static function clearTable(string $table): void
    {
        foreach (static::get(static::TABLE_CACHE_LIST_PREFIX . $table, []) as $key) {
            static::delete($key);
        }
        static::delete(static::TABLE_CACHE_LIST_PREFIX . $table);
    }

    /**
     * 全表查询
     *
     * @param string $table 表名
     * @param array $fields 查询字段
     * @param ?string $keyBy 索引字段 某个字段当下标为键
     * @param int $cacheTime 缓存时间（秒） 如果传负数，则清空缓存
     * @param string $db 数据库
     * @param ?callable $where 查询条件
     * @return array 返加数据二维数组
     */
    static function table(string $table, array $fields = [], ?string $keyBy = 'id', int $cacheTime = self::TIME, string $db = '', ?callable $where = null): array
    {
        $db = $db === '' ? config('database.default') : $db;
        $query = Db::connection($db)->table($table);
        if (is_callable($where)) {
            $query->tap($where);
        }
        $key = static::TABLE_CACHE_PREFIX . $db . '_' . $table . '_' . md5($query->toRawSql());
        // 读取缓存
        $data = static::getOrSet($key, fn() => $query->get()->map(fn($item) => (array)$item)->toArray(), $cacheTime, [], $table);
        $result = [];
        foreach ($data as $row) {
            $_row = [];
            foreach ($fields as $key => $field) {
                $field_raw = is_numeric($key) ? $field : $key; // 原始字段
                $_row[$field] = $row[$field_raw];
            }
            $_row = empty($_row) ? $row : $_row;
            // 索引转换
            if ($keyBy) {
                $result[$row[$keyBy]] = $_row;
            } else {
                $result[] = $_row;
            }
        }
        return $result;
    }

    /**
     * 原生SQL查询
     * @param string $sql SQL语句
     * @param array $params 绑定参数
     * @param bool $one 是否返回单条数据
     * @param ?string $keyBy 索引字段 某个字段当下标为键
     * @param string $db 数据库 枚举
     * @param int $cacheTime 缓存时间(秒) 如果传负数，则清空缓存
     * @param string|array $group 缓存分组
     * @return array 返回数据
     */
    static function select(
        string $sql, array $params = [], bool $one = false, ?string $keyBy = null,
        string $db = '', int $cacheTime = self::TIME, string|array $group = []
    ): array
    {
        $db = $db === '' ? config('database.default') : $db;// 默认数据库
        $key = static::SQL_CACHE_PREFIX . $db . '_' . md5(serialize([$sql, $params, $one, $keyBy]));
        return static::getOrSet($key, fn() => select($sql, $params, $one, $keyBy, $db), $cacheTime, [], $group);// 读取缓存
    }
}
