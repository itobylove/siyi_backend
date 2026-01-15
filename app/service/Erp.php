<?php
declare(strict_types=1);

namespace app\service;

use app\model\erp\EJobMfgPartParams;
use app\model\erp\EJobMfgParts;
use app\model\erp\EJobParams;
use app\model\erp\EJobRouteParams;
use app\model\erp\EJobRoutes;
use app\model\erp\ErpModel;
use app\model\erp\SJob;
use Generator;
use helper\Arr;

class Erp extends Service
{

    /**
     * 获取生产型号数据
     * @param array $field ['recId']为必传项，区分大小写，其它字段不区分
     * @param int|array $recIds 型号ID
     * @param int $size 最大2000 最好控制在500内
     * @return Generator
     */
    static function getSJob(array $field = ['recId'], int|array $recIds = [], int $size = 100): Generator
    {
        foreach (Arr::chunk($recIds, $size) as $recid) {
            $data = [];
            foreach (SJob::whereIn('recId', $recid)->get($field) as $job) {
                $data[$job->recId] = $job;
            }
            yield $data;
        }
    }

    /**
     * 获取市场参数
     * @param array $field ['recId']为必传项，区分大小写，其它字段不区分
     * @param int|array $jobIds 型号ID
     * @param array|int $parametersId 参数ID
     * @param int $size 最大2000 最好控制在100内
     * @return Generator
     */
    static function getEJobParams(array $field = ['recId'], int|array $jobIds = [], array|int $parametersId = [], int $size = 100): Generator
    {
        foreach (Arr::chunk($jobIds, $size) as $jobId) {
            $query = EJobParams::whereIn('jobId', $jobId);
            $parametersId && $query->whereIn('parametersId', is_int($parametersId) ? [$parametersId] : $parametersId);
            yield $query->get($field);
        }
    }

    /**
     * 获取生产部件参数
     * @param array $field ['recId']为必传项，区分大小写，其它字段不区分
     * @param int|array $jobIds 型号ID
     * @param array|int $parametersId 参数ID
     * @param int $size 最大2000 最好控制在100内,因为有多个IN多了很慢
     * @return Generator
     */
    static function getEJobMfgPartParams(array $field = ['recId'], int|array $jobIds = [], array|int $parametersId = [], int $size = 100): Generator
    {
        foreach (Arr::chunk($jobIds, $size) as $jobId) {
            $query = EJobMfgPartParams::whereIn('jobId', $jobId);
            $parametersId && $query->whereIn('parametersId', is_int($parametersId) ? [$parametersId] : $parametersId);
            yield $query->get($field);
        }
    }

    /**
     * 获取工艺流程参数
     * @param array $field ['recId']为必传项，区分大小写，其它字段不区分
     * @param int|array $jobIds 型号ID
     * @param array|int $parametersId 参数ID
     * @param array|int $processId 工艺ID
     * @param int $size 最大2000 最好控制在100内,因为有多个IN多了很慢
     * @return Generator
     */
    static function getEJobRouteParams(array $field = ['recId'], int|array $jobIds = [], array|int $parametersId = [], array|int $processId = [], int $size = 100): Generator
    {
        foreach (Arr::chunk($jobIds, $size) as $jobId) {
            $query = EJobRouteParams::whereIn('jobId', $jobId);
            $processId && $query->whereIn('processId', is_int($processId) ? [$processId] : $processId);
            $parametersId && $query->whereIn('parametersId', is_int($parametersId) ? [$parametersId] : $parametersId);
            yield $query->get($field);
        }
    }

    /**
     * 获取工艺流程
     * @param array $field ['recId']为必传项，区分大小写，其它字段不区分
     * @param int|array $jobIds 型号ID
     * @param array|int $processId 工艺ID
     * @param int $size 最大2000 最好控制在100内,因为有多个IN多了很慢
     * @return Generator
     */
    static function getEJobRoutes(array $field = ['recId'], int|array $jobIds = [], array|int $processId = [], int $size = 100): Generator
    {
        foreach (Arr::chunk($jobIds, $size) as $jobId) {
            $query = EJobRoutes::whereIn('jobId', $jobId);
            $processId && $query->whereIn('processId', is_int($processId) ? [$processId] : $processId);
            yield $query->get($field);
        }
    }

