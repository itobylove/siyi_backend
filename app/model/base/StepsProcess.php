<?php

namespace app\model\base;

use support\Db;

class StepsProcess extends BaseModel {
	const TABLE_NAME = 'siyi_steps_process';
	const TABLE_TITLE = '工序-工艺关联表';
	const FIELD_CONFIG = [
		'step_id'    => '工序ID',
		'process_id' => '工艺ID',
	];
	
	/**
	 * 保存工艺的工序
	 *
	 * @param int   $process_id
	 * @param array $step_id_list
	 * @return bool
	 */
	static function saveProcessSteps(int $process_id, array $step_id_list = []): bool {
		return DB::transaction(function() use ($process_id, $step_id_list) {
			self::where('process_id', $process_id)->select('id')->get()->each->delete();
			if(empty($step_id_list)) {
				return true;
			}
			foreach($step_id_list as $step_id) {
				self::create(['step_id' => $step_id, 'process_id' => $process_id]);
			}
			return true;
		});
	}
	
	/**
	 * 保存工序的工艺
	 * @param int   $step_id
	 * @param array $process_id_list
	 * @return bool
	 */
	static function saveStepProcess(int $step_id, array $process_id_list = []): bool {
		return DB::transaction(function() use ($step_id, $process_id_list) {
			self::where('step_id', $step_id)->select('id')->get()->each->delete();
			if(empty($process_id_list)) {
				return true;
			}
			foreach($process_id_list as $process_id) {
				self::create(['step_id' => $step_id, 'process_id' => $process_id]);
			}
			return true;
		});
	}
	
}
