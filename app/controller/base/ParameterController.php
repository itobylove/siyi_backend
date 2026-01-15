<?php
declare(strict_types=1);

namespace app\controller\base;

use app\service\Cache;
use helper\Arr;
use app\model\base\Unit;
use app\model\base\Parameters;
use support\Request;
use support\Response;
use app\model\erp\SParameters;

class ParameterController extends Controller
{

    public function config(Request $request): Response {
        $columns = ['id#ID#H', 'code#参数编码', 'name#参数名称', 'category#参数分组', 'input_type_text#参数输入类型','value_type_text#参数数据类型','default_value#默认值', 'unit_id_text#参数单位', 'status_text#状态','erp_parameter_id_text#erp参数', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns, Parameters::getFieldOptions(['status', 'input_type','value_type'])+['unit_id'=>Cache::table(Unit::TABLE_NAME,['id', 'name'])],Parameters::TABLE_NAME);
    }

    /**
     * 列表数据
     */
	function list(Request $request): Response {
		$data = $request->get("where");
		$rules = [
			'name'     => ['name', 'like'],
			'code'     => ['code', 'like'],
			'category' => ['category', 'like'],
			'input_type'     => 'input_type',
			'value_type'     => 'value_type',
			'status'   => 'status',
		];
		$list = Parameters::query()->filterByRules($data, $rules)->orderBy('sort', 'asc')->paginateData($data)->get()->toArray();
		$erp_parameter_id = array_column(SParameters::getSelectOptions(array_column($list, 'erp_parameter_id')), 'name', 'recId');
		return $this->_showList(Parameters::listFormat($list, Parameters::getFieldOptions(['status', 'input_type','value_type']) + ['erp_parameter_id' => $erp_parameter_id, 'unit_id' => array_column(Cache::table(Unit::TABLE_NAME,['id', 'name']), 'name', 'id')]));
	}

    /**
     * 新增或修改
     */
    function save(Request $request): Response
    {
        Parameters::saveParameter($request->post());
        return success('保存成功');
    }

    /**
     * 删除
     */
    function delete(Request $request): Response
    {
        Parameters::deleteParameter($request->post());
        return success('删除成功');
    }
	
	/**
	 * 导入erp参数
	 * @param Request $request
	 * @return Response
	 */
	function import(Request $request): Response {
		$ids = array_filter($this->post['erp'] ?? [], fn($id) => is_numeric($id));
		$ok = 0;
		foreach ($ids as $id) {
			$res = Parameters::importFromErp($id);
			$res?->id && $ok++;
		}
		Parameters::clearCache();
		return success(['count' => $ok], '导入成功' . $ok . '个');
	}
	
	/**
	 * 获取erp参数
	 * @return Response|array
	 */
	function getErpParameters(): Response|array {
		$keyword = trim($this->get['keyword'] ?? '');
		$recId= $this->get['recId'] ?? 0;
		if(empty($keyword) && empty($recId)){
			return success([]);
		}
		$list = SParameters::when($keyword, fn($query) => $query->where('name', 'like', "%$keyword%"))->when($recId, fn($query) => $query->where('recId', $recId))->get();
		$result = [];
		foreach ($list as $item) {
			$itemData = Parameters::formatFromErp($item);
			$result[] = $itemData + ['label' => $itemData['name'] . '(' . $itemData['code'] . ')', 'value' => $itemData['erp_parameter_id']];
		}
		return success($result);
	}
	
	/**
	 * 批量设置属性
	 * @return Response|array
	 */
	function set(): Response|array {
		$ids = $this->post['ids'] ?? [];
		$data = $this->post['data'] ?? [];
		$data = Arr::pick($data, ['category', 'unit_id', 'status'],'unset'); // 允许修改的字段
		if(empty($data) || empty($ids)) {
			return error('请选择要修改的数据');
		}
		$res = Parameters::whereIn('id', $ids)->update($data);
		Parameters::clearCache();
		return success(['count' => $res], '设置成功' . $res . '个');
	}

}
