<?php

namespace app\model\base;

use support\Db;

class StationParameters extends BaseModel {
	const TABLE_NAME = 'siyi_station_parameters';
	const TABLE_TITLE = '工段-参数关联表';
	const FIELD_CONFIG = [
		'station_id' => '工段ID',
		'parameter_id' => '设备ID',
	];
	
	/**
	 * 保存参数-工段 （一个参数属于多个工段）
	 *
	 * @param int   $parameter_id
	 * @param array $station_ids
	 * @return bool
	 */
	static function saveParameterStation(int $parameter_id, array $station_ids = []): bool {
		return DB::transaction(function() use ($parameter_id, $station_ids) {
			self::where('parameter_id', $parameter_id)->select('id')->get()->each->delete();
			if(empty($station_ids)) {
				return true;
			}
			foreach ($station_ids as $station_id) {
				$data = ['station_id' => $station_id, 'parameter_id' => $parameter_id];
				self::create($data);
			}
			return true;
		});
	}
	
	/**
	 * 保存工段-参数（一个工段包含多个参数）
	 *
	 * @param $station_id
	 * @param array $parameter_ids
	 * @return bool
	 */
	static function saveStationParameter($station_id, array $parameter_ids = []): bool {
		return DB::transaction(function() use ($station_id, $parameter_ids) {
			self::where('station_id', $station_id)->select('id')->get()->each->delete();
			if(empty($parameter_ids)) {
				return true;
			}
			foreach ($parameter_ids as $parameter_id) {
				$data = ['station_id' => $station_id, 'parameter_id' => $parameter_id];
				self::create($data);
			}
			return true;
		});
	}
	
	
}
