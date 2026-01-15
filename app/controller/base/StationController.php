<?php
declare(strict_types=1);

namespace app\controller\base;

use support\Db;
use app\model\base\Station;
use app\model\base\Process;
use app\model\base\BaseModel;
use app\model\base\ProcessStation;
use Respect\Validation\Validator as v;
use support\Response;

/**
 * 工作站点（工段）
 */
class StationController extends Controller
{

    /** @var Station */
    protected BaseModel $model;

    const NO_AUTH = ['init'];


    protected function __init(): void
    {
        $this->model = new Station();
    }

    public function init(): Response
    {
        $columns = ['plant_id_text#工厂', 'name#工段','process_ids_text#工艺','code#代码#h','status_text#状态', 'sort#排序#h', 'created_time#创建时间', 'created_uid_text#创建人#h', 'updated_time#更新时间', 'updated_uid_text#更新人#h', 'id#ID'];
        $option = Station::getFieldOptions() + [
			'process_ids' => array_column(Process::getSelectOptions(), null, 'id'),
        ];
        return $this->_showTable($columns, $option);
    }

    /**
     * 列表
     * @return Response
     */
    function list(): Response
    {
	    $fields = ['s.*'];
	    $whereRule = ['plant_id' => 's.plant_id', 'status' => 's.status', 'id' => 's.id'];
	    $processStation=" ( SELECT STRING_AGG(ps.process_id,',') FROM ".ProcessStation::TABLE_NAME." ps WHERE ps.station_id = s.id ) AS process_ids ";
	    $list = $this->model->alias('s')->filterByRules($this->get['where'] ?? [], $whereRule)->select($fields)->selectRaw($processStation)->orderBy('s.sort', 'asc')->paginateData($this->get['where'])->get()->toArray();
	    $option = Station::getFieldOptions() + ['process_ids' => array_column(Process::getSelectOptions(), 'name', 'id'),];
        return $this->_showList($this->model::listFormat($list,$option));
    }

    /**
     * 保存
     * @return Response
     */
	function save(): Response {
        $data = $this->post->only(['id', 'plant_id',  'name','code','process_ids', 'status', 'sort'])->toArray();
		v::input($data, [
			'plant_id'    => v::Number()->length(1)->setName('工厂'),
			'process_ids' => v::optional(v::arrayType()->each(v::intType()->positive()))->setName('工艺ID'),
			'name'        => v::length(2, 64)->setName('名称')
		]);
		$process_ids = $data['process_ids'] ?? null;
		unset($data['process_ids']);
		$res = $this->model->updateOrCreate(['id' => $data['id'] ?? null], $data);
		$res && is_array($process_ids) && ProcessStation::saveStationProcess($res->id, $process_ids); //保存工段与工艺的关系
		return $res ? success(['id'=>$res->id], '保存成功') : error('保存失败');
	}
	
	
	/**
	 * 删除
	 *
	 * @throws \Exception
	 * @return Response
	 */
	function delete(): Response {
		$id = $this->post['id'] ?? [];
		$ids = is_array($id) ? $id : [$id];
		v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
		DB::beginTransaction();;
		try {
			ProcessStation::whereIn('station_id', $ids)->select('id')->get()->each(fn($model) => $model->delete());
			$res = $this->model->whereIn('id', $ids)->delete();
			DB::commit();
			return success($res, '删除成功');
		} catch (\Exception $e) {
			DB::rollBack();
			throw $e;
		}
	}
}
