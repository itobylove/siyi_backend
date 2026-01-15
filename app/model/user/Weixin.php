<?php
declare(strict_types=1);

namespace app\model\user;

use app\model\old\UserSns;
use app\model\old\UserSns as OldUserLink;
use app\model\user\old as Old;
use exception\BusinessException;

class Weixin extends UserLink
{
    const LINK_TYPE = UserLink::TYPE_WEIXIN;


    static function validateUser(array $wxUser): ?User
    {
        $where = ['type' => self::LINK_TYPE, 'app_key' => $wxUser['openid'], 'app_id' => $wxUser['appid'] ?? null];
        $userLink = self::where(array_filter($where))->first();  // 查询是否有关联
        if (empty($userLink->id)) {
            // 去旧系统查询是否有关联
            $userLink2 = OldUserLink::where(['openid' => $wxUser['openid']])->first();
            if (!empty($userLink2->uid)) {
                // 旧系统有,拉取用户，并关联
                $user = Old::validateUser($userLink2->uid);
                self::addLink(self::LINK_TYPE, $user->id, self::formatToUserLink($wxUser));
                return $user;
            }
            if (in_array(self::LINK_TYPE, self::AUTO_REGISTER_TYPE)) {
                $userInfo = self::formatToUser($wxUser) + ['register_info' => '通过个人微信注册'];
                try {
                    [$user,] = self::createUser(self::formatToUserLink($wxUser), $userInfo);
                } catch (\Exception $e) {
                    throw BusinessException::error(BusinessException::WX_REGISTER_FAIL, '注册失败:' . $e->getMessage(), $wxUser);
                }
                return $user;
            } else {
                throw BusinessException::error(BusinessException::WX_NOT_INIT, '', $wxUser);
            }
        }
        return parent::validateUserLink($userLink, self::LINK_TYPE, $wxUser);
    }

    static function formatToUser(array $wxInfo = []): array
    {
        return [
            'username' => $wxInfo['openid'],
            'nickname' => $wxInfo['nickname'] ?? '',
            'type' => User::TYPE_GUEST,
            'status' => User::STATUS_ACTIVE,
        ];
    }

    static function formatToUserLink(UserSns $wxInfo): array
    {
        return [
            'type' => self::TYPE_WEIXIN,
            'app_id' => $wxInfo->appid ?? config('weixin.mp_appid'),
            'app_name' => '微信服务号',
            'app_key' => $wxInfo->openid,
            'data' => $wxInfo->toArray(),
        ];
    }
}
