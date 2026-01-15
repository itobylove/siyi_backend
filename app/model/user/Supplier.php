<?php
declare(strict_types=1);

namespace app\model\user;

use app\model\erp\MSupplier;

class Supplier extends UserLink
{
    const LINK_TYPE = UserLink::TYPE_SUPPLIER;


    static function formatToUser(array $supplier = []): array
    {
        if (empty($supplier['recId'])) return [];
        return [
            'username' => $supplier['code'],
            'nickname' => $supplier['nickName'],
            'mobile' => $supplier['mobilePhone'],
            'email' => $supplier['email'],
            'type' => User::TYPE_SUPPLIER,
            'status' => $supplier['ifActive'] ? User::STATUS_ACTIVE : User::STATUS_DISABLED,
        ];
    }

    static function formatToUserLink(MSupplier $supplier): array
    {
        return [
            'type' => User::TYPE_SUPPLIER,
            'app_id' => 'cimforce',
            'app_key' => $supplier->id,
            'app_name' => '供应商',
            'app_data' => $supplier->toArray(),
        ];
    }
}
