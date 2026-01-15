<?php
declare(strict_types=1);

namespace app\model\user;

use app\model\erp\TUser;
use exception\BusinessException;

class Erp extends UserLink
{
    /**
     * 验证用户
     *
     * @param string $username 用户名
     * @param string|null $password 密码
     * @return User|null
     */
    static function validateUser(string $username, string|null $password = null): ?User
    {
        $erpUser = TUser::where(['loginName' => $username])->first();
        if (empty($erpUser)) {
            throw BusinessException::error(BusinessException::ERP_NOT_EXIST); //不存在
        }
        if (!is_null($password) && md5($password) !== $erpUser->password) {
            throw BusinessException::error(BusinessException::ERP_PASSWORD_ERROR); //密码错误
        }
        if (!$erpUser->ifActive) {
            throw BusinessException::error(BusinessException::ERP_DISABLED); //禁用
        }
        return self::pullUser($erpUser);
    }

    /**
     * 同步用户,从旧系统拉取用户到本地
     * @param TUser $erpUser
     * @return User|null
     */
    static function pullUser(TUser $erpUser): ?User
    {
        if ($user = self::getUser((string)$erpUser->recId, self::TYPE_ERP)) {
            return $user;
        }
        return self::createUser(self::formatToUserLink($erpUser), self::formatToUser($erpUser)); //创建(更新)用户和关联
    }

    static function formatToUserLink(TUser $erpUser): array
    {
        return [
            'type' => self::TYPE_ERP,
            'app_id' => 'cimforce',
            'app_key' => $erpUser->recId,
            'app_name' => '思方云2ERP-员工',
            'app_data' => $erpUser->toArray(),
        ];
    }

    static function formatToUser(TUser $erpUser): array
    {
        return [
            'username' => $erpUser->loginName,
            'nickname' => $erpUser->employeeName,
            'mobile' => $erpUser->employeePhone,
            'email' => $erpUser->employeeEmail,
            'type' => User::TYPE_EMPLOYEE,
            'gender' => 1,
            'register_info' => '从ERP注册',
            'status' => $erpUser->ifActive ? User::STATUS_ACTIVE : User::STATUS_DISABLED,
        ];
    }
}
