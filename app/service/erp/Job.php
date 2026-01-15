<?php

namespace app\service\erp;

use app\service\Erp;
use app\model\base\Steps;
use app\model\erp\ErpModel;
use app\model\base\Process;
use app\model\job\JobParams;
use app\model\job\JobRoutes;
use app\model\job\JobMfgParts;
use app\model\job\JobRouteParams;
use app\model\base\Parameters;
use app\model\base\ProcessStation;
use app\model\job\JobMfgPartParams;
use app\model\base\StationParameters;

class Job extends Erp {
	
	/**
	 * 获取ERP的JOB数据
	 * @param string $sql
	 * @param array  $param
	 * @param bool $geErpParams 是否获取ERP的参数
	 * @return array
	 */
	static function getErpJobData(string $sql, array $param = [],bool $geErpParams=false): array {
		$sql = "select partNum as part_num,partRev as part_rev,plantId as plant_id,recId as erp_id from S_Job " . $sql;
		$jobList = select($sql, $param, db: ErpModel::DB_CONN);
		$result = [];
		foreach ($jobList as $job) {
			// 部件
			$sql = "select jobId as job_id,recId as erp_id,flagPM as flag_pm,layerType as layer_type,partLevel as part_level,mfgPartCode as code,mfgPartName as name from E_JobMfgParts as jmp where jobId=:jobId";
			$mfg = select($sql, ['jobId' => $job['erp_id']], db: ErpModel::DB_CONN);
			
			// 流程
			$sql = "select jobId as job_id,recId as erp_id,jr.mfgpartId as mfgpart_id,jr.processId as process_id,stepsId as step_id,jr.seq as sort from E_JobRoutes as jr where jr.jobId=:jobId";
			$route = select($sql, ['jobId' => $job['erp_id']], db: ErpModel::DB_CONN);
			
			// 市场参数
			$sql = "select jobId as job_id,recId as erp_id,parametersId as parameter_id,parameterValue as parameter_value from E_JobParams as jp where jobId=:jobId";
			$jobParams = $geErpParams ? select($sql, ['jobId' => $job['erp_id']], db: ErpModel::DB_CONN) : [];
			
			// 工程参数
			if($mfg && $geErpParams) {
				$sql = "select jobId as job_id,recId as erp_id,mfgpartId as mfgpart_id,parametersId as parameter_id,parameterValue as parameter_value
from E_JobMfgPartParams as jmpp where jobId=:jobId";
				$mfgParams = select($sql, ['jobId' => $job['erp_id']], db: ErpModel::DB_CONN);
			} else {
				$mfgParams = [];
			}
			
			// 流程参数
			if($route && $geErpParams) {
				$sql = "select jr.jobId as job_id,jrp.recId as erp_id,jrp.jobRoutesId as route_id,jr.mfgpartId as mfgpart_id,  jrp.parametersId as parameter_id,jrp.parameterValue  as parameter_value from E_JobRouteParams as jrp
                 left join E_JobRoutes as jr on  jr.recId=jrp.jobRoutesId
                 where jr.jobId=:jobId ";
				$routeParams = select($sql, ['jobId' => $job['erp_id']], db: ErpModel::DB_CONN);
			} else {
				$routeParams = [];
			}
			$result[] = [
				'job'         => $job,
				'mfg'         => $mfg,
				'route'       => $route,
				'jobParams'   => $jobParams,
				'mfgParams'   => $mfgParams,
				'routeParams' => $routeParams,
			];
		}
		return $result;
	}
	
