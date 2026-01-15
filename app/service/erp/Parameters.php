<?php

namespace app\service\erp;

use app\service\Erp;
use app\model\erp\SJob;
use app\model\base\ParameterRules;
use app\model\erp\EJobRoutes;
use app\model\erp\EJobParams;
use app\model\erp\EJobMfgParts;
use app\model\erp\EJobRouteParams;
use app\model\erp\EJobMfgPartParams;

class Parameters extends Erp {
	
	/**
	 * 型号列表
	 *
	 * @var array
	 */
	private array $jobList = [];
	
	/**
	 * 部件列表
	 *
	 * @var array
	 */
	private array $mfgList = [];
	
	/**
	 * 流程列表
	 *
	 * @var array
	 */
	private array $routerList = [];
	
	/**
	 * 参数列表
	 *
	 * @var array
	 */
	private array $parameterList = [];
	
	/**
	 * 参数值列表
	 *
	 * @var array
	 */
	private array $parameterValues = [];
	
	
	function __construct(array $jobIds = []) {
		$jobIds && $this->init($jobIds);
	}
	
	/**
	 * 初始化，全部查询
	 *
	 * @param array $jobIds 型号ID(多个)
	 * @return $this
	 */
	function init(array $jobIds,$where=[]): self {
		$parameterIdList = [];
		$jobAttrs = ['recId', 'partNum', 'partRev'];
		$mfgAttrs = ['jobId', 'mfgPartCode', 'mfgPartName', 'flagPM', 'seq'];
		$this->parameterList = ParameterRules::where(array_merge(['status' =>1], $where))->get()->toArray(); // 获取定义的所有参数
		foreach ($this->parameterList as $parameter) {
			if(in_array($parameter['type'], ParameterRules::TYPE_ERP_PARAMS_LIST)) { // 取的是参数，先收集参数ID
				$parameterIdList[$parameter['type']][] = (int)$parameter['erp_key'];
			} elseif($parameter['type'] === ParameterRules::TYPE_ERP_JOB) { // JOB属性
				$jobAttrs[] = $parameter['erp_key'];
			} elseif($parameter['type'] === ParameterRules::TYPE_ERP_MFG) { // 部件属性
				$mfgAttrs[] = $parameter['erp_key'];
			}
		}
		$this->jobList = array_column(SJob::where('recId', $jobIds)->select($jobAttrs)->get()->toArray(), null, 'recId');             // 获取所有型号
		$this->mfgList = array_column(EJobMfgParts::where('jobId', $jobIds)->select($mfgAttrs)->get()->toArray(), null, 'jobId');     // 获取所有部件
		$this->routerList = EJobRoutes::where('jobId', $jobIds)->get()->toArray(); // 获取所有流程
		// 获取参数值
		foreach ($parameterIdList as $type => $parameterIds) {
			$where = ['a.jobId' => $jobIds, 'a.parametersId' => $parameterIds];
			switch ($type) {
				case ParameterRules::TYPE_ERP_JOB_PARAMS:
					$this->parameterValues[$type] = EJobParams::alias('a')->where($where)->get()->toArray(); // 获取市场参数
					break;
				case ParameterRules::TYPE_ERP_MFG_PARAMS:
					$this->parameterValues[$type] = EJobMfgPartParams::alias('a')->where($where)->get()->toArray();// 获取部件参数
					break;
				case ParameterRules::TYPE_ERP_ROUTE_PARAMS:
					$this->parameterValues[$type] = EJobRouteParams::alias('a')->joinRouter('b')->select(['a.*', 'b.processId', 'b.seq as routerSeq'])->where($where)->get()->toArray(); // 获取流程参数
					break;
			}
		}
		return $this;
	}
	
	/**
	 * 获取型号
	 *
	 * @param int $jobId 型号ID
	 * @return array
	 */
	function getJob(int $jobId): array {
		return $this->jobList[$jobId] ?? [];
	}
	
	/**
	 * 获取部件
	 *
	 * @param int      $jobId 型号ID
	 * @param int|null $mfgId 部件ID
	 * @return array
	 */
	function getMfg(int $jobId, int $mfgId = null): array {
		$mfgList = array_column($this->mfgList[$jobId] ?? [], null, 'recId');
		return $mfgId ? $mfgList[$mfgId] ?? [] : $mfgList;
	}
	
	/**
	 * 获取市场参数
	 *
	 * @param int $jobId 型号ID
	 * @return array
	 */
	function jobParameters(int $jobId): array {
		$parameterValues = $this->parameterValues[ParameterRules::TYPE_ERP_JOB_PARAMS] ?? [];
		return array_filter($parameterValues, fn($item) => $item['jobId'] === $jobId);
	}
	
	/**
	 * 获取部件参数
	 *
	 * @param int      $jobId 型号ID
	 * @param int|null $mfgId 部件ID
	 * @return array
	 */
	function mfgParameters(int $jobId, int $mfgId = null): array {
		$parameterValues = $this->parameterValues[ParameterRules::TYPE_ERP_MFG_PARAMS] ?? [];
		return array_filter($parameterValues, fn($item
		) => $item['jobId'] === $jobId && (!$mfgId || $item['mfgpartId'] === $mfgId));
	}
	
	/**
	 * 获取流程参数
	 *
	 * @param int      $jobId     型号ID
	 * @param int|null $mfgId     部件ID
	 * @param int|null $processId 工艺ID
	 * @return array
	 */
	function routerParameters(int $jobId, int $mfgId = null, int $processId = null): array {
		$parameterValues = $this->parameterValues[ParameterRules::TYPE_ERP_ROUTE_PARAMS] ?? [];
		$result = [];
		foreach ($parameterValues as $item) {
			if($item['jobId'] === $jobId && (!$mfgId || $item['mfgpartId'] === $mfgId) && (!$processId || $item['processId'] === $processId)) {
				$result[$item['jobId']][$item['mfgpartId']][$item['processId']] = $item;
			}
		}
		return $result;
	}
	
}
