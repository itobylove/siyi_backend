<?php

namespace app\controller\base\bak;

use support\Response;
use app\model\base\Station;
use app\model\base\Process;
use app\model\base\ProcessStation;
use app\controller\base\Controller;
use Respect\Validation\Validator as v;

class StationProcessController extends Controller {
	
	
	public function config(): Response {
		$columns = ['id#ID#H','plant_id_text#工厂','code#编码','name#工艺','unit_id_text#单位', 'erp_process_id_text#ERP工艺#H', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
		$option = Process::getFieldOptions() + [
			'process_id' => array_column(Process::getSelectOptions(), null, 'id'),
		];
		return $this->_showTable($columns, $option, 'process_station');
	}
	
	/**
	 * 列表
	 * @return Response
	 */
	function list(): Response {
		$where=$this->get['where'] ?? [];
		if(empty($where['station_id'])){
			return $this->_showList();
		}
		$fields = ['e.*','ps.id as sid'];
		$whereRule = ['station_id' => 's.id'];
		$list = ProcessStation::alias('ps')->filterByRules($where, $whereRule)
                ->joinModel(Station::class, 's', 's.id = ps.station_id')
                ->joinModel(Process::class, 'e', 'e.id = ps.process_id')
		                        ->select($fields)->orderBy('ps.sort', 'asc')->orderBy('ps.id', 'asc')->get()->toArray();
		return $this->_showList(Process::listFormat($list));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$station_id= $this->post['station_id'] ?? null;
		$process_ids= $this->post['process_ids'] ?? null;
		v::intVal()->min(1)->setName('工段')->assert($station_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('工艺')->assert($process_ids);
		ProcessStation::saveStationProcess($station_id, $process_ids);
		return success($process_ids, '添加成功');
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
