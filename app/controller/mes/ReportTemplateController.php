<?php
declare(strict_types=1);

namespace app\controller\mes;

use app\controller\base\Controller;
use app\model\base\Equipment;
use app\model\base\Parameters;
use app\model\base\Unit;
use app\model\mes\ReportTemplate;
use app\model\mes\ReportTemplateEquipment;
use app\model\mes\ReportTemplateParameter;
use app\service\Cache;
use app\service\Erp;
use support\Request;
use support\Response;

class ReportTemplateController extends Controller
{
    public function config(): Response
    {
        $columns = ['id#ID#H', 'code#模板编码', 'name#模板名称', 'type_text#模板类型', 'status_text#状态',
            'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人',
            'updated_time#更新时间'];
        return $this->_showTable($columns, ReportTemplate::getFieldOptions(['status', 'type']), ReportTemplate::TABLE_NAME);
    }

    /**
     * 列表数据
     */
    function list(Request $request): Response
    {
        $data = $request->get("where");
        $rules = [
            'code' => ['code', 'like'],
            'name' => ['name', 'like'],
            'type' => 'type',
            'status' => 'status',
        ];
        $query = ReportTemplate::query()->filterByRules($data, $rules)->orderBy('sort', 'asc')->paginateData($data);
        $list = $query->get(['id', 'code', 'name', 'type', 'status', 'sort', 'created_uid', 'created_time', 'updated_uid', 'updated_time'])->toArray();
        return $this->_showList(ReportTemplate::listFormat($list));
    }

    /**
     * 保存或修改
     */
    function save(Request $request): Response
    {
        ReportTemplate::saveTemplate($request->post());
        return success('保存成功');
    }

    /**
     * 删除
     */
    function delete(Request $request): Response
    {
        ReportTemplate::deleteTemplate($request->post());
        return success('删除成功');
    }


    public function parameterConfig(Request $request): Response
    {
        $columns = ['id#ID#H', 'parameter_id_text#参数', 'erp_parameter_id_text#ERP参数', 'number#录入个数', 'uptolerance#上公差', 'uptoleranceunit_id_text#上公差单位', 'downtolerance#下公差', 'downtoleranceunit_id_text#下公差单位', 'qc_type_text#类型', 'erpdatamap_key#ERP数据映射', 'input_options#配置项', 'default_value#计算值取项','standard_value#标准值','where#条件', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns, ReportTemplateParameter::getFieldOptions(['status', 'qc_type']) + [
                'template_id' => array_column(Cache::table(ReportTemplate::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                'parameter_id' => array_column(Cache::table(Parameters::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                'erp_parameter_id' => array_column(Erp::getParameterList("id"), 'name', 'recId'),
                'uptoleranceunit_id' => array_column(Cache::table(Unit::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                'downtoleranceunit_id' => array_column(Cache::table(Unit::TABLE_NAME, ['id', 'name']), 'name', 'id'),
            ], ReportTemplateParameter::TABLE_NAME
        );
    }

    /**
     * 列表数据
     */
    function parameterList(Request $request): Response
    {
        $data = $request->get("where");
        if (isset($data['template_id'])) {
            $rules = ['template_id' => 'template_id',];
            $query = ReportTemplateParameter::query()->filterByRules($data, $rules)->orderBy('sort', 'asc');
            $list = $query->get(['id', 'template_id', 'parameter_id', 'erp_parameter_id', 'number', 'default_value', 'standard_value', 'where', 'uptolerance', 'uptoleranceunit_id', 'downtolerance', 'downtoleranceunit_id', 'erpdatamap_key', 'input_options', 'qc_type', 'status', 'sort', 'created_uid', 'created_time', 'updated_uid', 'updated_time'])->toArray();
            $options = ReportTemplateParameter::getFieldOptions(['status', 'qc_type']) + [
                    'parameter_id' => array_column(Cache::table(Parameters::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                    'erp_parameter_id' => array_column(Erp::getParameterList("id"), 'name', 'recId'),
                    'uptoleranceunit_id' => array_column(Cache::table(Unit::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                    'downtoleranceunit_id' => array_column(Cache::table(Unit::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                ];
            return $this->_showList(ReportTemplateParameter::listFormat($list, $options));
        }
        return $this->_showList(ReportTemplateParameter::listFormat([]));
    }

    /**
     * 保存或修改
     */
    function saveParameter(Request $request): Response
    {
        ReportTemplateParameter::saveTemplateParameter($request->post());
        return success('保存成功');
    }

    /**
     * 删除
     */
    function deleteParameter(Request $request): Response
    {
        ReportTemplateParameter::saveTemplateParameter($request->post());
        return success('删除成功');
    }

    function equipmentConfig(): Response
    {
        $columns = ['id#ID#H', 'equipment_id_text#设备', 'ismultiselect_text#多工单上机', 'status_text#状态', 'sort#排序', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns, ReportTemplateEquipment::getFieldOptions(['status', 'ismultiselect']) + [
                'equipment_id' => array_column(Cache::table(Equipment::TABLE_NAME, ['id', 'name']), 'name', 'id'),
                'template_id' => array_column(Cache::table(ReportTemplate::TABLE_NAME, ['id', 'name']), 'name', 'id'),
            ], ReportTemplateEquipment::TABLE_NAME
        );
    }

    function equipmentList(Request $request): Response
    {
        $data = $request->get("where");
        if (isset($data['template_id'])) {
            $rules = ['template_id' => 'template_id',];
            $query = ReportTemplateEquipment::query()->filterByRules($data, $rules)->orderBy('sort', 'asc');
            $list = $query->get(['id', 'template_id', 'equipment_id', 'ismultiselect', 'status', 'sort', 'created_uid', 'created_time', 'updated_uid', 'updated_time'])->toArray();
            $options = ReportTemplateEquipment::getFieldOptions(['status', 'ismultiselect']) + [
                    'equipment_id' => array_column(Cache::table(Equipment::TABLE_NAME), 'name', 'id'),
                    'template_id' => array_column(Cache::table(ReportTemplate::TABLE_NAME), 'name', 'id'),
                ];
            return $this->_showList(ReportTemplateEquipment::listFormat($list, $options));
        }
        return $this->_showList(ReportTemplateEquipment::listFormat([]));
    }

    function saveEquipment(Request $request): Response
    {
        ReportTemplateEquipment::saveTemplateEquipment($request->post());
        return success('保存成功');
    }

    function deleteEquipment(Request $request): Response
    {
        ReportTemplateEquipment::deleteTemplateEquipment($request->post());
        return success('删除成功');
    }

    function editEquipment(Request $request): Response
    {
        ReportTemplateEquipment::updateTemplateEquipment($request->post());
        return success('删除成功');
    }


}
