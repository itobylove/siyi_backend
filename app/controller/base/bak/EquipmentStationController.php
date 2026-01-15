<?php

namespace app\controller\base\bak;

use support\Response;
use app\model\base\Station;
use app\model\base\Equipment;
use app\controller\base\Controller;
use app\model\base\StationEquipment;
use Respect\Validation\Validator as v;

class EquipmentStationController extends Controller {
	
	
	public function config(): Response {
		$columns = ['plant_id_text#工厂','name#工段','code#代码','status_text#状态', 'sort#排序#h', 'created_time#创建时间', 'created_uid_text#创建人#h', 'updated_time#更新时间', 'updated_uid_text#更新人#h', 'id#ID'];
		$option = Station::getFieldOptions() + [
			'station_id' => array_column(Station::getSelectOptions(), null, 'id'),
		];
		return $this->_showTable($columns, $option, 'station_equipment');
	}
	
	/**
	 * 列表
	 * @return Response
	 */
	function list(): Response {
		$where=$this->get['where'] ?? [];
		if(empty($where['equipment_id'])){
			return $this->_showList();
		}
		$fields = ['s.*','se.id as sid'];
		$whereRule = ['equipment_id' => 'e.id'];
		$list = StationEquipment::alias('se')->filterByRules($where, $whereRule)
                ->joinModel(Equipment::class, 'e', 'e.id = se.equipment_id')
                ->joinModel(Station::class, 's', 's.id = se.station_id')
                ->select($fields)->orderBy('se.sort', 'asc')->orderBy('se.id', 'asc')->get()->toArray();
		return $this->_showList(Station::listFormat($list));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$type = $this->post['type'] ?? Equipment::TYPE_EQUIPMENT;
		$equipment_id= $this->post['equipment_id'] ?? null;
		$station_ids= $this->post['station_ids'] ?? null;
		v::intVal()->min(1)->setName('设备')->assert($equipment_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('工段')->assert($station_ids);
		StationEquipment::saveEquipmentStation($type,$equipment_id, $station_ids);
		return success($station_ids, '添加成功');
	}
	
	
	/**
	 * 删除
	 */
	function delete(): Response {
		$id = $this->post['sid'] ?? ($this->post['sids']??[]);
		$ids = is_array($id) ? $id : [$id];
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		$res=StationEquipment::whereIn('id', $ids)->delete();
		return $res?success($res, '删除成功'):error('删除失败');
	}
}
