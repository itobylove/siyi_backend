<?php

namespace app\model\base;

use support\Db;

class StationEquipment extends BaseModel {
	const TABLE_NAME = 'siyi_station_equipment';
	const TABLE_TITLE = '设备-工段关联表';
	const FIELD_CONFIG = [
		'station_id' => '工段ID',
		'equipment_id' => '设备ID',
	];
	
	/**
	 * 保存工段工艺 （一个设备属于多个工段）
	 *
	 * @param int   $type
	 * @param int   $equipment_id
	 * @param array $station_ids
	 * @return bool
	 */
	static function saveEquipmentStation(int $type, int $equipment_id, array $station_ids = []): bool {
		return DB::transaction(function() use ($equipment_id, $station_ids,$type) {
			self::where('equipment_id', $equipment_id)->where('type',$type)->select('id')->get()->each->delete();
			if(empty($station_ids)) {
				return true;
			}
			foreach ($station_ids as $station_id) {
				$data = ['station_id' => $station_id, 'equipment_id' => $equipment_id,'type'=>$type];
				self::create($data);
			}
			return true;
		});
	}
	
	/**
	 * 保存工段设备
	 *
	 * @param int   $type
	 * @param int   $station_id
	 * @param array $equipment_ids
	 * @return bool
	 */
	static function saveStationEquipment(int $type, int $station_id, array $equipment_ids = []): bool {
		return DB::transaction(function() use ($type,$station_id, $equipment_ids) {
			self::where('station_id', $station_id)->where('type',$type)->select('id')->get()->each->delete();
			if(empty($equipment_ids)) {
				return true;
			}
			foreach ($equipment_ids as $equipment_id) {
				$data = ['station_id' => $station_id, 'equipment_id' => $equipment_id,'type'=>$type];
				self::create($data);
			}
			return true;
		});
	}
	
	
}
