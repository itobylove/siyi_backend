<?php
declare(strict_types=1);

namespace app\model\job;

use app\model\base\BaseModel;

class JobMfgParts extends BaseModel {
	const TABLE_NAME = 'siyi_job_mfgparts';
	const TABLE_TITLE = '生产部件';
	
	/**
	 * 类型-部件
	 */
	const FLAG_P = 'P';
	
	/**
	 * 类型-物料
	 */
	const FLAG_M = 'M';
	
	const LAYER_TYPE_OUTER = 0;
	const LAYER_TYPE_INNER = 2;
	
	const FIELD_CONFIG = [
		'name'       => '名称',
		'code'       => '编码',
		'job_id'     => '型号ID',
		'erp_id'     => 'ERP-ID',
		'part_level' => '层级',
		'flag_pm'    => ['title' => '类型', 'options' => [self::FLAG_M => '制造部件', self::FLAG_P => 'BOM物料']],
		'layer_type' => ['title'   => '类型', 'options' => [self::LAYER_TYPE_OUTER => '外层', self::LAYER_TYPE_INNER => '内层']],
	];
	
}
