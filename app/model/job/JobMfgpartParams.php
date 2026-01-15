<?php
declare(strict_types=1);

namespace app\model\job;

use app\model\base\BaseModel;

class JobMfgpartParams extends BaseModel {
	const TABLE_NAME = 'siyi_job_mfgpart_params';
	const TABLE_TITLE = '工程参数';
	const FIELD_CONFIG = [
		'job_id'          => '型号ID',
		'mfgpart_id'      => '部件ID',
		'parameter_id'    => '参数ID',
		'parameter_value' => '参数值',
		'erp_id'          => 'ERP-ID',
	];
}
