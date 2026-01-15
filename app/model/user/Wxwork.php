<?php
declare(strict_types=1);

namespace app\model\user;

use app\model\Old\User as OldUser;
use exception\BusinessException;

class Wxwork extends UserLink
{
    const LINK_TYPE = UserLink::TYPE_WXWORK;


    static function validateUser(array $wwUser): ?User
    {
        $userLink = self::where(['type' => self::LINK_TYPE, 'app_key' => $wwUser['openid']])->first();
        if (empty($userLink->id)) {
            $linkData = self::formatToUserLink($wwUser);
            // 去旧系统查询是否有关联
            $userLink2 = OldUser::where(['wxname' => $linkData['username']])->first();
            if (!empty($userLink2->uid)) {
                // 旧系统有,拉取用户，并关联
                $user = Old::validateUser($userLink2->id);
                self::addLink(self::LINK_TYPE, $user->id, $linkData);
                return $user;
            }
            if (in_array(self::LINK_TYPE, self::AUTO_REGISTER_TYPE)) {
                $userInfo = self::formatToUser($wwUser) + ['register_info' => '通过企业微信注册'];
                try {
                    [$user,] = self::createUser($linkData, $userInfo);
                } catch (\Exception $e) {
                    throw BusinessException::error(BusinessException::WW_REGISTER_FAIL, '注册失败:' . $e->getMessage(), $wwUser);
                }
                return $user;
            } else {
                throw BusinessException::error(BusinessException::WW_NOT_INIT, '', $wwUser);
            }
        }
        return parent::validateUserLink($userLink, self::LINK_TYPE, $wwUser);
    }

    static function getUserInfo(string $username)
    {
        try {
            $wwUser = (new \app\service\WxWork)->getUser($username);
        } catch (BusinessException $e) {
            $result = $e->getData();
            if ($result['errcode'] === 60111) {
                return []; // 不存在
            }
            throw $e;
        }
        return $wwUser;
    }

    static function formatToUser(array $wwInfo): array
    {
        return [
            'username' => $wwInfo['userid'],
            'nickname' => $wwInfo['name'],
            'type' => User::TYPE_SUPPLIER,
            'status' => User::STATUS_ACTIVE,
        ];
    }

    static function formatToUserLink(array $wwInfo): array
    {
        return [
            'app_id' => 'wxwork',
            'app_key' => $wwInfo['userid'],
            'app_name' => '企业微信',
            'app_data' => $wwInfo,
        ];
    }
}
