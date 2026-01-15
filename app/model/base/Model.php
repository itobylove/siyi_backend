<?php
declare(strict_types=1);

namespace app\model\base;

use support\Vars;
use app\service\Cache;
use support\QueryBuilder;
use Illuminate\Support\Carbon;

class Model extends \support\Model
{
    /**
     * 数据库连接
     */
    protected $connection = '';
    /**
     * 数据表名称
     */
    protected $table = '';
    /**
     * 主键
     */
    protected $primaryKey = 'id';
    /**
     * 是否开启自动时间戳
     */
    public $timestamps = true;
    /**
     * 时间戳存储格式 U: 时间戳 Y-m-d H:i:s: 带时分秒
     * @var string
     */
    protected $dateFormat = 'Y-m-d H:i:s';
    /**
     * 模型属性的默认值
     */
    protected $attributes = [];
    /**
     * 定义在序列化时（toArray/toJson）应被隐藏的属性。
     */
    protected $hidden = [];
    /**
     * 不允许批量赋值的字段
     */
    protected $guarded = [];
    /**
     * 模型字段类型转换
     * Eloquent / Webman ORM 支持通过 $casts 自动进行字段类型转换。
     * @see     https://learnku.com/docs/laravel/12.x/eloquent-mutators/16994#5c9f39
     * 常用类型示例：
     * @example 'id'          => 'integer'         // 将 id 字段保存/读取时强制转为整数
     * @example 'balance'     => 'decimal:2'       // 将 balance 转为保留 2 位小数的十进制数
     * @example 'is_active'   => 'boolean'         // 将 is_active 转为布尔值
     * @example 'extra'       => 'array'           // 将 extra 字段 JSON ↔ PHP 数组 自动转换
     * @example 'config'      => 'json'            // 同 'array'，更明确为 JSON
     * @example 'options'     => 'object'          // JSON ↔ PHP 对象 stdClass
     * @example 'tags'        => 'collection'      // JSON ↔ Illuminate\Support\Collection
     * @example 'created_at'  => 'datetime'        // 将 created_at 转为 Carbon 实例（含时间）
     * @example 'birthday'    => 'date'            // 将 birthday 转为 Carbon 实例（仅日期）
     * @example 'secure'      => 'encrypted'       // 自动加密/解密 secure 字段
     * 支持的所有类型包括（部分常用）：
     *   array, boolean, collection, date, datetime,
     *   immutable_date, immutable_datetime, decimal:<precision>,
     *   double, encrypted, encrypted:array, encrypted:collection, encrypted:object,
     *   float, hashed, integer, object, real, string, timestamp
     *   :contentReference[oaicite:0]{index=0}
     */
    protected $casts = [];
    /**
     * 数据库类型
     */
    const DB_TYPE = Vars::DB_TYPE_MSSQL;
    /**
     * 数据库连接名
     */
    const DB_CONN = 'SIYI';
    /**
     * 数据库名
     */
    const DB_NAME = 'siyi';
    /**
     * 表名 - 中文
     */
    const TABLE_TITLE = '';
    /**
     * 表名 - 数据库表名
     */
    const TABLE_NAME = '';
    /**
     * 主键
     */
    const PRIMARY_KEY = 'id';
    /**
     * 创建时间字段
     */
    const CREATED_AT = 'created_time';
    /**
     * 更新时间字段
     */
    const UPDATED_AT = 'updated_time';
    /**
     * 更新人字段,若空则禁用
     */
    const CREATED_UID = 'created_uid';
    /**
     * 更新人字段，若空则禁用
     */
    const UPDATED_UID = 'updated_uid';
    /**
     * 是否使用版本控制
     */
    const USE_VERSION = 'version';
    /**
     *  默认字段配置
     *  title 标题，
     *  type 类型,data,datetime,timestamp
     *  options 选项，
     *  array 数组 array,json,分隔符，
     *  remark 备注说明，
     */
    const FIELD_SYS = [
        'id' => 'ID',
        'created_uid' => '创建人',
        'updated_uid' => '更新人',
        'created_time' => ['title' => '创建时间', 'type' => 'datetime'],
        'updated_time' => ['title' => '更新时间', 'type' => 'datetime'],
        'status' => ['title' => '状态', 'options' => [self::STATUS_DISABLED => '禁用', self::STATUS_ACTIVE => '有效']],
        'version' => '版本',
        'sort' => '排序',
        'sys' => ['title' => '系统数据', 'options' => [self::SYS_NO => '否', self::SYS_YES => '是']],
        'remark' => '备注',
    ];
    const FIELD_CONFIG = [];
    /**
     * 不是系统字段
     */
    const SYS_NO = 0;
    /**
     * 是系统字段
     */
    const SYS_YES = 1;
    /**
     * 状态:禁用
     */
    const STATUS_DISABLED = 0;
    /**
     * 状态:有效
     */
    const STATUS_ACTIVE = 1;


    //  ------------------ 表功能配置 ------------------
    /**
     * 是否使用系统字段
     */
    //const USE_SYS = 'sys';
    /**
     * 是否使用回收站
     */
    //const USE_TRASH = '';
    /**
     * 是否使用日志
     */
    //const USE_LOG = '';
    /**
     * 记录日志的事件
     */
    /*const LOG_EVENTS = [
        self::DATA_EVENT_ADD,
        self::DATA_EVENT_EDIT,
        self::DATA_EVENT_DEL,
    ];*/
    /**
     * 构造函数
     * @param array $attributes
     */
    function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->connection = static::DB_CONN;
        $this->table = static::TABLE_NAME;
        $this->primaryKey = static::PRIMARY_KEY;
        $this->guarded = array_merge($this->guarded, [static::PRIMARY_KEY]);//禁止批量赋值
    }

    /**
     * 事件
     * @return void
     */
    protected static function booted(): void
    {
        parent::booted();
        //创建前
        static::creating(function ($model) {
            // 自动添加创建人
            if (static::CREATED_UID && is_string(static::CREATED_UID)) {
                $model->{static::CREATED_UID} = request()->user->id ?? null;
            }
        });
        //更新前
        static::updating(function ($model) {
            // 自动添加更新人
            if (static::UPDATED_UID && is_string(static::UPDATED_UID)) {
                $model->{static::UPDATED_UID} = request()->user->id ?? null;
            }
            // 自动添加版本
            if (static::USE_VERSION && isset($model->{static::USE_VERSION})) {
                $model->{static::USE_VERSION} = $model->{static::USE_VERSION} + 1;
            }
        });
        //删除前
        static::deleting(function ($model) {

        });
        //创建后
        static::created(function ($model) {
//            static::clearCache();// 清除缓存
        });
        //更新后
        static::updated(function ($model) {
//            static::clearCache();// 清除缓存
        });
        //保存后 （包含创建和更新）
        static::saved(function ($model) {
            static::clearCache();// 清除缓存
        });
        //删除后
        static::deleted(function ($model) {
            static::clearCache();// 清除缓存
        });
    }

    /**
     * 设置时间字段的时区
     */
    public function asDateTime($value): Carbon
    {
        return parent::asDateTime($value)->setTimezone('Asia/Shanghai');
    }

    /**
     * 自定义查询构造器
     *
     * @param $query
     * @return QueryBuilder
     */
    public function newEloquentBuilder($query): QueryBuilder
    {
        return new QueryBuilder($query);
    }

    /**
     * 清除缓存
     */
    static function clearCache(): void
    {
        Cache::clearTable(static::TABLE_NAME);
    }
}
