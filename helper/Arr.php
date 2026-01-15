<?php
declare(strict_types=1);

namespace helper;

use InvalidArgumentException;

class Arr
{
    /**
     * 判断是否是二维数组
     * @param array $array
     * @return bool
     */
	static function is_2d_array(array $array): bool {
		if(empty($array)) {
			return false;
		}
		return count(array_filter($array, 'is_array')) === count($array); // 过滤掉非数组元素，如果过滤后数量不变，说明都是数组
	}
	
	/**
	 * 判断两个数组是否一致（忽略顺序、重复）
	 *
	 * @param array $a
	 * @param array $b
	 * @param int   $mode array_unique 比较模式
	 *                    SORT_REGULAR ：不做类型转换 (严格模式)
	 *                    SORT_STRING  : 转成字符串比较
	 *                    SORT_NUMERIC : 转成数值再比较
	 * @return bool
	 */
	public static function isSame(array $a, array $b, int $mode = SORT_REGULAR): bool {
		$a = array_values(array_unique($a, $mode));
		$b = array_values(array_unique($b, $mode));
		sort($a);
		sort($b);
		return $a === $b;
	}
	
	
	
	/**
	 * 是否对象
	 *
	 * @param mixed $array
	 * @return bool
	 */
	public static function isObject(mixed $array): bool
	{
		return is_array($array) && !array_is_list($array);
	}
	
	/**
	 * implode 数组转字符串（如果传入数组默认用逗号作为分割符，否则直接返回）
	 *
	 * @param array|string $data
	 * @param string $delimiter
	 * @return string
	 */
	public static function toString(array|string $data = [], string $delimiter = ','): string
	{
		return is_array($data) ? @implode($delimiter, $data) : $data;
	}

    /**
     * 数组分割
     * @param array|int|string $list
     * @param int $size
     * @return array[]
     */
	static function chunk(array|int|string $list, int $size): array {
		if ($size <= 0) return [];
		$list = is_array($list) ? $list : [$list];
		return array_chunk($list, $size);
	}
	
	
	
	
	/**
     * 数组 批量unset字段（关联数组）
     *
     * @param array $array
     * @param array|string|int $keys
     * @return array
     */
    /**
     * 数组 批量unset字段（支持列表）
     *
     * @param array $array
     * @param array|string|int $keys
     * @return array
     */
    public static function unset(array $array, array|string|int $keys = []): array
    {
        $keys = Str::toArray($keys); // 确保 $keys 为数组
        if (array_is_list($array)) {
            foreach ($array as $key => $value) {
                $array[$key] = self::unset($value, $keys); // 递归处理
            }
        } else {
            return array_diff_key($array, array_flip($keys)); // 返回过滤后的数组
        }
        return $array;
    }
	
	/**
	 * 清理数组中的空值，保留指定的值
	 * @param mixed $data 要清理的数据
	 * @param array $ignore 要保留的值列表
	 * @param bool $recursive 是否递归处理
	 * @return mixed 清理后的数据
	 */
	static function clear(mixed $data, array $ignore = [0, '0', false], bool $recursive = true): mixed {
		// 如果不是数组，直接返回
		if (!is_array($data)) {
			return $data;
		}
		
		// 使用 array_filter 优化性能
		$filtered = array_filter($data, function ($value) use ($ignore) {
			return !empty($value) || in_array($value, $ignore, true);
		});
		
		// 如果需要递归处理
		if ($recursive) {
			return array_map(function ($value) use ($ignore) {
				return is_array($value) ? self::clear($value, $ignore) : $value;
			}, $filtered);
		}
		
		return $filtered;
	}
	
	
	
	/**
     * 数组只取指定的字段（支持alias别名）
     *
     * @param array $array
     *  - 传列表： 多条模式，会遍历列表，对元素进行处理
     *  - 传对象： 单个处理
     * @param array $fields 字段列表
     * - 一维数组： 字段的范围
     * - 键值对数组： 原值 => 别名
     * @param mixed $default
     *  - unset： 如果字段不存在，则删除该字段
     *  - 穿数组： 如果字段不存在，则返回该字段的默认值
     *  - 其他： 如果字段不存在，则返回该字段的默认值
     * @return array
     */
    public static function pick(array $array, array $fields, mixed $default = null): array
    {
        if (empty($fields)) {
            return $array;
        }
        if (array_is_list($array)) {
            return array_map(fn($item) => self::pick($item, $fields, $default), $array);// 处理列表
        }
        $result = [];
        foreach ($fields as $key => $field) {
            $oldField = is_numeric($key) ? $field : $key;
            if (preg_match('/^(.+?)\s+as\s+(.+)$/i', trim($field), $m)) {
                $oldField = $m[1]; // 原字段名
                $field = $m[2]; // 新字段名
            }
            if (!array_key_exists($oldField, $array) && $default === 'unset') {
                continue;
            }
            $value = $array[$oldField] ?? (is_array($default) ? ($default[$oldField] ?? null) : $default);
            $result[$field] = $value;
        }
        return $result;
    }


