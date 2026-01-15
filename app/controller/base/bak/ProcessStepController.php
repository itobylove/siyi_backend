<?php

namespace app\controller\base\bak;

use support\Response;
use app\model\base\Steps;
use app\model\erp\TSteps;
use app\model\base\Process;
use app\model\base\StepsProcess;
use app\controller\base\Controller;
use Respect\Validation\Validator as v;

class ProcessStepController extends Controller {
	
	
	public function config(): Response {
		$columns = ['id#ID#H', 'plant_id_text#工厂','code#工序编号', 'name#工序名称', 'erp_step_id_text#ERP工序', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
		$option = Steps::getFieldOptions() + [
			'step_id' => array_column(Steps::getSelectOptions(), null, 'id'),
		];
		return $this->_showTable($columns, $option, 'step_process');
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
		$fields = ['s.*','sp.id as sid'];
		$whereRule = ['process_id' => 'p.id'];
		$list = StepsProcess::alias('sp')->filterByRules($where, $whereRule)
                ->joinModel(Process::class, 'p', 'p.id = sp.process_id')
				->joinModel(Steps::class, 's', 's.id = sp.step_id')
                ->select($fields)->orderBy('sp.sort', 'asc')->orderBy('sp.id', 'asc')->get()->toArray();
		$option = Steps::getFieldOptions(['status']) + ['erp_step_id' => array_column(TSteps::getSelectOptions(), 'name', 'recId')];
		return $this->_showList(Process::listFormat($list,$option));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$process_id= $this->post['process_id'] ?? null;
		$step_ids= $this->post['step_ids'] ?? null;
		v::intVal()->min(1)->setName('工段')->assert($process_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('工艺')->assert($step_ids);
		StepsProcess::saveProcessSteps($process_id, $step_ids);
		return success($step_ids, '添加成功');
	}
	
	
	/**
	 * 删除
	 */
	function delete(): Response {
		$id = $this->post['sid'] ?? ($this->post['sids']??[]);
		$ids = is_array($id) ? $id : [$id];
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		$res=StepsProcess::whereIn('id', $ids)->delete();
		return $res?success($res, '删除成功'):error('删除失败');
	}
}
