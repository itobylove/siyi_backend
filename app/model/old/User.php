<?php
declare(strict_types=1);

namespace app\model\old;


use helper\Helper;

class User extends OldModel
{
    const TABLE_NAME = 'user';
    const TABLE_TITLE = '用户（旧系统）';
    /**
     * 更新人字段,若空则禁用
     */
    const CREATED_UID = '';
    /**
     * 更新人字段，若空则禁用
     */
    const UPDATED_UID = '';
    /**
     * 员工
     */
    const TYPE_EMPLOYEE = 1;
    /**
     * 供应商
     */
    const TYPE_SUPPLIER = 2;
    /**
     * API
     */
    const TYPE_API = 3;
    /**
     * 男
     */
    const GENDER_MALE = 1;
    /**
     * 女
     */
    const GENDER_FEMALE = 0;
    /**
     * 微信服务号
     */
    const TYPE_GUEST = 4;
    const FIELD_CONFIG = [
        'type' => ['title' => '类型', 'options' => [
            0 => 'NULL',
            self::TYPE_EMPLOYEE => '员工',
            self::TYPE_SUPPLIER => '供应商',
            self::TYPE_API => 'API',
            self::TYPE_GUEST => '微信服务号'
        ]],
        'gender' => ['title' => '状态', 'options' => ['女', '男']],
    ];

    /**
     * 通过TOKEN获取用户
     * @param string $token
     * @return self|null
     */
    static function findByToken(string $token): ?self
    {
        return $token ? self::where([
            ['access_token', $token],
            ['expire_time', '>', time()],
            ['status', self::STATUS_ACTIVE]
        ])->first() : null;
    }


    /**
     * 获取用户信息
     * @param array|int|string $where
     * @param array|string $fields
     * @return User
     */
    static function getUser(array|int|string $where, array|string $fields = '*'): self
    {
        if (is_int($where)) {
            $query = self::where('id', $where);
        } elseif (is_array($where)) {
            $query = self::where($where);
        } else {
            $query = self::orWhere(['username' => $where, 'mobile' => $where, 'email' => $where]);
        }
        return $query->select($fields)->first();
    }


    /**
     * 更新旧平台用户登录凭据
     * @param string $token
     * @param int $uid
     * @return void
     */
    static function syncLoginStatus(int $uid, string $token): void
    {
        $user = self::where('id', $uid)->first();
        $user->update(['access_token' => $token, 'expire_time' => time() + $user->effective_tiem]);
    }


    /**
     * 登出
     *
     * @param int $uid
     * @return void
     */
    static function logout(int $uid): void
    {
         self::where('id', $uid)->update(['access_token' => null, 'expire_time' => null]);
    }
}
