<?php
declare(strict_types=1);

namespace app\model\sys;


use app\model\base\BaseModel;
use app\service\Cache;

class AuthItem extends BaseModel
{
    const TABLE_NAME = 'siyi_auth_item';
    const TABLE_TITLE = '权限表';
    const FIELD_CONFIG = [
        'pid' =>  'PID',
        'groupname' => '分组',//分组，导航，第三方API，内部API
        'name' => '权限',
        'title' => '标题',
        'isfactory' => ['title' => '是否区分工厂', 'options' => [0 => '否', 1 => '是']],
        'is_auth' => '是否授权菜单' //0：否1：是
    ];
    protected $appends = ['status_text','is_auth_text'];
    public function getStatusTextAttribute():string
    {
        return $this->attributes['status'] ? '正常' : '停用';
    }
    public function getIsAuthTextAttribute():string
    {
        return $this->attributes['is_auth'] == 1 ? '需要授权': '无需授权';
    }

    static function getAuth(string $name): BaseModel|null
    {
        return self::where('name', $name)->first();
    }
    public static function getAuthItemLists(array $where,mixed $fields,array $page,string $sortBy,string $sortDirection):array
    {
        $query = self::where($where)
            -> orderBy($sortBy,$sortDirection)// 然后按照姓名升序排序
            -> paginateData($page);
        return $query -> get($fields) -> toArray();
    }
    public static function insertAuth(BaseModel $model, array $data): bool
    {
        self::insert($data);
    }

    /**
     * 根据authId获取authItem详情
     * @param int $authId
     * @return BaseModel|null
     */
    public static function getAuthInfoById(int $authId): BaseModel|null
    {
        return self::where('id', $authId)->first();
    }

}
