<?php

namespace app\model\sys;


use app\model\base\BaseModel;

class Department extends BaseModel
{
    const TABLE_NAME = 'siyi_department';
    const TABLE_TITLE = '部门表';
    const FIELD_CONFIG = [
        'dept_name' => '部门名称',
        'dept_pid' => '上级部门ID',
        'dept_levels' => '部门层级（1-总部，2-分部，3-科室等）',
        'dept_manage_name' => '部门负责人',
        'dept_manage_name_mobile' => '部门负责人电话',
        'dept_location' => '部门所在位置(珠海-行政楼四楼)',
        'dept_factory' => '部门所属厂区',
        'dept_status' => '是否启用（1-启用，0-停用）',
        'dept_description' => '部门描述',
    ];

    /**
     * 部门列表
     * @param array $where
     * @param mixed $fields
     * @return array
     */
    public static function getDeptLists(array $where,mixed $fields): array
    {
        return self::where($where)
            -> get($fields)
            -> toArray();
    }
}