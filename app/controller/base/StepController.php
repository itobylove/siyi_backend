<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\Steps;
use app\model\erp\TSteps;
use Exception;
use Respect\Validation\Validator as v;
use support\Db;
use support\Request;
use support\Response;

class StepController extends Controller
{
	
	
    /**
     * 列表头
     */
    public function config(Request $request): Response
    {
        $columns = ['id#ID#H', 'plant_id_text#工厂#h', 'name#工序', 'code#编号#h','erp_step_id_text#ERP工序', 'status_text#状态', 'sort#排序#h', 'created_uid_text#创建人#h', 'created_time#创建时间#h', 'updated_uid_text#更新人#h', 'updated_time#更新时间#h'];
        return $this->_showTable($columns, Steps::getFieldOptions(['status']) + ['erp_step_id' => array_column(TSteps::getSelectOptions(), null, 'recId')],Steps::TABLE_NAME);
    }

    /**
     * 列表数据
     */
    function list(Request $request): Response
    {
        $data = $request->get("where");
        $rules = [
            'name'          => ['name', 'like'],
            'code'          => ['code', 'like'],
            'plant_id'      => 'plant_id',
            'status'        => 'status',
            'id'        => 'id',
        ];
        $query = Steps::query()->filterByRules($data,$rules)->orderBy('sort', 'asc')->paginateData($data);
        $list = $query->get()->toArray();
        return $this->_showList(Steps::listFormat($list, Steps::getFieldOptions(['status']) + ['erp_step_id' => array_column(TSteps::getSelectOptions(), 'name', 'recId')]));
    }

    /**
     * 新增或修改
     */
    function save(Request $request): Response
    {
        Steps::saveStep($request->post());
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
			$res = Steps::whereIn('id', $ids)->delete();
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
			$res = Steps::importFromErp($id);
			$res?->id && $ok++;
		}
		Steps::clearCache();
		return success(['count' => $ok], '导入成功' . $ok . '个');
	}
	
	/**
	 * 工序报表-配置
	 * @return Response
	 */
	function reportConfig(): Response {
		$columns = ['plant_id_text#工厂#h',
		            ["field" => "step_name", "title" => "工序", 'mergeCell' => true,],
		            ["field" => "process_name", "title" => "工艺", 'mergeCell' => true,],
		            ["field" => "station_name", "title" => "工段", 'mergeCell' => true,],
		            ["field" => "equipment_group_name", "title" => "设备组", 'mergeCell' => false,],
		             'equipment_name#设备',
		            'plant_id#工厂ID#h', 'step_id#工序ID#h', 'process_id#工艺ID#h', 'station_id#工段ID#h', 'equipment_group_id#设备组ID#h','equipment_id#设备ID#h'];
		return $this->_showTable($columns, tableId: 'step_report');
	}
	
	/**
	 * 工序报表
	 * @return Response
	 */
	function report(): Response {
		
		$sql=<<<SQL
select ROW_NUMBER() OVER (ORDER BY (SELECT NULL)) AS row_num,
s.plant_id,
s.name as step_name,s.id as step_id,
p.name as process_name ,p.id as process_id,
st.name as station_name, st.id as station_id,
eg.name as equipment_group_name,eg.id as equipment_group_id
,e.name as equipment_name ,e.id as equipment_id
from siyi_steps as s
left join siyi_steps_process as sp on sp.step_id = s.id
left join siyi_process as p on p.id = sp.process_id
left join siyi_process_station as ps on ps.process_id = p.id
left join siyi_station as st on st.id = ps.station_id
left join siyi_station_equipment as se on se.station_id = st.id and se.type=1
left join siyi_equipment as eg on eg.id =se.equipment_id and eg.type=1 -- 设备组
left join siyi_equipment as e on e.pid =eg.id  and e.type=0 -- 设备
where s.plant_id=:plant_id  and s.status=1
order by s.plant_id,s.sort,sp.step_id,p.sort,ps.process_id,st.sort,se.station_id,eg.sort ,e.sort
SQL;
		$list= Steps::listFormat(select($sql,['plant_id'=>$this->get['where']['plant_id']??1]));
		return $this->_showList($list);
	}
	
}
