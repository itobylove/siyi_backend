<?php

namespace app\controller\base;

use helper\Str;
use support\Response;
use app\model\base\Station;
use app\model\base\Process;
use app\model\base\ProcessStation;
use Respect\Validation\Validator as v;

class ProcessStationController extends Controller {
	
	
	public function config(): Response {
		$columns = ['plant_id_text#工厂#h', 'name#工段','code#代码#h','status_text#状态', 'sort#排序#h', 'created_time#创建时间#h', 'created_uid_text#创建人#h', 'updated_time#更新时间#h', 'updated_uid_text#更新人#h', 'id#ID#h'];
		$option = Station::getFieldOptions() + [
			'station_id' => array_column(Station::getSelectOptions(), null, 'id'),
		];
		return $this->_showTable($columns, $option, 'process_station');
	}
	
	/**
	 * 列表
	 * @return Response
	 */
	function list(): Response {
		$where=$this->get['where'] ?? [];
		if(empty($where['process_id'])){
			return $this->_showList();
		}
		$fields = ['s.*','ps.id as sid'];
		$whereRule = ['process_id' => 'p.id'];
		$list = ProcessStation::alias('ps')->filterByRules($where, $whereRule)
                ->joinModel(Process::class, 'p', 'p.id = ps.process_id')
				->joinModel(Station::class, 's', 's.id = ps.station_id')
                ->select($fields)->orderBy('ps.sort', 'asc')->orderBy('ps.id', 'asc')->get()->toArray();
		return $this->_showList(Station::listFormat($list));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$process_id= $this->post['process_id'] ?? null;
		$station_ids= $this->post['station_ids'] ?? null;
		v::intVal()->min(1)->setName('工艺')->assert($process_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('工段')->assert($station_ids);
		ProcessStation::saveProcessStation($process_id, $station_ids);
		return success($station_ids, '添加成功');
	}
	
	
	/**
	 * 删除
	 */
	function delete(): Response {
		$id = $this->post['sid'] ?? ($this->post['sids']??[]);
		$ids = is_array($id) ? $id : [$id];
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		$res=ProcessStation::whereIn('id', $ids)->delete();
		return $res?success($res, '删除成功'):error('删除失败');
	}
}
