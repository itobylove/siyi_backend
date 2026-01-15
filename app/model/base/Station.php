<?php

namespace app\model\base;

use app\service\Cache;

class Station extends BaseModel {
	const TABLE_NAME = 'siyi_station';
	const TABLE_TITLE = '工作站(工段)';
	const FIELD_CONFIG = [
		'code'       => '代码',
		'name'       => '名称',
		'plant_id' => '所属工厂',
		'process_ids' => ['title'=>'工艺ID','array'=>','], //虚拟的，不保存到数据库
	];
	

    public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
        return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'plant_id','status', 'id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime);
    }
	
	
}
