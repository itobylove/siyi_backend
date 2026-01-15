<?php
declare(strict_types=1);

namespace app\model\job;

use app\model\base\BaseModel;

class JobRoutes extends BaseModel {
	const TABLE_NAME = 'siyi_job_routes';
	const TABLE_TITLE = '生产型号';
	
	/**
	 * ERP-MI
	 */
	const TYPE_ERP = 0;
	
	/**
	 * ERP-MI扩展
	 */
	const TYPE_SIYI = 1;
	
	/**
	 * 市场报价MI
	 */
	const TYPE_MARKET = 2;
	
	const FIELD_CONFIG = [
		'job_id'     => '型号ID',
		'mfgpart_id' => '部件ID',
		'step_id'    => '工序ID',
		'process_id' => '工艺ID',
		'erp_id'     => 'ERP-ID',
		'station_id' => '工位ID',
		'pid'        => '父流程ID',
		'type'       => ['title'   => '类型', 'options' => [self::TYPE_ERP => 'ERP扩展', self::TYPE_MARKET => '市场报价']],
	];
}
