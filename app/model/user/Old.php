<?php
declare(strict_types=1);

namespace app\model\user;

use app\model\erp\MSupplier;
use app\model\erp\TUser;
use app\model\old\User as oldUser;
use app\model\old\UserSns;
use exception\BusinessException;
use helper\YiiPassword;


class Old extends UserLink
{
    /**
     * 旧系统 映射 新系统用户类型
     */
    const USER_TYPE_MAP = [
        oldUser::TYPE_EMPLOYEE => User::TYPE_EMPLOYEE,
        oldUser::TYPE_SUPPLIER => User::TYPE_SUPPLIER,
        oldUser::TYPE_API => User::TYPE_EMPLOYEE,
        oldUser::TYPE_GUEST => User::TYPE_GUEST,
    ];
    /**
     * 旧系统 映射 新系统连接表类型
     */
    const LINK_TYPE_MAP = [
        oldUser::TYPE_EMPLOYEE => self::TYPE_OLD,
        oldUser::TYPE_SUPPLIER => self::TYPE_SUPPLIER,
        oldUser::TYPE_API => self::TYPE_API,
        oldUser::TYPE_GUEST => self::TYPE_WEIXIN,
    ];
    /**
     * 旧系统 映射 新系统用户性别
     */
    const USER_GENDER_MAP = [
        oldUser::GENDER_FEMALE => User::GENDER_FEMALE,
        oldUser::GENDER_MALE => User::GENDER_MALE,
    ];

    /**
     * 通过TOKEN获取用户
     * @param string $token
     * @return User|null
     */
    static function findByToken(string $token): ?User
    {
        if ($oldUser = oldUser::findByToken($token)) {
            return self::pullUser($oldUser);
        }
        return null;
    }

    /**
     * 密码验证
     * @param string|int $usernameOrId
     * @param string|null $password
     * @return User
     */
    static function validateUser(string|int $usernameOrId, string|null $password = null): User
    {
        $oldUser = oldUser::getUser($usernameOrId);
        if (empty($oldUser)) {
            throw BusinessException::error(BusinessException::OLD_USER_NOT_EXIST); // 用户不存在
        }
        if (!is_null($password) && !YiiPassword::validatePassword($password, $oldUser->password)) {
            throw BusinessException::error(BusinessException::OLD_USER_PASSWORD_ERROR); // 密码错误
        }
        if ($oldUser->status !== self::STATUS_ACTIVE) {
            throw BusinessException::error(BusinessException::OLD_USER_DISABLED); // 用户禁用
        }
        return self::pullUser($oldUser);
    }

    /**
     * 同步用户,从旧系统拉取用户到本地
     * @param oldUser $oldUser
     * @return User|null
     */
    static function pullUser(oldUser $oldUser): ?User
    {
        if ($user = self::getUser((string)$oldUser->id, self::LINK_TYPE_MAP[$oldUser->type])) {
            return $user;
        }
        $user = self::createUser(self::formatToUserLink($oldUser), self::formatToUser($oldUser)); //创建(更新)用户和关联
        switch ($oldUser->type) {
            case oldUser::TYPE_EMPLOYEE://关联erp用户，关联企业微信用户
                $erpUser = TUser::where('loginName', $oldUser->username)->first();
                $erpUser && self::addLink($user->id, self::TYPE_ERP, Erp::formatToUserLink($erpUser));
                $wwUser = (new \app\service\WxWork())->getUser($oldUser->wxname);
                $wwUser && self::addLink($user->id, self::TYPE_WXWORK, Wxwork::formatToUserLink($wwUser));
                break;
            case oldUser::TYPE_SUPPLIER://关联供应商用户
                $supplierUser = MSupplier::where('code', $oldUser->username)->first();
                $supplierUser && self::addLink($user->id, self::TYPE_SUPPLIER, Supplier::formatToUserLink($supplierUser));
                break;
            case oldUser::TYPE_GUEST://微信服务号
                $wxUser = UserSns::where('uid', $oldUser->id)->first();
                $wxUser && self::addLink($user->id, self::TYPE_WEIXIN, Weixin::formatToUserLink($wxUser));
                break;
        }
        return $user;
    }

    static function formatToUserLink(oldUser $oldUser): array
    {
        return [
            'type' => self::LINK_TYPE_MAP[$oldUser->type],
            'app_id' => 'siyi_old',
            'app_key' => $oldUser->id,
            'app_name' => 'SIYI旧系统',
            'app_data' => $oldUser->toArray(),
        ];
    }

    static function formatToUser(oldUser $oldUser): array
    {
        return [
            'username' => $oldUser->username,
            'nickname' => $oldUser->nickname,
            'mobile' => $oldUser->mobile,
            'email' => $oldUser->email,
            'avatar' => $oldUser->avatar,
            'register_info' => $oldUser->register_info,
            'remark' => $oldUser->description,
            'created_time' => $oldUser->created_at,
            'status' => $oldUser->status,
            'type' => self::USER_TYPE_MAP[$oldUser->type],
            'gender' => self::USER_GENDER_MAP[$oldUser->gender],
        ];
    }
}
