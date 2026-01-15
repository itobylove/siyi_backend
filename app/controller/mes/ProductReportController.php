<?php
declare(strict_types=1);

namespace app\controller\mes;

use app\controller\base\Controller;
use app\model\base\Employee;
use app\model\base\Equipment;
use app\model\base\Parameters;
use app\model\base\Process;
use app\model\base\Station;
use app\model\base\Steps;
use app\model\erp\Pwo;
use app\model\erp\SJob;
use app\model\mes\ProductReportData;
use app\model\mes\ProductReportDataItem;
use app\model\mes\ReportTemplateEquipment;
use app\service\Cache;
use exception\BusinessException;
use helper\Str;
use support\Request;
use support\Response;

/**
 * 生产报表
 */
class ProductReportController extends Controller
{
    const NO_AUTH = '*';
    /**
     * 获取配置
     * @param Request $request
     * @return Response
     */
    function config(Request $request): Response
    {
        return success(ReportTemplateEquipment::getConfigByUid($request->user->id));
    }

    /**
     * 获取员工信息
     * @param Request $request
     * @return Response
     */
    function employee(Request $request): Response
    {
        $employee = Cache::table(Employee::TABLE_NAME)[(int)$request->get('employee_id',0)] ?? [];
        if (($employee['status'] ?? '') !== Employee::STATUS_ACTIVE) {
            throw BusinessException::error('没有找到有效的员工信息');
        }
        $employee=array_filter($employee, fn($key) => in_array($key, ['id', 'name']), ARRAY_FILTER_USE_KEY);
        Cache::set('mesProductReportEmployee_'.$request->user->token, $employee, 86400);//缓存24小时
        return success($employee);
    }

    /**
     * 工单信息
     * @param Request $request
     * @return Response
     */
    function wo(Request $request): Response
    {
        return success(ProductReportData::getWoData(Str::toNumber($request->get())));
    }

    function create(Request $request): Response
    {
        return success(ProductReportData::createData($request->post()));
    }

    function save(Request $request): Response
    {
        return success(ProductReportDataItem::createData($request->post()));
    }

    function del(Request $request): Response
    {
        return success(ProductReportData::delData((int)$request->get('id')));
    }

    function mainConfig(Request $request): Response
    {
        $columns = ['id#ID#H', 'wo#工单', 'job#型号', 'step_id_text#工序', 'process_id_text#工艺','station_id_text#工段', 'equipment_id_text#设备', 'employee_id_text#员工', 'qty_pnl#PNL数量', 'qty_set#SET数量', 'qty_pcs#PCS数量', 'intime#开始时间', 'outtime#结束时间', 'result_text#结果', 'status_text#状态','remark#备注', 'created_uid_text#创建人', 'created_time#创建时间', 'updated_uid_text#更新人', 'updated_time#更新时间'];
        return $this->_showTable($columns, ProductReportData::getFieldOptions(['status', 'result']) + [
                'step_id' => Cache::table(Steps::TABLE_NAME,['id','name']),
                'process_id' =>Cache::table(Process::TABLE_NAME,['id','name']),
                'station_id' =>Cache::table(Station::TABLE_NAME,['id','name']),
                'employee_id' =>Cache::table(Employee::TABLE_NAME,['id','name']),
                'equipment_id' =>Cache::table(Equipment::TABLE_NAME,['id','name']),
            ],ProductReportData::TABLE_NAME);
    }
    function mainList(Request $request): Response
    {
        $data = $request->get("where");
        $rules = [
            'wo' => ['woNumber','like'],
            'job' => ['partNum', 'like'],
            'step_id' => 'step_id',
            'process_id' => 'process_id',
            'equipment_id' => 'equipment_id',
            'employee_id' => 'employee_id',
            'result' => 'result',
            'intime1' => ['intime', '>='],
            'intime2' => ['intime', '<='],
            'outtime1' => ['outtime', '>='],
            'outtime2' => ['outtime', '<='],
        ];
        $columns = ['data.id', 'data.step_id', 'data.process_id','data.station_id', 'data.equipment_id', 'data.employee_id', 'data.qty_pnl', 'data.qty_set', 'data.qty_pcs', 'data.intime', 'data.outtime', 'data.result', 'data.status','data.remark', 'data.created_uid', 'data.created_time', 'data.updated_uid', 'data.updated_time', 'wo.wonumber as wo', 'job.partNum as job'];
        $query = ProductReportData::alias('data')
            ->joinModel(Pwo::class, 'wo', 'data.erp_woid=wo.recId')
            ->joinModel(SJob::class, 'job', 'wo.jobId=job.recId')
            ->filterByRules($data,$rules)->orderBy('created_time', 'desc')->paginateData($data);
        $list = $query->get($columns)->toArray();
        $options = ProductReportData::getFieldOptions(['status', 'result']) + [
                'step_id' => array_column(Cache::table(Steps::TABLE_NAME,['id','name']), 'name', 'id'),
                'process_id' => array_column(Cache::table(Process::TABLE_NAME,['id','name']) , 'name', 'id'),
                'station_id' => array_column(Cache::table(Station::TABLE_NAME,['id','name']) , 'name', 'id'),
                'employee_id' => array_column(Cache::table(Employee::TABLE_NAME,['id','name']) , 'name', 'id'),
                'equipment_id' => array_column(Cache::table(Equipment::TABLE_NAME,['id','name']), 'name', 'id'),
            ];
        return $this->_showList(ProductReportData::listFormat($list, $options));
    }

    function detailConfig(Request $request): Response
    {
        $columns = ['id#ID#H', 'parameter_id_text#参数', 'standard#标准值', 'value#实际值', 'max#最大值', 'min#最小值', 'result_text#结果', 'qc_type_text#类型', 'status_text#状态', 'created_uid_text#创建人', 'created_time#创建时间'];
        return $this->_showTable($columns, ProductReportDataItem::getFieldOptions(['status', 'result', 'qc_type']) + ['parameter_id' => array_column(Cache::table(Parameters::TABLE_NAME,['id','name']), 'name', 'id')],ProductReportDataItem::TABLE_NAME);
    }

    function detailList(Request $request): Response
    {
        $reportdata_id = (int)$request->get('reportdata_id');
        if ($reportdata_id) {
            $query = ProductReportDataItem::query()->where('reportdata_id', $reportdata_id)->orderBy('sort','asc');
            $list = $query->get(['id', 'parameter_id', 'standard', 'value', 'max', 'min', 'result', 'qc_type', 'status', 'created_uid', 'created_time'])->toArray();
            $options = ProductReportDataItem::getFieldOptions(['status', 'result', 'qc_type']) + ['parameter_id' => array_column(Cache::table(Parameters::TABLE_NAME,['id','name']), 'name', 'id')];
            return $this->_showList(ProductReportDataItem::listFormat($list, $options));
        }
        return $this->_showList(ProductReportDataItem::listFormat([]));
    }

}
