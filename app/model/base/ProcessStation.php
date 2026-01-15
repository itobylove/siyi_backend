<?php

namespace app\model\base;

use support\Db;
use app\service\Cache;

class ProcessStation extends BaseModel {
	const TABLE_NAME = 'siyi_process_station';
	const TABLE_TITLE = '工艺-工段关联表';
	const FIELD_CONFIG = [
		'process_id' => '工艺ID',
		'station_id' => '工段ID',
	];
	
	/**
	 * 保存工段工艺 （一个工段对应多个工艺）
	 *
	 * @param int   $station_id
	 * @param array $process_ids
	 * @return bool
	 */
	static function saveStationProcess(int $station_id, array $process_ids = []): bool {
		return DB::transaction(function() use ($station_id, $process_ids) {
			self::where('station_id', $station_id)->select('id')->get()->each->delete();
			if(empty($process_ids)) {
				return true;
			}
			foreach ($process_ids as $process_id) {
				self::create(['station_id' => $station_id, 'process_id' => $process_id]);
			}
			return true;
		});
	}
	
	/**
	 * 保存工艺工段 （一个工艺对应多个工段）
	 * @param $process_id
	 * @param $station_ids
	 * @return bool
	 */
	static function  saveProcessStation($process_id, $station_ids): bool {
		return DB::transaction(function() use ($process_id, $station_ids) {
			self::where('process_id', $process_id)->select('id')->get()->each->delete();
			if(empty($station_ids)) {
				return true;
			}
			foreach ($station_ids as $station_id) {
				self::create(['process_id' => $process_id, 'station_id' => $station_id]);
			}
			return true;
		});
	}
	
	
	/**
	 * 获取工艺下的工段
	 *
	 * @param int $process_id
	 * @param int $cacheTime
	 * @return array
	 */
	static function getProcessStation(int $process_id, int $cacheTime = 60): array {
		$sql = "SELECT ps.process_id,s.* FROM " . self::TABLE_NAME . " as  ps left join " . Station::TABLE_NAME . " as s on  s.id = ps.station_id ";
		$allList = Cache::select($sql, cacheTime: $cacheTime);
		return array_filter($allList, fn($v) => $v['process_id'] == $process_id && !empty($v['status']));
	}
	
}
