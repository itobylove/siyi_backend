<?php

namespace app\service\sys;

use app\model\sys\Department as DepartmentModel;
use support\Cache;

class Department
{
    /**
     * 获取部门列表并存到缓存
     * @param array $where
     * @param mixed $fields
     * @return array
     */
    public static function getDeptLists(array $where,mixed $fields = '*'):array
    {
        $data = Cache::get(config('cachekey.sys.dept_lists_key'));
        if(!empty($data)){
            return json_decode($data,true);
        }
        $data = DepartmentModel::getDeptLists($where,$fields);
        Cache::set(config('cachekey.sys.dept_lists_key'),json_encode($data));
        return $data;
    }

    /**
     * 处理部门列表信息并存到缓存
     * @param array $where
     * @param mixed $fields
     * @return array
     */
    public static function handlerDeptData(array $where,mixed $fields = '*'):array
    {
        $data = Cache::get(config('cachekey.sys.dept_lists_key'));
        if(!empty($data)){
            $data = json_decode($data,true);
        }else{
            $data = DepartmentModel::getDeptLists($where,$fields);
            Cache::set(config('cachekey.sys.dept_lists_key'),json_encode($data));
        }
        foreach ($data as &$v){
            $v['label'] = $v['dept_name'];
            $v['value'] = $v['id'];
            $v['pid'] = $v['dept_pid'];
            $v['path'] = $v['dept_levels'];
        }
        return $data;
    }
}