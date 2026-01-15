<?php
declare(strict_types=1);

namespace app\model\old;

use support\Vars;
use app\model\base\BaseModel;

class OldModel extends BaseModel
{
    const DB_TYPE = Vars::DB_TYPE_MYSQL;
    const DB_CONN = 'MYSQL';
    const DB_NAME = 'draten';
    const  FIELD_SYS = [
        'id' => 'ID',
        'created_uid' => '创建人',
        'updated_uid' => '更新人',
        'created_at' => ['title' => '创建时间', 'type' => 'timestamp'],
        'updated_at' => ['title' => '更新时间', 'type' => 'timestamp'],
        'status' => ['title' => '状态', 'options' => [self::STATUS_DISABLED => '禁用', self::STATUS_ACTIVE => '有效']],
        'version' => '版本',
        'sort' => '排序',
        'sys' => ['title' => '系统数据', 'options' => [self::SYS_NO => '否', self::SYS_YES => '是']],
        'remark' => '备注',
    ];
    protected $dateFormat = 'U';
    const CREATED_AT = 'created_at';
    const UPDATED_AT = 'updated_at';
}
