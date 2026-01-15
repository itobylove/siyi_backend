<?php

namespace app\model\erp;

use app\service\Cache;

class TSteps extends ErpModel {
	const TABLE_NAME = 'T_Steps';
	const TABLE_TITLE = '工序表';
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		$sql = 'select recId,plantsId,code,name,sort,ifActive,name as label,recId as value from T_Steps order by sort';
		return Cache::select($sql, keyBy: $keyBy, db: self::DB_CONN, cacheTime: $cacheTime);
	}
}
