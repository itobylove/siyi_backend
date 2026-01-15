<?php
declare(strict_types=1);

namespace app\model\erp;


use app\service\Cache;

class SParameters extends ErpModel {
	const TABLE_NAME = 'S_Parameters';
	const TABLE_TITLE = '参数';
	
	public static function getSelectOptions(array $ids = [], ?string $keyBy = null, int $cacheTime = 600): array {
		$sql = "SELECT recId, name, code, recId as value,name as  label FROM S_Parameters";
		$ids = array_filter($ids, fn($id) => is_numeric($id));
		if($ids) {
			$sql .= " WHERE recId IN (" . implode(',', $ids) . ")";
		}
		return Cache::select($sql, keyBy: $keyBy, db: self::DB_CONN, cacheTime: $cacheTime);
	}
}
