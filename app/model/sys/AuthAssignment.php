<?php
declare(strict_types=1);

namespace app\model\sys;

use app\model\base\BaseModel;

use support\Db;
use support\Request;
use app\model\base\Employee;

class AuthAssignment extends BaseModel
{
    const TABLE_TITLE = '用户权限表';
    const TABLE_NAME = 'siyi_auth_assignment';
    const FIELD_CONFIG = [
        'uid' => '用户',
        'auth_id' => '权限ID',
        'factory_id' => '工厂ID',
        'status' => ['title' => '状态', 'options' => [1 => '待审核', 2 => '有效', 3 => '拒绝']],
    ];
    const STATUS_DISABLED = 0;//无效，撤销
    const STATUS_PENDING = 1;//待审核
    const STATUS_ACTIVE = 2;//有效
    const STATUS_REFUSE = 3;//拒绝

    /**
     * 根据用户ID获取权限
     * @param int $uid
     * @return array
     */
    static function getByUid(int $uid): array
    {
        return self::where(['uid' => $uid, 'status' => self::STATUS_ACTIVE])->get()->toArray();
    }

    /**
     * 根据权限名称获取权限
     * @param string $name
     * @return array
     */
    static function getByName(string $name): array
    {
        return Db::table(AuthItem::TABLE_NAME . ' as a')
            ->join(self::TABLE_NAME . ' as b', 'b.auth_id', '=', 'a.id')
            ->where(['a.name' => $name, 'a.status' => AuthItem::STATUS_ACTIVE, 'b.status' => self::STATUS_ACTIVE])
            ->get()
            ->toArray();
    }

    /**
     * 验证权限
     * @param int $uid
     * @param string $name
     * @return bool
     */
    static function validateAuth(int $uid, string $name): bool
    {
        return self::alias('a')
            ->join(AuthItem::getFullTableName('b'), 'b.id', '=', 'a.auth_id')
            ->where(['b.name' => $name, 'b.status' => AuthItem::STATUS_ACTIVE, 'a.status' => self::STATUS_ACTIVE, 'a.uid' => $uid,])
            ->exists();
    }

    /**
     * 当前用户是否为超级管理员
     * @return bool
     */
    static function administrator(): bool
    {
        return self::validateAuth(request()->user->id, 'administrator');
    }

    /**
     * 获取菜单使用人数
     * @return array
     */
    public static function getUsedAuthItem():array
    {
        $data = Db::table(self::TABLE_NAME) -> select('auth_id', DB::raw('count(uid) as total')) -> where('status',2) -> groupBy('auth_id') -> get() -> toArray();
        return $data ?? [];
    }

    /**
     * 根据auth_id获取用户信息
     * @param int $authId
     * @param mixed $fields
     * @return array
     */
    public static function getAuthAssignmentByAuthid(int $authId,mixed $fields = '*'): array
    {
        return Db::table(self::TABLE_NAME . ' as aa')
            ->join(Employee::TABLE_NAME . ' as ep', 'ep.id', '=', 'aa.uid')
            ->where(['aa.auth_id' => $authId,'aa.status' => self::STATUS_ACTIVE, 'ep.status' => Employee::STATUS_ACTIVE])
            ->get($fields)
            ->toArray();
    }

    /**
     * 插入authassignment记录
     * @param $data
     * @return bool
     */
    public static function addAuthAssignment($data): bool
    {
        return self::insert($data);
    }

    /**
     * 更新authassignment记录
     * @param $data $data = ['status' => 0,'updated_uid' => $uid]
     * @param $where [7, 8]
     * @return int
     */
    public static function updateAuthAssignment($data,$where): int
    {
        return self::whereIn('id', $where) -> update($data);
    }
}
