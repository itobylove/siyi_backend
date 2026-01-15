<?php
declare(strict_types=1);

namespace app\model\base;

use app\service\Cache;
use app\model\erp\TUnit;
use exception\BusinessException;
use Respect\Validation\Validator as v;


class Unit extends BaseModel
{
    const TABLE_NAME = 'siyi_unit';
    const TABLE_TITLE = '单位表';
    const FIELD_CONFIG = [
	    'code'        => '编号',
	    'name'        => '名称',
	    'erp_unit_id' => 'ERP的单位ID'
    ];
	const IGNORE_IDS = [8]; // 忽略的ID 8:无
	
	static function saveUnit(array $post): bool
    {
        v::input($post, [
            'code' => v::notEmpty()->length(1, 64)->setName('单位编号'),
            'name' => v::notEmpty()->length(1, 64)->setName('单位名称'),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }


    static function deleteUnit(array $post): bool
    {
        try {
            $unit = self::findMany($post['ids']);
            if ($unit->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }

    public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
        return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'code', 'erp_unit_id','id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime);
    }
	
	/**
	 * 导入ERP参数
	 *
	 * @param int|null $erpUnitId
	 * @return self|null
	 */
	public static function importFromErp(?int $erpUnitId): ?self {
		if(!$erpUnitId || in_array($erpUnitId, self::IGNORE_IDS)) {
			return null;
		}
		$erpUnit = TUnit::find($erpUnitId);
		if(!$erpUnit) {
			throw new BusinessException('ERP单位不存在！');
		}
		$data = [
			'name'=>$erpUnit['name'],'code'=>$erpUnit['code'],'erp_unit_id'=>$erpUnit['recId'],
			'status'=>$erpUnit['enable']?1:0,'remark'=>$erpUnit['note'],'sys'=>1,
		];
		$find = self::orWhere(['erp_unit_id' => $data['erp_unit_id']])->first();
		if($find) {
			$find->update($data);
		} else {
			$find = self::create($data);
		}
		self::clearCache();
		return $find;
	}
	
	/**
	 * 清除缓存
	 * @return void
	 */
	public static function clearCache(): void {
		parent::clearCache();
		self::getSelectOptions(null,-1);
	}


}
