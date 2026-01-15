<?php

namespace app\controller\base;

use app\service\Erp;
use support\Response;
use app\service\Cache;
use app\model\user\User;
use app\model\base\Station;
use app\model\base\Supplier;
use app\model\base\Equipment;
use app\model\base\StationEquipment;
use Respect\Validation\Validator as v;

class StationEquipmentController extends Controller {
	
	
	public function config(): Response {
		$columns = ['id#ID#H','name#设备','code#编码#h',  'model#型号#h', 'supplier_id_text#供应商#h', 'user_id_text#设备账号#h', 'erp_equipment_id_text#ERP设备#H', 'status_text#状态', 'sort#排序#h', 'created_uid_text#创建人#h', 'created_time#创建时间#h', 'updated_uid_text#更新人#h', 'updated_time#更新时间#h'];
		$option = Equipment::getFieldOptions() + [
			'pid'              => Equipment::getGroupOptions(),
			'equipment_id'     => Equipment::getSelectOptions(),
			'supplier_id'      => Supplier::getSelectOptions(),
			'erp_equipment_id' => Erp::getEquipmentList(),
			'user_id'          => array_column(Cache::table(User::TABLE_NAME, ['id', 'nickname']), 'nickname', 'id'),
		];
		return $this->_showTable($columns, $option, 'station_equipment');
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
		$fields = ['e.*','se.id as sid'];
		$whereRule = ['station_id' => 's.id','type'=>'e.type'];
		$list = StationEquipment::alias('se')->filterByRules($where, $whereRule)
				->joinModel(Station::class, 's', 's.id = se.station_id')
                ->joinModel(Equipment::class, 'e', 'e.id = se.equipment_id')
                ->select($fields)->orderBy('se.sort', 'asc')->orderBy('se.id', 'asc')->get()->toArray();
		$options = Equipment::getFieldOptions(['status', 'type']) + [
			'pid'              => array_column(Equipment::getGroupOptions(), "name", 'id'),
			'supplier_id'      => array_column(Supplier::getSelectOptions(), "name", 'id'),
			'erp_equipment_id' => array_column(Erp::getEquipmentList(), "name", 'recId'),
			'user_id' => array_column(Cache::table(User::TABLE_NAME,['id','nickname']) , 'nickname', 'id'),
		];
		return $this->_showList(Equipment::listFormat($list,$options));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$type= $this->post['type'] ?? Equipment::TYPE_EQUIPMENT;
		$station_id= $this->post['station_id'] ?? null;
		$equipment_ids= $this->post['equipment_ids'] ?? null;
		v::intVal()->min(1)->setName('工段')->assert($station_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('设备')->assert($equipment_ids);
		StationEquipment::saveStationEquipment($type,$station_id, $equipment_ids);
		return success($equipment_ids, '添加成功');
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
