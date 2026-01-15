<?php
declare(strict_types=1);

namespace app\model\mes;

use app\model\base\BaseModel;
use app\model\base\Parameters;
use app\model\base\Process;
use app\model\base\Steps;
use app\model\base\Unit;
use app\model\erp\Pwo;
use app\service\Cache;
use exception\BusinessException;
use support\Log;

class ProductReportData extends BaseModel
{
    const TABLE_NAME = 'siyi_product_report_data';
    const TABLE_TITLE = 'MES生产报表数据主表';
    const ACC = 'ACC';
    const NG = 'NG';
    const CALC = 'calc';
    const SC_TYPE_REWORK = 'rework';
    const SC_TYPE_NORMAL = 'normal';
    const FIELD_CONFIG = [
        'qty_pnl' => 'PNL',
        'qty_set' => 'SET',
        'qty_pcs' => 'PCS',
        'intime' => '上机时间',
        'outtime' => '下机时间',
        'erp_woid' => '工单ID',
        'employee_id' => '操作员ID',
        'step_id' => '工序ID',
        'process_id' => '工艺ID',
        'equipment_id' => '设备ID',
        'result' => ['title' => '结果', 'options' => [self::ACC => '合格', self::NG => '不合格']],
        'station_id' => '工段ID',
        'template_id' => '报表模板ID',
        'sc_type' => ['title' => '生产类型', 'options' => [self::SC_TYPE_NORMAL => '正常生产', self::SC_TYPE_REWORK => '返工生产']],
    ];

    private static function getErpStepId(int $id): int
    {
        $data = Cache::table(Steps::TABLE_NAME)[$id] ?? [];
        if (($data['status'] ?? '') !== Steps::STATUS_ACTIVE) {
            throw BusinessException::error('没有找到有效的工序');
        }
        if ($data['erp_step_id'] > 0) {
            return $data['erp_step_id'];
        } else {
            throw BusinessException::error('工序没有关联ERP的工序');
        }
    }

    private static function getErpProcessId(int $id): int
    {
        $data = Cache::table(Process::TABLE_NAME)[$id] ?? [];
        if (($data['status'] ?? '') !== Process::STATUS_ACTIVE) {
            throw BusinessException::error('没有找到有效的工艺');
        }
        if ($data['erp_process_id'] > 0) {
            return $data['erp_process_id'];
        } else {
            throw BusinessException::error('工艺没有关联ERP的工艺');
        }
    }

