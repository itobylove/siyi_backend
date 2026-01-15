<?php

namespace app\model\cost;

use app\model\base\BaseModel;

class Config extends BaseModel {
	const TABLE_TITLE = '成本配置';
	const TABLE_NAME = 'siyi_cost_config';
	const FIELD_CONFIG = [
		'plant_id'   => '所属工厂',
		'type' => ['title' => '类型', 'options' => ['process_boom' => '工序BOOM用量']],
		'item_id'    => '成本项',
		'process_id' => '工艺',
		'step_id'    => '工序',
		'boom_id'    => 'BOM ID',
		'parameters' => ['title' => 'ERP参数', 'array' => 'json'],
		'config'     => ['title' => '配置', 'array' => 'json'],
	];
	protected $casts=[
		'parameters' => 'array',
		'config'     => 'array',
	];
}
