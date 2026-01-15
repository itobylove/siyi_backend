<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\Equipment;
use app\model\base\EquipmentUser;
use app\model\base\Station;
use app\model\base\StationEquipment;
use app\model\base\Supplier;
use app\model\user\User;
use app\service\Cache;
use app\service\Erp;
use Exception;
use Respect\Validation\Validator as v;
use support\Db;
use support\Request;
use support\Response;

class EquipmentController extends Controller
{
    public function config(Request $request): Response
    {
        $columns = ['id#ID#H','type_text#类型','name#名称','pid_text#分组','station_ids_text#工段', 'code#编码#h',  'model#型号', 'supplier_id_text#供应商', 'erp_equipment_id_text#ERP设备', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns,
             Equipment::getFieldOptions(['status','type']) + [
	             'pid'              => Equipment::getGroupOptions(),
	             'station_ids'      => array_column(Station::getSelectOptions(), null, 'id'),
	             'supplier_id'      => Supplier::getSelectOptions(),
	             'erp_equipment_id' => Erp::getEquipmentList(),
            ],Equipment::TABLE_NAME
        );
    }

    /**
     * 列表数据
     */
    function list(Request $request): Response
    {
        $where = $request->get("where");
        $rules = [
	        'plant_id'    => 'e.plant_id',
	        'type'        => 'e.type',
	        'name'        => ['e.name', 'like'],
	        'code'        => ['e.code', 'like'],
	        'id'        => 'e.id',
	        'supplier_id' => 'e.supplier_id',
	        'status'      => 'e.status',
	        'station_id'  => 'se.station_id',
        ];
	    $fields=['e.*'];
	    $processStation=" ( SELECT STRING_AGG(se.station_id,',') FROM ".StationEquipment::TABLE_NAME." se WHERE se.equipment_id = e.id ) AS station_ids ";
		$query= Equipment::alias('e')->select($fields)->selectRaw($processStation);
	    if(empty($where['station_id'])) {
		    unset($rules['station_id']);
	    } else {
		    $query->join(StationEquipment::TABLE_NAME . ' se', 'e.id = se.equipment_id');
	    }
	    $list = $query->filterByRules($where,$rules)->orderBy('e.sort', 'asc')->get()->toArray();
	    $options = Equipment::getFieldOptions(['status', 'type']) + [
		    'pid'              => array_column(Equipment::getGroupOptions(), "name", 'id'),
		    'station_ids'      => array_column(Station::getSelectOptions(), 'name', 'id'),
		    'supplier_id'      => array_column(Supplier::getSelectOptions(), "name", 'id'),
		    'erp_equipment_id' => array_column(Erp::getEquipmentList(), "name", 'recId'),
	    ];
        return $this->_showList(Equipment::listFormat($list, $options));
    }

    /**
     * 新增或修改
     */
    function save(Request $request): Response {
	    $post = $request->post();
	    $post['type']=$post['type']??Equipment::TYPE_EQUIPMENT;
	    $rule_equipment=[
		    'model' => v::optional(v::length(1, 64)->setName('设备型号')),
		    'plant_id' => v::optional(v::IntType()->setName('工厂')),
		    'supplier_id' => v::optional(v::IntType()->setName('供应商')),
		    'station_ids' =>  v::optional(v::arrayType()->each(v::intType()->positive()))->setName('工段ID'),
		    'erp_equipment_id' => v::optional(v::IntType()->setName('ERP设备')),
		    'pid' => v::optional(v::IntType()->setName('分组')),
	    ];
	    $rule_group=[
		    'pid' => v::optional(v::intType()->min(1)->setName('父级')),
	    ];
		if(!empty($post['pid'])){
			$parent = Equipment::where('id', $post['pid'])->select(['id', 'plant_id'])->first()->toArray();
			if(empty($post['plant_id']) || empty($parent['plant_id'])  || $parent['plant_id'] != $post['plant_id']) {
				$this->error('PID数据无效!');
			}
		}
	    v::input($post, [
          'type' => v::in(array_keys(Equipment::FIELD_CONFIG['type']['options']))->setName('类型'),
          'code' => v::optional(v::notEmpty()->length(1, 64)->setName('设备编号')),
          'name' => v::notEmpty()->length(1, 64)->setName('设备名称'),
      ]+($post['type']===Equipment::TYPE_EQUIPMENT?$rule_equipment:$rule_group));
	    $station_ids= $post['station_ids'] ?? null;unset($post['station_ids']);
	    $res = Equipment::updateOrCreate(['id' => $post['id'] ?? null], $post);
	    $res && is_array($station_ids) && StationEquipment::saveEquipmentStation($post['type'],$res->id,$station_ids);
	    return $res ? success(['id'=>$res->id], '保存成功') : error('保存失败');
    }
	
	/**
	 * 删除
	 *
	 * @throws Exception
	 */
    function delete(): Response {
	    $id = $this->post['id'] ?? ($this->post['ids']??[]);
	    $ids = is_array($id) ? $id : [$id];
	    v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($ids);
	    DB::beginTransaction();;
	    try {
		    StationEquipment::whereIn('equipment_id', $ids)->delete();
		    $res = Equipment::whereIn('id', $ids)->delete();
		    DB::commit();
		    return success($res, '删除成功');
	    } catch (Exception $e) {
		    DB::rollBack();
		    throw $e;
	    }
    }

    public function userConfig(Request $request): Response
    {
        $columns = ['id#ID#H' ,'user_id_text#操作员', 'status_text#状态', 'sort#排序#H', 'created_uid_text#创建人#H', 'created_time#创建时间#H', 'updated_uid_text#更新人#H', 'updated_time#更新时间#H'];

        return $this->_showTable($columns, EquipmentUser::getFieldOptions(['status']) + [
                'equipment_id' => array_column(Cache::table(Equipment::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                'user_id' => array_column(Cache::table(User::TABLE_NAME, ['id', 'nickname']), 'nickname', 'id'),
            ], EquipmentUser::TABLE_NAME
        );
    }


    function userList(Request $request): Response
    {
        $data = $request->get("where");
        if (isset($data['equipment_id'])) {
            $rules = ['equipment_id' => 'equipment_id',];
            $list = EquipmentUser::query()->filterByRules($data, $rules)->orderBy('sort', 'asc')->get()->toArray();
            return $this->_showList(EquipmentUser::listFormat($list, EquipmentUser::getFieldOptions(['status']) + [
                    'equipment_id' => array_column(Cache::table(Equipment::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                    'user_id' => array_column(Cache::table(User::TABLE_NAME, ['id', 'nickname']), 'nickname', 'id'),
                ]));
        }
        return $this->_showList(EquipmentUser::listFormat([]));
    }


    function saveUser(Request $request): Response {
        EquipmentUser::saveUser($request->post());
        return success('保存成功');
    }


    function deleteUser(Request $request): Response
    {
        EquipmentUser::deleteUser($request->post());
        return success('删除成功');
    }
}
