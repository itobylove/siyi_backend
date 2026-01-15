<?php
declare(strict_types=1);

namespace app\model\mes;

use app\model\base\BaseModel;
use app\model\base\Equipment;
use app\model\base\EquipmentUser;
use app\model\base\Process;
use app\model\base\ProcessStation;
use app\model\base\Station;
use app\model\base\StationEquipment;
use app\model\base\Steps;
use app\model\base\StepsProcess;
use app\service\Cache;
use exception\BusinessException;
use Respect\Validation\Validator as v;
use support\Db;

class ReportTemplateEquipment extends BaseModel
{
    const TABLE_NAME = 'siyi_report_template_equipment';
    const TABLE_TITLE = 'MES报表模板设备表';
    const ISMULTISELECT_NO = 'NO';
    const ISMULTISELECT_YES = 'YES';
    const FIELD_CONFIG = [
        'template_id' => '模板ID',
        'equipment_id' => '设备ID',
        'ismultiselect' => ['title' => '允许多工单上机', 'options' => [self::ISMULTISELECT_NO => '否', self::ISMULTISELECT_YES => '是']],
    ];


    /**
     * 保存模板设备 （一个模板可以设置多个设备使用）
     * @return bool
     */
    static function saveTemplateEquipment(array $post): bool
    {
        $template_id = $post['template_id'] ?? null;
        $status = $post['status'] ?? null;
        $ismultiselect = $post['ismultiselect'] ?? null;
        $equipment_ids = $post['equipment_id'] ?? null;
        $remark = $post['remark'] ?? null;
        v::intVal()->min(1)->setName('模板')->assert($template_id);
        v::arrayType()->each(v::intVal()->min(1))->setName('设备')->assert($equipment_ids);
        v::intVal()->setName('是否多工单上机')->assert($ismultiselect);
        v::intVal()->setName('状态')->assert($status);
        return Db::transaction(function () use ($template_id, $equipment_ids, $ismultiselect, $status, $remark) {
            self::where('template_id', $template_id)->whereIn('equipment_id', $equipment_ids)->select('id')->get()->each->delete();
            foreach ($equipment_ids as $equipment_id) {
                self::create(['equipment_id' => $equipment_id, 'template_id' => $template_id, 'status' => $status, 'ismultiselect' => $ismultiselect, 'remark' => $remark]);
            }
            return true;
        });
    }

    /**
     * 删除模板设备
     *
     * @param array $post
     * @return bool
     */
    static function deleteTemplateEquipment(array $post): bool
    {
        try {
            $template = self::findMany($post['ids']);
            if ($template->count() != count($post['ids'])) throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }

    static function updateTemplateEquipment(array $post): bool
    {
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }


    /**
     * 获取报表配置
     * @param int $uid
     * @return array
     */
    static function getConfigByUid(int $uid): array
    {
        $sql = <<<SQL
            select eu.user_id,te.template_id,te.equipment_id,se.station_id,ps.process_id,sp.step_id,te.id
            from siyi_report_template_equipment te with(nolock) --模板与设备关系表
            join siyi_equipment_user eu with(nolock) on eu.equipment_id = te.equipment_id --设备与用户关系表
            join siyi_station_equipment se with(nolock) on se.equipment_id = te.equipment_id --工段与设备关系表
            join siyi_process_station ps with(nolock) on ps.station_id = se.station_id --工艺与工段关系表
            join siyi_steps_process sp with(nolock) on sp.process_id = ps.process_id --工序与工艺关系表
            where eu.user_id=:uid and te.status=:s1 and eu.status=:s2 and se.status=:s3 and ps.status=:s4 and sp.status=:s5
        SQL;
        $config = select($sql, [
            'uid' => $uid,
            's1' => self::STATUS_ACTIVE,
            's2' => EquipmentUser::STATUS_ACTIVE,
            's3' => StationEquipment::STATUS_ACTIVE,
            's4' => ProcessStation::STATUS_ACTIVE,
            's5' => StepsProcess::STATUS_ACTIVE,
        ]);
        $step = Cache::table(Steps::TABLE_NAME);//工序表
        $process = Cache::table(Process::TABLE_NAME);//工艺表
        $station = Cache::table(Station::TABLE_NAME);//工段表
        $equipment = Cache::table(Equipment::TABLE_NAME);//设备表
        $template = Cache::table(ReportTemplate::TABLE_NAME);//模板表
        $employee = Cache::get('mesProductReportEmployee_' . request()->user->token);//获取当前我已上机的员工
        $data = [];
        foreach ($config as $item) {
            if (
                $template[$item['template_id']]['status'] !== ReportTemplate::STATUS_ACTIVE
                || $equipment[$item['equipment_id']]['status'] !== Equipment::STATUS_ACTIVE
                || $station[$item['station_id']]['status'] !== Station::STATUS_ACTIVE
                || $process[$item['process_id']]['status'] !== Process::STATUS_ACTIVE
                || $step[$item['step_id']]['status'] !== Steps::STATUS_ACTIVE
            ) continue;
            $data[] = [
                'step_id' => $item['step_id'],
                'step_name' => $step[$item['step_id']]['name'],
                'process_id' => $item['process_id'],
                'process_name' => $process[$item['process_id']]['name'],
                'station_id' => $item['station_id'],
                'station_name' => $station[$item['station_id']]['name'],
                'equipment_id' => $item['equipment_id'],
                'equipment_name' => $equipment[$item['equipment_id']]['name'],
                'template_id' => $item['template_id'],
                'template_name' => $template[$item['template_id']]['name'],
                'erp_step_id' => $step[$item['step_id']]['erp_step_id'],
                'erp_process_id' => $process[$item['process_id']]['erp_process_id'],
                'employee_id' => $employee['id'] ?? 0,
                'employee_name' => $employee['name'] ?? '',
            ];
        }
        empty($data) && throw BusinessException::error('没有找到设备模板配置');
        return $data;
    }
}