    /**
     * @param array $array
     * @param mixed $value
     * @param string|null $key
     * @param bool $strict 是否启用严格模式
     * @return int
     */
    public static function findIndex(array $array, mixed $value, string|null $key = null, bool $strict = false): int
    {
        return self::find($array, $value, $key, $strict, true);
    }

    /**
     * 数组查找
     *
     * @param array $array
     * @param mixed $value
     * @param string|null $key
     * @param bool $returnIndex
     * @param bool $strict 是否启用严格模式
     * @return mixed
     */
    public static function find(array $array, mixed $value, string|null $key = null, bool $strict = false, bool $returnIndex = false): mixed
    {
        $callback = is_callable($value) ? $value : fn($v) => (is_array($v) && isset($v[$key])) ? ($strict ? $v[$key] === $value : ($v[$key] == $value)) : ($strict ? $v === $value : $v == $value);
        foreach ($array as $index => $child) {
            if ($callback($child, $index, $array)) {
                return $returnIndex ? $index : $child;
            }
        }
        return $returnIndex ? -1 : null;
    }



    /**
     * 批量获取 option的枚举字段选项
     *
     * @param $list
     * @return array
     */
	public static function getLabelList($list): array {
		return array_map(fn($config) => self::getLabel($config), $list);
	}

    /**
     * 获取 option的枚举字段选项
     *
     * @param $config
     * @return array
     */
    public static function getLabel($config): array {
        $result = [];
        foreach ($config as $field_name => $options) {
            foreach ($options as $key => $value) {
                $result[$field_name][] = ['label' => $value, 'value' => $key];
            }
        }
        return $result;
    }
	
	/**
	 * 获取数组中某个键的值（支持递归）
	 *
	 * @param array $array 数据
	 * @param array|string $key 键
	 * @param bool|string $recursive 是否递归
	 * @return mixed
	 */
	public static function getValue(array $array, array|string $key, string|bool $recursive = '.'): mixed {
		$keys = Str::toArray($key, is_string($recursive) ? $recursive : '.');
		foreach ($keys as $currentKey) {
			if (!is_array($array) || !array_key_exists($currentKey, $array)) {
				return null;
			}
			if (!$recursive) {
				return $array[$currentKey];
			}
			$array = $array[$currentKey];
		}
		return $array;
	}

    /**
     * 把列表 生成option value 数组
     *
     *<code>
     * <?php
     * $list=[["name"=>"test1","title"=>"测试1"],["name"=>"test2","title"=>"测试2"]];
     * Arr::getLabelValue($list,'name','title'); // [["label"=>"测试1","value"=>"test1"],["label"=>"测试2","value"=>"test2"]]
     * ?>
     * </code>
     *
     * @param $list
     * @param $value_key string 值字段
     * @param $label_key string|null 标签字段
     * @param $showMore  string|bool 是否显示更多选项
     * @return array
     */
    public static function getLabelValue($list, string $value_key, string $label_key = null, bool|string $showMore = false): array
    {
        $label_key or $label_key = $value_key;
        $value_list = [];
        foreach ($list as $row) {
            $label = $row[$label_key] ?? ($row['label'] ?? $row);
            $value = $row[$value_key] ?? $row;
            if ($value === '' || is_null($value) || in_array($value, $value_list)) {
                continue;
            }
            $value_list[] = $value;
            $result[] = array_merge(['label' => $label, 'value' => $value], $showMore === true ? $row : ($showMore ? [$showMore => $row] : []));
        }
        return $result ?? [];
    }


    /**
     * 对象数组转excel数组 [['a'=>1,'b'=>2]] => [['a','b'],[1,2]]
     *
     * @param array $list
     * @return array
     */
    public static function listToExcel(array $list): array {
        $result = array_keys($list[0]);
        foreach ($list as $row) {
            $result[] = array_values(Str::toNumber($row));
        }
        return $result;
    }



    /**
     * 将列表转换为树形结构
     *
     * @param array $list 列表数据
     * @param string $parentIdField 父级 ID 的字段名
     * @param string $idField 当前 ID 的字段名
     * @param string $childrenField 存放子节点的字段名
     * @param int|string $rootValue 根节点的父 ID 值
     * @return array 树形结构数据
     */
    static function listToTree(array $list, string $idField = 'id', string $parentIdField = 'pid', string $childrenField = 'children', int|string $rootValue = 0): array {
        // 使用一个临时数组来存储列表的引用
        $tree = [];
        $references = [];

        // 首先建立 ID 的引用关系
        foreach ($list as &$item) {
            $references[$item[$idField]] = &$item;
            $item[$childrenField] = []; // 初始化子节点数组
        }

        // 构建树形结构
        foreach ($list as &$item) {
            $parentId = $item[$parentIdField] ?? null;
            if ($parentId === $rootValue || is_null($parentId) || !isset($references[$parentId])) {
                // 如果是根节点,或父节点不存在，直接放到树的顶层
                $tree[] = &$item;
            } else {
                // 如果找到父级，将当前节点放到父级的子节点数组中
                $references[$parentId][$childrenField][] = &$item;
            }
        }

        return $tree;
    }

