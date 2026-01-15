<?php

namespace app\controller\base;

use support\Response;
use app\model\base\Unit;
use app\model\base\Steps;
use app\model\erp\TSteps;
use app\model\base\Process;
use app\model\erp\TProcess;
use app\model\base\StepsProcess;
use Respect\Validation\Validator as v;

class StepProcessController extends Controller {
	
	
	public function config(): Response {
		$columns = ['id#ID#H','plant_id_text#工厂#h','code#编码#h','name#工艺','unit_id_text#单位#h', 'erp_process_id_text#ERP工艺', 'status_text#状态', 'sort#排序#h', 'created_uid_text#创建人#h', 'created_time#创建时间#h', 'updated_uid_text#更新人#h', 'updated_time#更新时间#h'];
		$option = Process::getFieldOptions() + [
			'process_id' => array_column(Process::getSelectOptions(), null, 'id'),
		];
		return $this->_showTable($columns, $option, 'step_process');
	}
	
	/**
	 * 列表
	 * @return Response
	 */
	function list(): Response {
		$where=$this->get['where'] ?? [];
		if(empty($where['step_id'])){
			return $this->_showList();
		}
		$fields = ['p.*','sp.id as sid'];
		$whereRule = ['step_id' => 's.id'];
		$list = StepsProcess::alias('sp')->filterByRules($where, $whereRule)
                ->joinModel(Process::class, 'p', 'p.id = sp.process_id')
				->joinModel(Steps::class, 's', 's.id = sp.step_id')
                ->select($fields)->orderBy('sp.sort', 'asc')->orderBy('sp.id', 'asc')->get()->toArray();
		$option = Process::getFieldOptions(['status']) + ['erp_process_id' => array_column(TProcess::getSelectOptions(), 'name', 'recId')];
		return $this->_showList(Process::listFormat($list,$option));
	}
	
	/**
	 * 添加
	 * @return Response
	 */
	function save() : Response {
		$step_id= $this->post['step_id'] ?? null;
		$process_ids= $this->post['process_ids'] ?? null;
		v::intVal()->min(1)->setName('工艺')->assert($step_id);
		v::arrayType()->each(v::intVal()->min(1))->setName('工段')->assert($process_ids);
		StepsProcess::saveStepProcess($step_id, $process_ids);
		return success($process_ids, '添加成功');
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
