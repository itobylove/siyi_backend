<?php

namespace app\controller\base;

use app\service\Erp;
use support\Response;
use app\service\Cache;
use app\model\user\User;
use app\model\base\Unit;
use app\model\base\Station;
use app\model\base\Supplier;
use app\model\base\Parameters;
use app\model\base\StationParameters;
use Respect\Validation\Validator as v;

class StationParameterController extends Controller {
	
	
	public function config(): Response {
		$columns = ['id#ID#H', 'code#参数编码', 'name#参数名称', 'category#参数分组', 'input_type_text#参数输入类型','value_type_text#参数数据类型','default_value#默认值', 'unit_id_text#参数单位', 'status_text#状态','erp_parameter_id_text#erp参数', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
		return $this->_showTable($columns, Parameters::getFieldOptions(['status', 'input_type','value_type'])+ [
			'unit_id'=>Cache::table(Unit::TABLE_NAME,['id', 'name']),
			'parameter_id'=>Cache::table(Parameters::TABLE_NAME,['id', 'name']),
	    ],'station_parameter');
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
		$fields = ['p.*','sp.id as sid'];
		$whereRule = ['station_id' => 's.id'];
		$list = StationParameters::alias('sp')->filterByRules($where, $whereRule)
				->joinModel(Station::class, 's', 's.id = sp.station_id')
                ->joinModel(Parameters::class, 'p', 'p.id = sp.parameter_id')
                ->select($fields)->orderBy('sp.sort', 'asc')->orderBy('sp.id', 'asc')->get()->toArray();
		$options = Parameters::getFieldOptions(['status', 'type']) + [
			'erp_parameter_id' => array_column(Erp::getParameterList(), "name", 'recId'),
		];
		return $this->_showList(Parameters::listFormat($list,$options));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$station_id= $this->post['station_id'] ?? null;
		$parameter_ids= $this->post['parameter_ids'] ?? null;
		v::intVal()->min(1)->setName('工段')->assert($station_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('参数')->assert($parameter_ids);
		StationParameters::saveStationParameter($station_id, $parameter_ids);
		return success($parameter_ids, '添加成功');
	}
	
	
	/**
	 * 删除
	 */
	function delete(): Response {
		$id = $this->post['sid'] ?? ($this->post['sids']??[]);
		$ids = is_array($id) ? $id : [$id];
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		$res=StationParameters::whereIn('id', $ids)->delete();
		return $res?success($res, '删除成功'):error('删除失败');
	}
}