    /**
     * 列表多字段排序
     * @param array $list 列表
     * @param array|string $keys
     * @param string $sort
     * @return array
     */
    static function listSort(array $list, array|string $keys, string $sort = 'asc'): array
    {
        $keys = Str::toArray($keys, ',');
        $order = $sort === 'asc' ? 1 : -1;
        usort($list, function ($a, $b) use ($keys, $order) {
            foreach ($keys as $key) {
                $valA = $a[$key] ?? null; // 如果字段不存在，默认为null
                $valB = $b[$key] ?? null; // 如果字段不存在，默认为null
                if ($valA !== $valB) {
                    return $order * (($valA ?? 0) <=> ($valB ?? 0)); // 处理可能的null值
                }
            }
            return 0; // 如果所有字段都相等
        });
        return $list;
    }

    /**
     * 把数组转换为字符串(用于展示)
     *
     * @param array|null $data
     * @param string $text
     * @param int $level
     * @param string $prefix
     * @return string
     */
    static function printAsText(?array $data = [], string $text = '', int $level = 0, string $prefix = ''): string
    {
        $indent = $prefix . str_repeat('  ', $level);  // 使用两个空格作为缩进
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                // 如果值是数组，递归处理
                if (is_numeric($key)) {
                    $text .= $indent . "\n";
                } else {
                    $text .= $indent . '【' . $key . '】' . "\n";
                }
                $text = self::printAsText($value, $text, $level + 1);
            } elseif (is_numeric($key)) {
                // 如果是普通值，直接添加
                $text .= $indent . $value . "\n";
            } else {
                $text .= $indent . '【' . $key . '】 ' . $value . "\n";
            }
        }
        return $text;
    }

    static function printAsJson($data): bool|string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * 按指定的字段顺序对关联数组进行排序
     *
     * @param array<string|int,mixed> $data 要排序的关联数组或索引数组
     * @param array<int,string> $orderBy 排序字段列表
     * @param bool $recursive 是否递归处理嵌套数组
     * @return array<string|int,mixed> 排序后的数组
     * @throws InvalidArgumentException 当输入参数无效时抛出异常
     */
    static function sortByArray(array $data, array $orderBy, bool $recursive = true): array
    {
        // 参数验证
        if (empty($data)) {
            return [];
        }

        if (empty($orderBy)) {
            return $data;
        }

        // 处理索引数组的情况
        if (array_is_list($data)) {
            if ($recursive) {
                foreach ($data as $i => $item) {
                    $data[$i] = is_array($item) ? self::sortByArray($item, $orderBy, true) : $item;
                }
            }
            return $data;
        }

        // 确保所有的键都是字符串
        foreach ($data as $key => $value) {
            if (!is_string($key)) {
                throw new InvalidArgumentException('Associative array must have string keys');
            }
        }

        // 移除重复的排序字段，保持顺序
        $orderBy = array_unique($orderBy);

        // 先过滤出在 $data 中存在的排序字段，避免不必要的处理
        $validOrderBy = array_intersect($orderBy, array_keys($data));

        if (empty($validOrderBy)) {
            return $data;
        }

        // 执行排序
        $result = array_intersect_key(array_replace(array_fill_keys($validOrderBy, null), $data), $data);

        // 递归处理嵌套数组
        if ($recursive) {
            foreach ($result as $key => $value) {
                if (is_array($value)) {
                    $result[$key] = self::sortByArray($value, $orderBy, true);
                }
            }
        }

        return $result;
    }

    /**
     * 列表分组
     * @param array $list 列表
     * @param string|int|callable $key 分组键/回调函数
     * @param bool $keepKey 是否保留键
     * @return array
     */
    static function groupBy(array $list, string|int|callable $key, bool $keepKey = false): array
    {
        if (!is_array($list)) {
            return [];
        }
        $result = [];
        foreach ($list as $i => $item) {
            $group = is_callable($key) ? call_user_func($key, $item) : ($item[$key] ?? null);
            // 保持 group 为字符串键以避免潜在问题
            $group = (string)$group;
            if ($keepKey) {
                $result[$group][$i] = $item;
            } else {
                $result[$group][] = $item;
            }
        }
        return $result;
    }

 

    /**
     * 递归比较两个关联数组
     * 返回 $arr1 中有而 $arr2 中没有的部分
     *
     * @param array $arr1
     * @param array $arr2
     * @param bool|array $ignoreEmpty 是否忽略空值
     * @return array
     */
    static function diff(array $arr1, array $arr2, bool|array $ignoreEmpty = true): array {
        $diff = [];
        foreach ($arr1 as $key => $value) {
            if (array_key_exists($key, $arr2)) {
                if (is_array($value) && is_array($arr2[$key])) {
                    $subDiff = self::diff($value, $arr2[$key]);
                    if (!empty($subDiff)) {
                        $diff[$key] = $subDiff;
                    }
                } elseif ($ignoreEmpty && Helper::isEmpty($value, $ignoreEmpty) && Helper::isEmpty($arr2[$key], $ignoreEmpty)) {
                    continue;
                } elseif ($value !== $arr2[$key]) {
                    $diff[$key] = $value;
                }
            } else {
                $diff[$key] = $value;
            }
        }
        return $diff;
    }

}
