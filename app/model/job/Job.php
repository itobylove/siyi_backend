<?php
declare(strict_types=1);

namespace app\model\job;

use app\model\base\BaseModel;

class Job extends BaseModel {
	const TABLE_NAME = 'siyi_job';
	const TABLE_TITLE = '生产型号';
	const FIELD_CONFIG = [
		'part_num' => '型号',
		'part_rev'  => '版本',
		'plant_id'  => '工厂',
		'erp_id'    => 'ERP-ID',
	];
}
