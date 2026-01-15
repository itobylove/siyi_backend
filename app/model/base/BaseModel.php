<?php
declare(strict_types=1);

namespace app\model\base;

use support\Vars;
use helper\Helper;
use app\model\user\User;
use app\service\Erp;
use helper\Arr;
use helper\Str;
use Illuminate\Database\Eloquent\Builder;

/**
 * @method static Builder alias(string $alias) 设置表别名
 * @method Builder joinModel(string $model, string $alias, array|string $join) 模型关联，$model 必须继承 BaseModel
 * @method Builder filterByRules(array $data, array $rules) 根据规则过滤查询条件
 * @method Builder paginateData(array $data) 分页数据
 */
class BaseModel extends Model
{
    const PAGENUM = 9999999;
    const CURPAGE = 1;
    /**
     * 构造函数
     * @param array $attributes
     */
    function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $fields = $this->getFields();
        foreach (array_keys(array_filter($fields, fn($field) => ($field['type'] ?? '') === 'date')) as $field) {
            $this->casts[$field] = 'datetime:Y-m-d';
        }
        foreach (array_keys(array_filter($fields, fn($field) => in_array($field['type'] ?? '', ['datetime', 'timestamp']))) as $field) {
            $this->casts[$field] = 'datetime:Y-m-d H:i:s';
        }
    }

    /**
     * @param ?string $alias 别名
     * 获取模型对应的表名
     * @return string
     */
    static function getFullTableName(string $alias = null): string
    {
        return (static::DB_TYPE === Vars::DB_TYPE_MSSQL ? (strtolower(static::DB_NAME) . '.dbo.') : '') . static::TABLE_NAME . ($alias ? " AS {$alias}" : '');
    }


    /**
     * 获取表别名(如果没有别名则取全名)
     *
     * @param Builder $query
     * @return string
     */
    static function getTableAlias(Builder $query): string
    {
        $from = $query->getQuery()->from;
        if (preg_match('/\s+as\s+(\w+)$/i', $from, $matches)) {
            return $matches[1];
        }
        return $from;
    }

    /**
     * 获取表字段
     * @return array
     */
    static function getFields(): array
    {
        $field_sys = array_map(fn($field) => is_array($field) ? $field : ['title' => $field], static::FIELD_SYS);
        $field_config = array_map(fn($field) => is_array($field) ? $field : ['title' => $field], static::FIELD_CONFIG);
        return array_merge([static::PRIMARY_KEY => null], $field_sys, $field_config);
    }

    /**
     * 获取表选项字段
     * @param array|string $fieldName
     * @return array
     */
    static function getFieldOptions(array|string $fieldName = []): array
    {
        $result = [];
        $fields = is_string($fieldName) ? [$fieldName] : $fieldName;  // 转为数组（传入字符串则转为数组 [字符串]）
        $fields = array_is_list($fields) ? array_combine($fields, $fields) : $fields;  // 转为关联数组 （一维数组键名和键值相同）
        foreach (static::getFields() as $name => $config) {
            if (empty($config['options']) || (!empty($fields) && !array_key_exists($name, $fields))) {
                continue;
            }
            $result[$fields[$name] ?? $name] = $config['options'];//别名替换
        }
        return is_string($fieldName) ? $result[$fieldName] : $result;
    }


    /**
     * 列表数据格式化
     *
     * @param array $rows 数据列表
     * @param array $fieldsOptions 多个枚举字段选项
     * @param array $fieldsConfig 多个字段完整配置
     * @param array $exclude 排除字段
     * @param callable|null $callback 自定义字段处理函数
     * @return array
     */
    static function listFormat(array $rows, array $fieldsOptions = [], array $fieldsConfig = [], array $exclude = [], callable $callback = null): array
    {
        $i2d = Arr::is_2d_array($rows);
        $rows = $i2d ? $rows : [$rows];
        foreach ($rows as &$row) {
            $row = array_merge($row, static::rowFormat($row, $fieldsOptions, $fieldsConfig, $exclude));
            if (is_callable($callback)) {
                $row = $callback($row, $fieldsOptions, $fieldsConfig, $exclude); // 自定义字段处理
            }
        }
        return $i2d ? $rows : $rows[0];
    }

    /**
     * 获取字段翻译 （不包含源数据）
     *
     * @param array $row 行数据
     * @param array $fieldsOptions 多个枚举字段选项
     * @param array $fieldsConfig 多个字段完整配置
     * @param array $exclude 排除字段
     * @return array
     */
    static function rowFormat(array $row, array $fieldsOptions = [], array $fieldsConfig = [], array $exclude = []): array
    {
        if (empty($row)) {
            return [];
        }
        $fieldsOptions = $fieldsOptions ?: static::getFieldOptions(); // 枚举字段字典
        $fieldsConfig = $fieldsConfig ?: static::getFields();         //表字段配置
        $result = [];
        foreach ($row as $filed => $value) {
            if (in_array($filed, $exclude, true)) {
                continue;
            }
            $filedConfig = $fieldsConfig[$filed] ?? []; //字段的配置
            if (isset($filedConfig['array']) && !is_array($value)) {
	            $result[$filed]=$value = $filedConfig['array'] === 'json' ? Helper::json_decode($value) : Str::toNumber(Str::toArray($value, $filedConfig['array']));//数组类型转换
            }
            //增加_TEXT翻译
            $textValue = static::getText($filed, $value, $fieldsOptions[$filed] ?? [], $filedConfig);
            if (isset($textValue)) {
                $result[$filed . '_text'] = $textValue;
            }
        }
        return $result;
    }

    /**
     * 获取字段翻译
     *
     * @param string $filed 字段名
     * @param mixed $value 字段值
     * @param array $fieldsOptions 枚举字段选项（单个）
     * @param array $fieldConfig 字段完整配置（单个）
     * @return string|null
     */
    static function getText(string $filed, mixed $value, array $fieldsOptions = [], array $fieldConfig = []): ?string
    {
        $textValue = null;
        switch (true) {
            case str_ends_with($filed, '_time'):
                $textValue = Str::timeFormat($value); //自动转时间
                break;
            case (str_ends_with($filed, 'uid') || str_ends_with($filed, 'user_id')) && is_numeric($value) && $value > 0:
                $textValue = User::getUserName($value); //自动转uid
                break;
            case str_ends_with($filed, 'uids') && !empty($value):
                $names = array_values(User::getUserName(Str::toArray($value))); //多用户UID转换
                $textValue = Arr::toString($names);
                break;
            case $filed === 'plant_id':
                $textValue = $value ? Erp::getPlant($value) : ''; //翻译工厂名称
                break;
        }
        if (!empty($fieldsOptions)) {
            if (isset($fieldConfig['array'])) {
                $textValueList = [];
                foreach ($value as $v) {
                    $textValueList[] = $fieldsOptions[$v] ?? null; //数组字段
                }
                $textValue = Arr::toString(array_filter($textValueList));
            } else {
                $textValue = $fieldsOptions[$value] ?? ''; //翻译枚举字段
            }
        }
        return $textValue;
    }
	
}
