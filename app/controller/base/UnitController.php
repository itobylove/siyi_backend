<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\Unit;
use support\Request;
use support\Response;
use app\model\erp\TUnit;

class UnitController extends Controller
{
    const NO_LOGIN = '*';

    /**
     * 列表头
     */
    public function config(Request $request): Response
    {

        $columns = ['id#ID#H', 'code#单位编码', 'name#单位名称', 'status_text#状态','erp_unit_id_text#ERP单位', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
		return $this->_showTable($columns, Unit::getFieldOptions(['status'])+['erp_unit_id'=>TUnit::getSelectOptions()],Unit::TABLE_NAME);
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
            'status'        => 'status',
        ];
	    $list = Unit::query()->filterByRules($data,$rules)->orderBy('sort', 'asc')->paginateData($data)->get()->toArray();
        return $this->_showList(Unit::listFormat($list, Unit::getFieldOptions(['status'])+['erp_unit_id'=>array_column(TUnit::getSelectOptions(),'label','value')]));
    }

    /**
     * 保存或修改
     */
    function save(Request $request): Response
    {
        Unit::saveUnit($request->post());
        return success('保存成功');
    }

    /**
     * 删除
     */
    function delete(Request $request): Response
    {
        Unit::deleteUnit($request->post());
        return success('删除成功');
    }
	
	
	function import(): Response {
		$ids = array_filter($this->post['erp'] ?? [], fn($id) => is_numeric($id));
		$ok = 0;
		foreach ($ids as $id) {
			$res = Unit::importFromErp($id);
			$res?->id && $ok++;
		}
		Unit::clearCache();
		return success(['count' => $ok], '导入成功' . $ok . '个');
	}

}
