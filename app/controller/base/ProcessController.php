<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\Process;
use app\model\base\Steps;
use app\model\base\StepsProcess;
use app\model\base\Unit;
use app\model\erp\TProcess;
use Exception;
use Respect\Validation\Validator as v;
use support\Db;
use support\Request;
use support\Response;

class ProcessController extends Controller
{
	
    public function config(Request $request): Response
    {
        $columns = ['id#ID#H','plant_id_text#工厂','code#编码','name#工艺','step_ids_text#工序',  'unit_id_text#单位', 'erp_process_id_text#ERP工艺#H', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns,
            Process::getFieldOptions(['status']) + [
                'erp_process_id' => TProcess::getSelectOptions(),
                'step_ids' => Steps::getSelectOptions("id"),
                'unit_id' => Unit::getSelectOptions("id"),
            ],Process::TABLE_NAME
        );
    }

    function list(Request $request): Response {
	    $whereRule = [
		    'name'     => ['s.name', 'like'],
		    'code'     => ['s.code', 'like'],
		    'plant_id' => 's.plant_id',
		    'status'   => 's.status',
		    'id'       => 's.id',
	    ];
	    $processStation=" ( SELECT STRING_AGG(sp.step_id,',') FROM ".StepsProcess::TABLE_NAME." as sp WHERE sp.process_id = s.id ) AS step_ids ";
	    $list = Process::alias('s')->filterByRules($this->get['where'] ?? [], $whereRule)->select(['s.*'])->selectRaw($processStation)->orderBy('s.sort', 'asc')->paginateData($this->get['where'] ?? [])->get()->toArray();
	    $option = Process::getFieldOptions() + [
			    'step_ids' => array_column(Steps::getSelectOptions(), 'name', 'id'),
			    'erp_process_id' => array_column(TProcess::getSelectOptions(), 'name', 'recId'),
			    'unit_id' => array_column(Unit::getSelectOptions("id"), 'name', 'id'),
		    ];
	    return $this->_showList(Process::listFormat($list,$option));
    }

    /**
     * 新增或修改
     */
    function save(Request $request): Response
    {
        Process::saveProcess($request->post());
        return success('保存成功');
    }
	
	/**
	 * 删除
	 *
	 * @throws Exception
	 */
	function delete(): Response {
		$id = $this->post['ids'] ?? [];
		$ids = is_array($id) ? $id : [$id];
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		DB::beginTransaction();;
		try {
			StepsProcess::whereIn('process_id', $ids)->delete(); // 删除工艺关系
			$res = Process::whereIn('id', $ids)->delete();
			DB::commit();
			return success($res, '删除成功');
		} catch (Exception $e) {
			DB::rollBack();
			throw $e;
		}
	}
	
	function import(): Response {
		$ids = array_filter($this->post['erp'] ?? [], fn($id) => is_numeric($id));
		$ok = 0;
		foreach ($ids as $id) {
			$res = Process::importFromErp($id);
			$res?->id && $ok++;
		}
		Process::clearCache();
		return success(['count' => $ok], '导入成功' . $ok . '个');
	}


}
