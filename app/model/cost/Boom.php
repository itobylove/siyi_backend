<?php

namespace app\model\cost;

use app\model\base\BaseModel;
use app\service\Cache;
use app\service\Erp;

class Boom extends BaseModel {
	const TABLE_NAME = 'siyi_cost_boom';
	const TABLE_TITLE = 'BOOM物料';
	const FIELD_CONFIG = [
		'plant_id'  => '所属工厂',
		'name'      => '名称',
		'code'      => '编码',
		'erp_type'  => '类型',
		'config'    => ['title' => '配置', 'array' => 'json'],
	];
	
	protected $casts=[
		'config'     => 'array',
	];
	
	
	/**
	 * 同步ERP数据
	 * @return int
	 */
	static function downloadFromErp(): int {
		$list = Erp::getMaterialType();
		$ok = 0;
		foreach ($list as $item) {
			$model = self::firstOrNew(['code' => $item['matTypeCode'], 'erp_type' => $item['matTypeCode'],]);
			$model->plant_id = 0;
			$model->name = $item['matTypeName'];
			$model->code = $item['matTypeCode'];
			$model->erp_type = $item['matTypeCode'];
			$model->save() && $ok++;
		}
		return $ok;
	}
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'erp_type', 'id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime);
	}
}