    /**
     * 获取生产部件
     * @param array $field ['recId']为必传项，区分大小写，其它字段不区分
     * @param int|array $jobIds 型号ID
     * @param string $flagPM 筛选标志 P部件 M物料 默认全部
     * @param int $size 最大2000 最好控制在100内,因为有多个IN多了很慢
     * @return Generator
     */
    static function getEJobMfgParts(array $field = ['recId'], int|array $jobIds = [], string $flagPM = '', int $size = 500): Generator
    {
        foreach (Arr::chunk($jobIds, $size) as $jobId) {
            $query = EJobMfgParts::whereIn('jobId', $jobId);
            $flagPM && $query->where('flagPM', $flagPM);
            yield $query->get($field);
        }
    }

    /**
     * 获取工厂列表
     * @param int|null $id ID
     *  - null 获取所有
     *  - int 获取指定
     * @param string $field 字段 如果为空则返回所有字段
     * @return array|string|int
     */
    static function getPlant(int $id = null, string $field = 'title'): array|string|int
    {
        $list = [
            '1' => ['id' => 1, 'title' => '湖北龙腾', 'en' => 'hb', 'P' => 'B', 'company_id' => 1],
            '4' => ['id' => 4, 'title' => '深圳龙腾', 'en' => 'sz', 'P' => 'A', 'company_id' => 4],
            '6' => ['id' => 6, 'title' => '珠海龙昌', 'en' => 'zh', 'P' => 'C', 'company_id' => 5],
        ];
        return isset($id) ? ($field ? ($list[$id][$field] ?? '') : $list[$id]) : $list;
    }

    /**
     * 物料类型
     *
     * @param ?string $keyBy 重置键
     * @param int $cacheTime 缓存时间
     * @return array
     */
    static function getMaterialType(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = 'select recId,matTypeCode,matTypeName from S_MaterialType order by matTypeCode';
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    /**
     * 市场参数列表 （只有参数，没有值）
     *
     * @param ?string $keyBy 重置键
     * @param int $cacheTime 缓存时间
     * @return array
     */
    static function getJobParamsList(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = "select distinct s.recId,s.name,s.code,s.seq,s.unitId,s.recId as value,s.name as label,N'jobParams' as type from S_Parameters as s inner join E_JobParams jp on s.recId = jp.parametersId where s.ifActive=1 order by s.seq";
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    /**
     * 工程参数列表 （只有参数，没有值）
     *
     * @param ?string $keyBy 重置键
     * @param int $cacheTime 缓存时间
     * @return array
     */
    static function getJobMfgPartParamsList(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = "select distinct  s.recId,s.name,s.code,s.unitId,s.recId as value,s.name as label,N'jobMfgPartParams' as type  from S_Parameters as s inner join E_JobMfgPartParams jmpp on s.recId = jmpp.parametersId where s.ifActive=1";
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    /**
     * 流程参数列表 （只有参数，没有值）
     *
     * @param ?string $keyBy 重置键
     * @param int $cacheTime
     * @return array
     */
    static function getJobRouteParamsList(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = "select distinct  s.recId,s.name,s.code,s.unitId,p.name as processName,jr.processId,s.recId as value,s.name as label,N'jobRouteParams' as type
from S_Parameters as s
inner join E_JobRouteParams jrp on s.recId = jrp.parametersId
inner join E_JobRoutes as jr on jr.recId = jrp.jobRoutesId
inner  join T_Process as p on p.recId = jr.processId where s.ifActive=1";
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    /**
     * 雇员
     */
    static function getBusinessmanList(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = "select recId,code,name,concat(name,' (',code,')') as label,recId as value  from S_BusinessMan where ifActive = 1 order by code";
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    /**
     * 设备
     */
    static function getEquipmentList(string $keyBy = null, int $cacheTime = 600): array
    {
        //type = 1 仪器  type= 0 设备
        $sql = "select recId,plantsId,eqCode as code,eqName as name ,concat(eqName,' (',eqCode,' )') as label,recId as value  from EQ_Equipments where ifActive = 1 and type=0 order by eqCode";
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    /**
     * 供应商
     */
    static function getSupplierList(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = 'select recId,code,name from M_Suppliers where ifActive = 1 order by code';
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    static function getEJobRouteParamsList(array $where, string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = 'select recId,parametersId,parameterValue from E_JobRouteParams where jobId=:jobId and mfgpartId = :mfgPartId';
        return Cache::select($sql, $where, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

    static function getParameterList(string $keyBy = null, int $cacheTime = 600): array
    {
        $sql = 'select recId,code,name from S_Parameters where ifActive = 1 order by code';
        return Cache::select($sql, keyBy: $keyBy, db: ErpModel::DB_CONN, cacheTime: $cacheTime);
    }

}
