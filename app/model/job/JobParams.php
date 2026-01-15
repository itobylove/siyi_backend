<?php
declare(strict_types=1);

namespace app\model\job;

use app\model\base\BaseModel;

class JobParams extends BaseModel {
	const TABLE_NAME = 'siyi_job_params';
	const TABLE_TITLE = '市场参数';
	const FIELD_CONFIG = [
		'job_id'          => '型号ID',
		'parameter_id'    => '参数ID',
		'parameter_value' => '参数值',
		'erp_id'          => 'ERP-ID',
	];
}
