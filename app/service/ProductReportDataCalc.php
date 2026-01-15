<?php
declare(strict_types=1);

namespace app\service;

use app\model\base\ErpDataMap;
use app\model\base\Process;
use app\model\erp\EJobRouteParams;
use app\model\erp\EJobRoutes;
use app\model\erp\ErpModel;
use app\model\erp\EStackUpInfo;
use app\model\erp\MMaterials;
use app\model\erp\Pmo;
use app\model\erp\PMoBom;
use app\model\erp\Pwo;
use app\model\erp\SJob;
use support\Db;

/**
 * 生产报表参数计算服务
 */
class ProductReportDataCalc
{
    /**
     * 获得流程参数数据
     */
    static function getEJobRouteParams(array $woData, array $rtp, array $get, array $params): mixed
    {
        $process = Cache::table(Process::TABLE_NAME);
        $data = Db::connection(ErpModel::DB_CONN)
            ->table(EJobRouteParams::getFullTableName('p'))
            ->join(EJobRoutes::getFullTableName('r'), 'r.recid', '=', 'p.jobRoutesId')
            ->where([
                ['r.jobid', '=', $woData['jobid']],
                ['r.mfgpartId', '=', $woData['mfgpartid']],
                ['r.processid', '=', $process[$get['process_id']]['erp_process_id'] ?? 0],
                ['p.parametersId', '=', $rtp['erp_parameter_id']],
            ])->first(['p.parameterValue']);
        return $params['input_type'] === 'number' ? (float)$data?->parameterValue : $data?->parameterValue;
    }

    /**
     * 获取叠构数据
     */
    static function getEStackUpInfo(array $woData): array
    {
        return Db::connection(ErpModel::DB_CONN)
            ->table(EStackUpInfo::getFullTableName('p'))
            ->join(MMaterials::getFullTableName('m'), 'm.recid', '=', 'p.materialId')
            ->where('p.jobid', '=', $woData['jobid'])->get(['p.layername','m.userDef01','m.userDef02','m.orgType','m.resin','m.tg'])->toArray();
    }

    /**
     * 获取参数数据
     */
    static function getPmoBom(array $woData, array $get): array
    {
        $process = Cache::table(Process::TABLE_NAME);
        return Db::connection(ErpModel::DB_CONN)
            ->table(Pwo::getFullTableName('pwo'))
            ->join(Pmo::getFullTableName('pmo'), 'pmo.recid', '=', 'pwo.moId')
            ->join(PMoBom::getFullTableName('pmbom'), 'pmbom.moId', '=', 'pmo.recId')
            ->join(MMaterials::getFullTableName('mat'), 'mat.recid', '=', 'pmbom.materialsId')
            ->where([
                ['pwo.woNumber', '=', $woData['wonumber']],
                ['pmbom.mfgpartId', '=', $woData['mfgpartid']],
                ['pmbom.processid', '=', $process[$get['process_id']]['erp_process_id'] ?? 0],
            ])
            ->get(['mat.userDef01','mat.userDef02','mat.orgType','mat.resin','mat.tg'])->toArray();
    }
    /**
     * PNL长
     *
     * @param array $woData
     * @return array
     */
    static function Rtp1(array $woData): array
    {
        $request = request();
        $sjob = $request->_sjob ?? null;
        if (empty($sjob)) {
            $sjob = $request->_sjob = SJob::where('recid', '=', $woData['jobid'])->first();
        }
        return [
            'standard' => (float)$sjob->panelLen,
            'value' => (float)$sjob->panelLen,
        ];
    }

    /**
     * PNL宽
     */
    static function Rtp2(array $woData): array
    {
        $request = request();
        $sjob = $request->_sjob ?? null;
        if (empty($sjob)) {
            $sjob = $request->_sjob = SJob::where('recid', '=', $woData['jobid'])->first();
        }
        return [
            'standard' => (float)$sjob->panelWid,
            'value' => (float)$sjob->panelWid,
        ];
    }

    /**
     * 开料铜厚
     */
    static function Rtp3(array $woData, array $rtp, array $get, array $params): array
    {
        $value = self::getEJobRouteParams($woData, $rtp, $get, $params);
        if ($rtp['erpdatamap_key'] && $data = ErpDataMap::map($rtp['erpdatamap_key'], $value)) {
            return [
                'standard' =>  (float)$data['value'],
                'value' =>  (float)$data['value'],
                'max' => $data['uptolerance'],
                'min' => $data['downtolerance'],
                'where' =>  ($data['uptolerance'] && $data['downtolerance']) ? $data['uptolerance'].'/'.$data['downtolerance'] : '',
            ];
        }
        return [
            'standard' => $value,
            'value' => $value,
            'where' => $value,
        ];
    }


    /**
     * 板厚
     */
    static function Rtp4(array $woData, array $rtp, array $get, array $params): array
    {
        $value = self::getEJobRouteParams($woData, $rtp, $get, $params);
        if ($rtp['erpdatamap_key'] && $data = ErpDataMap::map($rtp['erpdatamap_key'], $value)) {
            return [
                'standard' =>  (float)$data['value'],
                'value' =>  (float)$data['value'],
                'max' => $data['uptolerance'],
                'min' => $data['downtolerance'],
                'where' =>  ($data['uptolerance'] && $data['downtolerance']) ? $data['uptolerance'].'/'.$data['downtolerance'] : '',
            ];
        }
        return [
            'standard' => $value,
            'value' => $value,
        ];
    }


    /**
     * 材料型号
     */
    static function Rtp6(array $woData, array $rtp, array $get, array $params): array
    {
        $data = self::getPmoBom($woData, $get);
        return $data ? ['standard' => $data[0]->userDef02, 'value' => $data[0]->userDef02] : [];
    }

    /**
     * 板厚
     */
    static function Rtp13(array $woData, array $rtp, array $get, array $params): array
    {
        return self::Rtp4($woData, $rtp, $get, $params);
    }

    /**
     * 材料型号
     */
    static function Rtp14(array $woData, array $rtp, array $get, array $params): array
    {
        return self::Rtp6($woData, $rtp, $get, $params);
    }

    /**
     * 开料TG值
     */
    static function Rtp15(array $woData, array $rtp, array $get, array $params): array
    {
        $data = self::getPmoBom($woData, $get);
        return $data ? ['standard' => $data[0]->tg, 'value' => $data[0]->tg] : [];
    }
}


