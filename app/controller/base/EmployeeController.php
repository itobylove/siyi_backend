<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\Employee;
use app\service\Erp;
use support\Request;
use support\Response;

class EmployeeController extends Controller
{
    /**
     * 列表头
     */
    public function config(Request $request): Response
    {
        $columns = ['id#ID#H', 'code#工号', 'name#姓名', 'erp_businessman_id_text#ERP雇员#H', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns, Employee::getFieldOptions(['status']) + ['erp_businessman_id' =>Erp::getBusinessmanList()],Employee::TABLE_NAME);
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
        $query = Employee::query()->filterByRules($data,$rules)->orderBy('sort', 'asc')->paginateData($data);
        $list = $query->get(['id', 'code', 'name', 'erp_businessman_id', 'status', 'sort', 'created_uid', 'created_time', 'updated_uid', 'updated_time'])->toArray();
        return $this->_showList(Employee::listFormat($list, Employee::getFieldOptions(['status']) + ['erp_businessman_id' => array_column(Erp::getBusinessmanList(), 'name', 'recId')]));
    }

    /**
     * 新增或修改
     */
    function save(Request $request): Response
    {
        Employee::saveEmployee($request->post());
        return success('保存成功');
    }

    /**
     * 删除
     */
    function delete(Request $request): Response
    {
        Employee::deleteEmployee($request->post());
        return success('删除成功');
    }

}