    /**
     * 获取工单信息
     * @param array $get
     * @return array
     */
    static function getWoData(array $get): array
    {
        //查询当前设备是否有未下机的工单
        $producting = self::where([
            'step_id' => $get['step_id'],
            'process_id' => $get['process_id'],
            'station_id' => $get['station_id'],
            'equipment_id' => $get['equipment_id'],
            'template_id' => $get['template_id'],
            'outtime' => null
        ])->first(['id', 'erp_woid', 'qty_pnl', 'qty_set', 'qty_pcs'])?->toArray();


        //查询ERP工单数据
        $woData = Pwo::getWoData(
            $producting ? $producting['erp_woid'] : $get['wonumber'],
            self::getErpStepId($get['step_id']),
            self::getErpProcessId($get['process_id'])
        );


        //合并工单数据
        $woData = array_merge($woData, $producting ?? []);

        //如果没有上机，说明准备上机
        if (empty($woData['id'])) {
            //检查状态是否有已发放
            if (($woData['status'] ?? '') !== Pwo::STATUS_YFF) {
                throw BusinessException::error('工单状态不是已发放');
            }
            //检查结存
            if (empty($woData['qty_pcs_backlog']) || empty($woData['qty_set_backlog'])) {
                throw BusinessException::error('此工单当前工艺没有结存');
            }
            //删除状态字段
            unset($woData['status']);
        }


        //查询已经生产了多少
        $sql = <<<SQL
            select
            isnull(sum(qty_pnl),0) as qty_pnl_complete,
            isnull(sum(qty_set),0) as qty_set_complete,
            isnull(sum(qty_pcs),0) as qty_pcs_complete
            from siyi_product_report_data with(nolock)
            where step_id=:step_id and process_id=:process_id and station_id=:station_id 
            and equipment_id=:equipment_id and template_id=:template_id and erp_woid=:erp_woid and outtime is not null
        SQL;
        $where = [
            'step_id' => $get['step_id'],
            'process_id' => $get['process_id'],
            'station_id' => $get['station_id'],
            'equipment_id' => $get['equipment_id'],
            'template_id' => $get['template_id'],
            'erp_woid' => $woData['erp_woid'],
        ];
        $woData = array_merge($woData, select($sql, $where, true));


        //查询是否有在别的设备上生产过
        $sql = <<<SQL
            select distinct e.name from siyi_product_report_data d with(nolock)
            join siyi_equipment e with(nolock) on e.id = d.equipment_id
            where d.step_id=:step_id and d.process_id=:process_id and d.station_id=:station_id 
            and d.equipment_id<>:equipment_id and d.template_id=:template_id and d.erp_woid=:erp_woid 
        SQL;
        $otherEquipment = select($sql, $where);
        $woData['warning_message'] = empty($otherEquipment) ? '' : '请注意，此工单已经在(' . implode(',', array_column($otherEquipment, 'name')) . ')生产过，换机台生产易出现品质风险，请慎重！';
        $unit = Cache::table(Unit::TABLE_NAME);
        $parameters = Cache::table(Parameters::TABLE_NAME);
        $rtps = Cache::table(ReportTemplateParameter::TABLE_NAME);
        $list = [];
        foreach ($rtps as $rtp) {
            $params = $parameters[$rtp['parameter_id']] ?? [];
            if (
                $rtp['template_id'] === $get['template_id'] && //模板ID
                $rtp['status'] === ReportTemplateParameter::STATUS_ACTIVE && //配置参数状态
                ($params['status'] ?? '') === Parameters::STATUS_ACTIVE //参数库状态
            ) {
                $item = [
                    'name' => $params['name'],
                    'unit' => $unit[$params['unit_id']]['code'] ?? '',
                    'uptoleranceunit' => $unit[$rtp['uptoleranceunit_id']]['code'] ?? '',
                    'downtoleranceunit' => $unit[$rtp['downtoleranceunit_id']]['code'] ?? '',
                    'number' => $rtp['number'],
                    'input_type' => $params['input_type'],
                    'options' => json_decode(($rtp['input_options'] ?: $params['input_options']) ?: '[]', true),
                    'qc_type' => $rtp['qc_type'],
                    'qc_type_text' => ReportTemplateParameter::FIELD_CONFIG['qc_type']['options'][$rtp['qc_type']],
                    'parameter_id' => $rtp['parameter_id'],
                    'standard' => $rtp['standard_value'],
                    'value' => $rtp['default_value'],
                    'uptolerance' => $rtp['uptolerance'],
                    'downtolerance' => $rtp['downtolerance'],
                    'where' => $rtp['where'],
                    'sort' => $rtp['sort'],
                    'template_parameter_id' => $rtp['id'],
                ];
                //获取参数值
                if ($rtp['default_value'] === self::CALC) {
                    $className = '\app\service\ProductReportDataCalc';
                    $exec = 'Rtp' . $rtp['id'];
                    if (method_exists($className, $exec)) {
                        $item = array_merge($item, array_filter(call_user_func([$className, $exec], $woData, $rtp, $get, $params)));
                    } else {
                        throw BusinessException::error("未找到参数({$item['name']})计算方法：{$className}::{$exec}");
                    }
                }
                $list[] = $item;
            }
        }
        empty($list) && throw BusinessException::error('未找到参数列表');
        usort($list, fn($a, $b) => $a['sort'] <=> $b['sort']);
        $woData['parameters'] = $list;
        return $woData;
    }

    /**
     * 上机
     * @param array $post
     * @return int
     */
    static function createData(array $post): int
    {
        //查询ERP工单数据
        $woData = Pwo::getWoData(
            $post['erp_woid'],
            self::getErpStepId($post['step_id']),
            self::getErpProcessId($post['process_id'])
        );
        //检查状态是否有已发放
        if (($woData['status'] ?? '') !== Pwo::STATUS_YFF) {
            throw BusinessException::error('工单没有发放');
        }
        //检查结存
        if (empty($woData['qty_pcs_backlog']) || empty($woData['qty_set_backlog'])) {
            throw BusinessException::error('工单没有结存');
        }
        //检查结存
        if (empty($post['qty_set']) || !($post['qty_set'] <= ($woData['qty_set_backlog'] ?? 0))) {
            throw BusinessException::error('SET数量不正确');
        }
        if (empty($post['qty_pcs']) || !($post['qty_pcs'] <= ($woData['qty_pcs_backlog'] ?? 0))) {
            throw BusinessException::error('PCS数量不正确');
        }
        return self::create([
            'qty_pnl' => $post['qty_pnl'],
            'qty_set' => $post['qty_set'],
            'qty_pcs' => $post['qty_pcs'],
            'erp_woid' => $post['erp_woid'],
            'employee_id' => $post['employee_id'],
            'step_id' => $post['step_id'],
            'process_id' => $post['process_id'],
            'station_id' => $post['station_id'],
            'equipment_id' => $post['equipment_id'],
            'template_id' => $post['template_id'],
            'sc_type' => $post['sc_type'],
        ])->id;
    }

    static function delData(int $id): bool
    {
        self::where(['id' => $id])->delete();
        return true;
    }


}


