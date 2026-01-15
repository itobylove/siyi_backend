<?php
declare(strict_types=1);

namespace app\model\erp;


use app\service\Cache;

class TUnit extends ErpModel {
	const TABLE_NAME = 'T_Unit';
	const TABLE_TITLE = '单位';
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		$sql="SELECT recId,name,code,sort,enable,recId AS value,concat(name,' ( ',code,' ) ') AS label FROM ".self::TABLE_NAME." ORDER BY sort";
		return Cache::select($sql, keyBy: $keyBy, db: self::DB_CONN, cacheTime: $cacheTime);
	}
	
}
