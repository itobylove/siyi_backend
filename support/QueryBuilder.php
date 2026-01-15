<?php

namespace support;

use app\model\base\BaseModel;
use Illuminate\Database\Eloquent\Builder;

class QueryBuilder extends Builder
{
    /**
     * 给表名加别名
     *
     * 使用: User::alias('u')->select('u.id', 'u.name')->get();
     */
    function alias(string $alias): Builder
    {
        $table = $this->getModel()->getTable();
        return $this->from("{$table} as {$alias}");
    }

    /**
     * 模型关联
     *
     * ```
     *
     * joinModel(User::class,'user','link.user_id=user.id') // 使用字符串
     * joinModel(User::class,'user',['link.user_id,'=','user.id']) // 使用数组
     *
     * ```
     * @param class-string<BaseModel> $model 模型类名，必须继承 BaseModel
     * @param string $alias 表别名
     * @param array|string $join join 条件，支持数组或 "a=b" 字符串
     * @return Builder
     */
    function joinModel(string $model, string $alias, array|string $join): Builder
    {
        if (!is_subclass_of($model, BaseModel::class)) {
            throw new \InvalidArgumentException("$model 必须是 BaseModel 的子类");
        }
        // 支持字符串写法 "a=b"
        if (is_string($join)) {
            if (!str_contains($join, '=')) {
                throw new \InvalidArgumentException("字符串 join 必须包含 '='");
            }
            $parts = explode('=', $join);
            $join = [trim($parts[0]), '=', trim($parts[1])];
        }
        return $this->join($model::getFullTableName($alias), ...$join);
    }

    /**
     * 根据规则过滤查询条件
     *
     * @param array $data 查询数据
     * @param array $rules 查询规则
     * @return Builder
     */
    function filterByRules(array $data = [], array $rules = []): Builder
    {
        $query = $this;
        if (!$data) {
            return $query;
        }
        $handlers = [
            'like' => function ($query, $field, $value) {
                $value = addcslashes($value, '%_');
                $query->where($field, 'like', "%{$value}%");
            },
            'in' => function ($query, $field, $value) {
                $query->whereIn($field, (array)$value);
            },
            'between' => function ($query, $field, $value) {
                if (is_array($value) && count($value) === 2) {
                    $query->whereBetween($field, $value);
                }
            },
            'or' => function ($query, $field, $value) {
                $query->orWhere($field, $value);
            }
            // 更多操作符处理
        ];

        foreach ($rules as $key => $rule) {
            if (!array_key_exists($key, $data)) {
                continue;
            }

            $value = $data[$key];
            if ($value === '' || $value === null) {
                continue;
            }

            if ($rule instanceof \Closure) {
                $rule($query, $value);
                continue;
            }
            if (is_array($rule) && count($rule) >= 2) {
                [$field, $operator] = $rule;
                $operator = strtolower($operator);

                if (isset($handlers[$operator])) {
                    $handlers[$operator]($query, $field, $value);
                    continue;
                }
                $query->where($field, $operator, $value);
                continue;
            }

            if (is_string($rule)) {
                $query->where($rule, $value);
            }
        }
        return $query;
    }

    /**
     * 分页数据
     * @param array $data
     * @return Builder
     */
    function paginateData(array $data = []): Builder
    {
        $page = $data['page'] ?? 1;
        $perPage = $data['pageNum'] ?? 100;
        $offset = ($page - 1) * $perPage;
        return $this->limit($perPage)->offset($offset);
    }
}
