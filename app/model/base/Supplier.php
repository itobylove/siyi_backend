<?php

namespace app\model\base;

use app\service\Cache;
use exception\BusinessException;
use Respect\Validation\Validator as v;

class Supplier extends BaseModel
{
    const TABLE_NAME = 'siyi_supplier';
    const TABLE_TITLE = '供应商表';
    const FIELD_CONFIG = [
        'code' => '编号',
        'name' =>  '名称',
        'phone' => '电话',
        'address' => '地址',
        'erp_supplier_id' => 'ERP供应商ID',
    ];

    static function saveSupplier(array $post): bool
    {
        v::input($post, [
            'code' => v::notEmpty()->length(1, 64)->setName('供应商编号'),
            'name' => v::notEmpty()->length(1, 64)->setName('供应商名称'),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }


    static function deleteSupplier(array $post):bool
    {
        try {
            $supplier = self::findMany($post['ids']);
            if ($supplier->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'code', 'id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime);
	}
}
