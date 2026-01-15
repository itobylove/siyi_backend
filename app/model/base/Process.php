<?php
declare(strict_types=1);

namespace app\model\base;

use app\service\Cache;
use app\model\user\Erp;
use app\model\erp\TSteps;
use app\model\erp\TProcess;
use exception\BusinessException;
use app\model\erp\TStepsProcess;
use Respect\Validation\Validator as v;

class Process extends BaseModel
{
    const TABLE_NAME = 'siyi_process';
    const TABLE_TITLE = '工艺流程表';
	const FIELD_CONFIG = [
		'code'           => '工号',
		'name'           => '名称',
		'plant_id'       => '所属工厂',
		'unit_id'        => '单位',
		'erp_process_id' => 'ERP工艺ID',
		'step_ids'        => ['title' => '工序', 'array' => ','], // 虚拟的
	];
	
	

	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(self::TABLE_NAME, ['id', 'name', 'plant_id','unit_id','status', 'id'=>'value', 'name'=>'label'],$keyBy,$cacheTime);
	}

    static function saveProcess(array $post): bool
    {
        v::input($post, [
	        'plant_id' => v::Number()->length(1)->setName('工厂'),
            'code' => v::optional(v::notEmpty()->length(1, 64)->setName('工艺编号')),
            'name' => v::notEmpty()->length(1, 64)->setName('工艺名称'),
	        'erp_process_id' => v::optional(v::IntType()->setName('ERP工艺ID')),
            'step_ids' =>  v::optional(v::arrayType()->each(v::intType()->positive()))->setName('工序ID'),
        ]);
		$step_ids= $post['step_ids']??null; unset($post['step_ids']);
        try {
            $process=self::updateOrCreate(['id' => $post['id'] ?? null], $post);
			is_array($step_ids) && StepsProcess::saveProcessSteps($process['id'],$step_ids);  //同步关联数据
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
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
		$allProcess = TProcess::getSelectOptions('recId');
		$erpData = $allProcess[$erpId] ?? [];
		if(!$erpData) {
			throw new BusinessException('ERP工艺不存在！');
		}
		$erpStepIds= TStepsProcess::where('processId', $erpData['recId'])->select(['stepsId'])->get()->pluck('stepsId')->toArray();
		foreach ($erpStepIds as $erpStepId){
			Steps::importFromErp($erpStepId);
		}
		$stepIds= Steps::whereIn('erp_step_id', $erpStepIds)->select(['id'])->get()->pluck('id')->toArray();
		$find= self::where('erp_process_id', $erpData['recId'])->first();
		$data = [
			'name'     => $erpData['name'], 'code' => $erpData['code'], 'erp_process_id' => $erpData['recId'],
			'plant_id' => $erpData['plantsId'],
			'step_ids'  => $stepIds,
			'status' => $erpData['ifActive'] ? 1 : 0, 'sys' => 1, 'sort' => is_numeric($erpData['sort'])?$erpData['sort']:0,
			'id'       => $find['id'] ?? null,
		];
		return self::saveProcess($data)? self::find($erpData['recId']) : null;
		
	}
	
	/**
	 * 清除缓存
	 * @return void
	 */
	public static function clearCache(): void {
		self::getSelectOptions(null,-1);
	}
	
	/**
	 * 获取本地工艺
	 *
	 * @param int         $erpId
	 * @param string|null $field
	 * @param bool        $autoCreate
	 * @return array|string|int|null
	 */
	static function getLocalProcess(int $erpId, string $field = null, bool $autoCreate = true): array|string|int|null {
		$allData = Cache::table(self::TABLE_NAME, [], 'erp_process_id'); // 参数映射
		$localData = $allData[$erpId] ?? [];
		if(empty($localData) && $autoCreate) {
			$localData = self::importFromErp($erpId)?->getAttributes();
		}
		return is_null($field) ? $localData : ($localData[$field] ?? null);
	}
	
	
	
}
