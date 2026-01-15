<?php
declare(strict_types=1);

namespace app\model\base;
use app\service\Cache;
use app\model\erp\TSteps;
use exception\BusinessException;
use Respect\Validation\Validator as v;

class Steps extends BaseModel
{
    const TABLE_NAME = 'siyi_steps';
    const TABLE_TITLE = '工序流程表';
	const FIELD_CONFIG = [
		'code'        => '工号',
		'name'        => '名称',
		'plant_id'    => '所属工厂',
		'erp_step_id' => 'ERP工序ID',
	];


    static function saveStep(array $post): bool
    {
        v::input($post, [
            'code' => v::optional(v::notEmpty()->length(1, 64)->setName('工序编号')),
            'name' => v::notEmpty()->length(1, 64)->setName('工艺名称'),
            'erp_step_id' => v::optional(v::IntType()->setName('ERP工序')),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }

	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name','plant_id','status', 'id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime);
	}
	
	/**
	 * 导入ERP参数
	 *
	 * @param int|null $erpId
	 * @return self|null
	 */
	public static function importFromErp(?int $erpId): ?self {
		if(!$erpId) {
			return null;
		}
		$erpData = TSteps::find($erpId);
		if(!$erpData) {
			throw new BusinessException('ERP工序不存在！');
		}
		$data = [
			'name'=>$erpData['name'],'code'=>$erpData['code'],'erp_step_id'=>$erpData['recId'],'plant_id'=>$erpData['plantsId'],
			'status'=>$erpData['ifActive']?1:0,'remark'=>$erpData['note'],'sys'=>1,'sort'=>$erpData['sort']
		];
		$find = self::orWhere(['erp_step_id' => $data['erp_step_id']])->first();
		if($find) {
			$find->update($data);
		} else {
			$find = self::create($data);
		}
		return $find;
	}

	
	/**
	 * 获取本地工序
	 *
	 * @param int         $erpId
	 * @param string|null $field
	 * @param bool        $autoCreate
	 * @return array|string|int|null
	 */
	static function getLocalStep(int $erpId, string $field = null, bool $autoCreate = true): array|string|int|null {
		$allData = Cache::table(self::TABLE_NAME, [], 'erp_step_id'); // 参数映射
		$localData = $allData[$erpId] ?? [];
		if(empty($localData) && $autoCreate) {
			$localData = self::importFromErp($erpId)?->getAttributes();
		}
		return is_null($field) ? $localData : ($localData[$field] ?? null);
	}
	
}
