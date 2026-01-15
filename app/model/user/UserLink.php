<?php
declare(strict_types=1);

namespace app\model\user;

use app\model\erp\TUser;
use app\model\erp\MSupplier;
use app\model\base\BaseModel;
use exception\BusinessException;
use Illuminate\Database\Eloquent\Builder;
use support\Db;


class UserLink extends BaseModel
{
    const TABLE_NAME = 'siyi_user_link';
    const TABLE_TITLE = '用户关联表';

    public $casts = [
        'app_data' => 'json',
    ];

    const FIELD_CONFIG = [
        'type' => ['title' => '类型',
            'options' => [
                0 => '旧系统', 1 => '员工', 2 => '供应商',
                3 => '客户', 4 => '企业微信', 5 => '微信服务号',
                6 => 'OA', 7 => 'HR', 8 => 'API'
            ],
        ],
        'user_id' => '用户ID',
        'app_id' => '应用ID',
        'app_key' => '应用key',
        'app_name' => '应用名称',
        'app_data' => '应用数据',
    ];

    /**
     * 旧系统
     */
    const TYPE_OLD = 0;
    /**
     * ERP
     */
    const TYPE_ERP = 1;
    /**
     * 供应商
     */
    const TYPE_SUPPLIER = 2;
    /**
     * 客户
     */
    const TYPE_CUSTOMER = 3;
    /**
     * 微信服务号
     */
    const TYPE_WEIXIN = 4;
    /**
     * 企业微信
     */
    const TYPE_WXWORK = 5;
    /**
     * OA
     */
    const TYPE_OA = 6;
    /**
     * HR
     */
    const TYPE_HR = 7;
    /**
     * API
     */
    const TYPE_API = 8;
    const TYPE_LIST = [
        self::TYPE_OLD => 'old',
        self::TYPE_ERP => 'employee',
        self::TYPE_SUPPLIER => 'supplier',
        self::TYPE_CUSTOMER => 'customer',
        self::TYPE_WEIXIN => 'weixin',
        self::TYPE_WXWORK => 'wxwork',
        self::TYPE_OA => 'oa',
        self::TYPE_HR => 'hr',
        self::TYPE_API => 'api',
    ];

    /**
     * 默认自动注册的类型
     */
    const AUTO_REGISTER_TYPE = [
        self::TYPE_ERP,
        self::TYPE_SUPPLIER,
        self::TYPE_CUSTOMER,
        self::TYPE_WXWORK,
        self::TYPE_WEIXIN,
    ];

    /**
     * 获取关联用户
     * @param string $app_key
     * @param int $type
     * @return User|null
     */
    static function getUser(string $app_key, int $type): ?User
    {
        $link = self::where(['app_key' => $app_key, 'type' => $type])->first();
        return $link ? User::getUser($link->user_id) : null;
    }


    /**
     * 创建用户关联
     * @param array $linkData
     * @param array $userData
     * @return User
     */
    static function createUser(array $linkData, array $userData): User
    {
        if (self::where(['type' => $linkData['type'], 'app_key' => $linkData['app_key']])->exists()) {
            throw BusinessException::error('用户关联关系已存在');
        }
        $userData['password'] = password_hash((string)rand(1000, 9999), PASSWORD_DEFAULT);
        Db::beginTransaction();
        try {
            $user = User::create($userData);
            $linkData['user_id'] = $user->id;
            self::create($linkData);
            Db::commit();
        } catch (\Exception $e) {
            Db::rollBack();
            throw BusinessException::error('创建用户失败：' . $e->getMessage());
        }
        return $user;
    }

    /**
     * 添加用户关联
     * @param int $uid
     * @param int $type
     * @param array $linkData
     * @return void
     */
    static function addLink(int $uid, int $type, array $linkData): void
    {
        $linkData['user_id'] = $uid;
        $linkData['type'] = $type;
        self::create($linkData);
    }










    static function validateUserLink(self $userLink, string $type, $userData = []): User
    {
        if (empty($userLink->user_id)) {
            throw BusinessException::error(BusinessException::USER_NOT_LINK);
        }
        return User::validateUser($userLink->user_id);
    }

}
