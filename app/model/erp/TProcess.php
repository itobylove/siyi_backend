<?php

namespace app\model\erp;

use app\service\Cache;

class TProcess extends ErpModel {
	const TABLE_NAME = 'T_Process';
	const TABLE_TITLE = '工艺表';
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		$sql = 'select p.recId,p.code,p.name,p.sort,p.ifActive,pp.plantsId,p.name as label,p.recId as value
from T_Process as p
	inner join T_ProcessPlant AS pp on pp.processId=p.recId
 order by p.sort ';
		return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
	}
}
