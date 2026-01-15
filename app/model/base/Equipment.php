<?php
declare(strict_types=1);
namespace app\model\base;

use app\service\Cache;

class Equipment extends BaseModel
{
    const TABLE_NAME = 'siyi_equipment';
    const TABLE_TITLE = '设备表';
	
	/**
	 * 设备类型
	 */
	const TYPE_EQUIPMENT=0;
	
	/**
	 * 设备组
	 */
	const TYPE_GROUP=1;
	const FIELD_CONFIG = [
		'type'             => ['title'   => '类型', 'options' => [self::TYPE_EQUIPMENT => '设备', self::TYPE_GROUP => '设备组']],
		'pid'              => '父级ID',
		'code'             => '编号',
		'name'             => '名称',
		'model'            => '型号',
		'plant_id'         => '工厂',
		'supplier_id'      => '供应商ID',
		'station_ids' => ['title'=>'工段ID','array'=>','], //虚拟的，不保存到数据库
		'erp_equipment_id' => 'ERP设备ID',
		
	];


	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'code','plant_id', 'id'=>'value', 'name'=>'label'], keyBy: $keyBy, cacheTime: $cacheTime,where:
			fn($query)=>$query->where('type', self::TYPE_EQUIPMENT));
	}
	
	public static function getGroupOptions($fields = ['id','plant_id', 'type', 'name', 'id' => 'value', 'name' => 'label', 'status', 'sort']): array {
//		return array_filter(Cache::table(self::TABLE_NAME, $fields), fn($item) => $item['type'] === self::TYPE_GROUP);
		return Cache::table(self::TABLE_NAME, $fields,where: function($query){ $query->where('type', self::TYPE_GROUP);});
	}
	
}
