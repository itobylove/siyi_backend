<?php
declare(strict_types=1);

namespace app\controller\job;

use support\Db;
use app\model\erp\TProcess;
use app\model\job\JobParams;
use app\model\job\JobRoutes;
use app\model\job\JobMfgParts;
use app\model\job\JobRouteParams;
use app\controller\base\Controller;
use app\model\base\BaseModel;
use app\model\base\Process;
use app\model\base\Steps;
use app\model\cost\Boom;
use app\model\job\job;
use app\model\cost\Item;
use Respect\Validation\Validator as v;
use support\Response;

/**
 * 虚拟MI - 型号
 */
class JobController extends Controller {
	
	
	/** @var Job */
	protected BaseModel $model;
	const NO_AUTH = ['init'];
	
	
	protected function __init(): void {
		$this->model = new Job();
	}
	
	public function init(): Response {
		$columns = ['part_num#型号', 'part_rev#版本', 'plant_id_text#工厂#h','erp_id#JOBID#h','created_time#创建时间#h',
		            'created_uid_text#创建人#h', 'updated_time#更新时间#h', 'updated_uid_text#更新人#h', 'id#ID#h'];
		$option = Job::getFieldOptions() ;
		return $this->_showTable($columns, $option);
	}
	
	
	
	/**
	 * 列表
	 *
	 * @return Response
	 */
	public function list(): Response {
		$list = $this->model->all()->toArray();
		return $this->_showList($this->model::listFormat($list));
	}
	
	/**
	 * 保存
	 *
	 * @return Response
	 */
	function save(): Response {
		$data = $this->post->only(['sort'])->toArray();
		$res = $this->model->updateOrCreate(['id' => $data['id'] ?? null], $data);
		return $res ? success([], '保存成功') : error('保存失败');
	}
	
	/**
	 * 删除
	 *
	 * @return Response
	 */
	function delete(): Response {
		$ids = $this->post['ids'] ?? ($this->post['id']??[]);
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		DB::transaction(function() use ($ids) {
			JobParams::whereIn('job_id', $ids)->chunkById(100, fn($rows) => $rows->each->delete());
			JobRouteParams::whereIn('job_id', $ids)->chunkById(100, fn($rows) => $rows->each->delete());
			JobRoutes::whereIn('job_id', $ids)->chunkById(100, fn($rows) => $rows->each->delete());
			JobMfgParts::whereIn('job_id', $ids)->chunkById(100, fn($rows) => $rows->each->delete());
			$res = $this->model->destroy($ids);
			if($res !== count($ids)) {
				throw new \RuntimeException('删除不完整');
			}
		});
		return success([], '删除成功');
	}
	
	/**
	 * 导入
	 *
	 * @return Response
	 */
	function import(): Response {
		$ids = $this->post['ids'] ?? ($this->post['id']??[]);
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		$sql = " where recId in (" . implode(',', $ids) . ")";
		$jobDataList = \app\service\erp\Job::getErpJobData($sql);
		$ok = 0;
		foreach ($jobDataList as $jobData) {
			\app\service\erp\Job::saveJobData($jobData) && $ok++;
		}
		return success($ok, '导入成功');
	}
	
	
}
