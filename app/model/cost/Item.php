<?php

namespace app\model\cost;

use app\model\base\BaseModel;
use app\service\Cache;

class Item extends BaseModel {
	const TABLE_NAME ='siyi_cost_item';
	const TABLE_TITLE = '成本项';
	const FIELD_CONFIG = [
		'plant_id'          => '所属工厂',
		'name'              => '名称',
		'type'              => ['title' => '类型',  'options'=>[
			'boom'            => 'BOM物料',
			'outwork'         => '外协加工',
			'process_dynamic' => '工序成本-动态',
			'process_static'  => '工序成本-固定',
			'manger'          => '管理成本',
			'others'          => '其他成本',
		],'index' => true],
		'boom_id'=> 'BOM ID',
		'erp_parameters'    => ['title' => 'ERP参数', 'array' => 'json'],
		'config'            => ['title' => '配置', 'array' => 'json'],
	];
	protected $casts=[
		'erp_parameters'     => 'array',
		'config'     => 'array',
	];
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'type', 'id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime);
	}
	
	
	
}
