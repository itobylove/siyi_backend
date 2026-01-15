<?php
declare(strict_types=1);

namespace app\model\erp;

use app\model\mes\ProductReportData;

class Pwo extends ErpModel
{
    const TABLE_TITLE = 'ERP工单表';
    const TABLE_NAME = 'p_wo';
    /**
     * 外协
     */
    const STATUS_WX = 1;
    /**
     * 未发放
     */
    const STATUS_WFF = 2;
    /**
     * 已发放
     */
    const STATUS_YFF = 3;
    /**
     * 暂停
     */
    const STATUS_ZT = 4;
    /**
     * 取消
     */
    const STATUS_QX = 5;
    /**
     * 完成
     */
    const STATUS_WC = 6;
    const FIELD_CONFIG = [
        'wonumber' => '工单号',
    ];

    /**
     * 获取指定工序指定工艺的在线工单
     * @param string|int $wonumber
     * @param int $step_id
     * @param int $process_id
     * @return array
     */
    static function getWoData(string|int $wonumber, int $step_id, int $process_id): array
    {
        $where = is_int($wonumber) ? 'wo.recid=:wonumber' : 'wo.wonumber=:wonumber';
        $sql = <<<SQL
            select wo.wonumber,sj.partnum,sj.partrev,mfg.mfgpartcode,
            isnull(r.qty_pnl_backlog,0) qty_pnl_backlog,
            isnull(r.qty_array_backlog,0) qty_set_backlog,
            isnull(r.qty_pcs_backlog,0) qty_pcs_backlog,
            wo.status,sj.pcsofarray pcsofset,sj.pcsofpanel pcsofpnl,
            case when wo.ab='a' then sj.pcsofpanel else sj.pcsofpanel_b end /sj.pcsofarray setofpnl,
            wo.mfgpartid,wo.jobid,wo.recid erp_woid,r.processid erp_process_id,r.stepid erp_step_id
            from p_wo wo with(nolock)
            join e_jobmfgparts mfg with(nolock) on mfg.recid=wo.mfgpartid
            join s_job sj with(nolock) on sj.recid=wo.jobid
            left join p_moroute r with(nolock) on r.woid=wo.recid and r.qty_pcs_backlog>0 and r.stepid=:step_id and r.processid=:process_id
            where $where
        SQL;
        $params = ['wonumber' => $wonumber, 'step_id' => $step_id, 'process_id' => $process_id];
        return select($sql, $params, true, db: self::DB_CONN);
    }

    /**
     * 获取工单下拉列表
     */
    static function getSelectOptions(): array
    {
        $sql = <<<SQL
            select wo.recid,wo.wonumber from p_wo wo with(nolock)
        SQL;
        return select(sql: $sql, keyBy: 'recId', db: self::DB_CONN);
    }

    static function getWoJobList(string|int $wonumber): array
    {
        $where = is_int($wonumber) ? 'pw.recid=:wonumber' : 'pw.wonumber=:wonumber';
        $sql = <<<SQL
           select pw.recid erp_woid,pw.wonumber,pw.jobId,sj.partnum,sj.partrev, sj.panelLen ,sj.panelWid,pw.mfgPartId 
           from p_wo pw with(nolock) join s_job sj with(nolock) on sj.recid=pw.jobid where $where
        SQL;
        return select($sql, ['wonumber' => $wonumber], true, db: self::DB_CONN);
    }

}
