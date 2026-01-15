<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\Supplier;
use app\service\Erp;
use support\Request;
use support\Response;

class SupplierController extends Controller
{

    /**
     * 列表头
     */
    public function config(Request $request): Response
    {
        $columns = ['id#ID#H', 'code#供应商编码', 'name#供应商名称', 'phone#联系电话', 'address#地址', 'erp_supplier_id#ERP供应商#H', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns, Supplier::getFieldOptions(['status']) + ['erp_supplier_id' => array_column(Erp::getSupplierList(), 'name', 'id')],Supplier::TABLE_NAME);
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
        $query = Supplier::query()->filterByRules($data,$rules)->orderBy('sort', 'asc')->paginateData($data);
        $list = $query->get(['id', 'code', 'name', 'phone', 'address', 'erp_supplier_id', 'status', 'sort', 'created_uid', 'created_time', 'updated_uid', 'updated_time'])->toArray();
        return $this->_showList(Supplier::listFormat($list, Supplier::getFieldOptions(['status']) + ['erp_supplier_id' => array_column(Erp::getSupplierList(), 'name', 'id')]));
    }

    /**
     * 保存或修改
     */
    function save(Request $request): Response
    {
        Supplier::saveSupplier($request->post());
        return success('保存成功');
    }

    /**
     * 删除
     */
    function delete(Request $request): Response
    {
        Supplier::deleteSupplier($request->post());
        return success('删除成功');
    }

}