	/**
	 * 保存ERP的JOB数据
	 * @param array $jobData
	 * @return true
	 */
	static function saveJobData(array $jobData): true {
		$job = $jobData['job'] ?? [];                                                       // 型号
		$mfgList = array_column($jobData['mfg'], null, 'erp_id');                           // 部件
		$routeList = array_column($jobData['route'], null, 'erp_id');                   // 流程
		$jobParamsList = array_column($jobData['jobParams'], null, 'erp_id');               // 市场参数
		$mfgParamsList = array_column($jobData['mfgParams'], null, 'erp_id');           // 工程参数
		$routeParamsList = array_column($jobData['routeParams'], null, 'erp_id');       // 流程参数
		
		// 1. 更新本地JOB
		$siyi_job = \app\model\job\Job::updateOrCreate(['erp_id' => $job['erp_id']], $job)->getAttributes();
		
		// 2. 更新本地部件
		foreach ($mfgList as $item) {
			$item = array_merge($item, ['job_id' => $siyi_job['id']]);
			$siyi_mfg[$item['erp_id']] = JobMfgParts::updateOrCreate(['erp_id' => $item['erp_id']], $item)->getAttributes();
		}
		
		// 3. 更新本地流程
		foreach ($routeList as $item) {
			$item = array_merge($item, [
				'job_id'     => $siyi_job['id'],
				'mfgpart_id' => $siyi_mfg[$item['mfgpart_id']]['id'],
				'step_id'    => Steps::getLocalStep($item['step_id'], 'id'),
				'process_id' => Process::getLocalProcess($item['process_id'], 'id'),
				'type'       => JobRoutes::TYPE_ERP,
				'pid'        => 0
			]);
			$siyi_route[$item['erp_id']] = JobRoutes::updateOrCreate(['erp_id' => $item['erp_id']], $item)->getAttributes();
		}
		
		// 4. 更新本地市场参数
		foreach ($jobParamsList as $item) {
			$item = array_merge($item, [
				'job_id'       => $siyi_job['id'],
				'parameter_id' => Parameters::getLocalParameters($item['parameter_id'], 'id'),
			]);
			JobParams::updateOrCreate(['erp_id' => $item['erp_id']], $item)->getAttributes();
		}
		
		// 5. 更新本地工程参数
		foreach ($mfgParamsList as $item) {
			$item['job_id'] = $siyi_job['id'];
			$item = array_merge($item, [
				'job_id'       => $siyi_job['id'],
				'mfgpart_id'   => $siyi_mfg[$item['mfgpart_id']]['id'],
				'parameter_id' => Parameters::getLocalParameters($item['parameter_id'], 'id'),
			]);
			JobMfgPartParams::updateOrCreate(['erp_id' => $item['erp_id']], $item)->getAttributes();
		}
		
		// 6. 更新本地流程参数
		foreach ($routeParamsList as $item) {
			$item = array_merge($item, [
				'job_id'       => $siyi_job['id'],
				'mfgpart_id'   => $siyi_mfg[$item['mfgpart_id']]['id'],
				'route_id'    => $siyi_route[$item['route_id']]['id'],
				'parameter_id' => Parameters::getLocalParameters($item['parameter_id'], 'id'),
			]);
			JobRouteParams::updateOrCreate(['erp_id' => $item['erp_id']], $item)->getAttributes();
		}
		
		// 7. 生成工段流程 + 生成工段参数
		foreach ($routeList as $item) {
			$process_id = Process::getLocalProcess($item['process_id'], 'id');
			$stationList = ProcessStation::getProcessStation($process_id);
			foreach ($stationList as $station){
				$station_route=[
					'type'       => JobRoutes::TYPE_SIYI,
					'pid'        => $siyi_route[$item['erp_id']]['id'],
					'job_id'     => $siyi_job['id'],
					'mfgpart_id' => $siyi_mfg[$item['mfgpart_id']]['id'],
					'process_id' => Process::getLocalProcess($item['process_id'], 'id'),
					'step_id'    => Steps::getLocalStep($item['step_id'], 'id'),
					'station_id' => $station['id'],
					'sort'       => $siyi_route[$item['erp_id']]['sort'],
				];
				$station_route = JobRoutes::updateOrCreate(['pid' => $station_route['pid'],'station_id'=>$station_route['station_id']], $station_route)->getAttributes();
				$station_params= StationParameters::getStationParameters($station['id']); // 获取工段下配置的参数列表
				foreach ($station_params as $param){
					$route_param=[
						'job_id'       => $station_route['job_id'],
						'mfgpart_id'   => $station_route['mfgpart_id'],
						'route_id'     => $station_route['id'],
						'parameter_id' => $param['id'],
					];
					JobRouteParams::updateOrCreate(['route_id' => $route_param['route_id'],'parameter_id'=>$route_param], $route_param)->getAttributes();
				}
			
			}
		}
		return true;
	}
}
