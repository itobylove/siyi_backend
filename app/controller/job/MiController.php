<?php
declare(strict_types=1);

namespace app\controller\job;

use helper\Str;
use app\model\erp\SJob;
use app\model\erp\ErpModel;
use app\controller\base\Controller;
use support\Response;

/**
 * 虚拟MI - MI
 */
class MiController extends Controller {
	
	function job(): Response|array {
		$erp_id = $this->get['erp_id'] ?? 0;
		$fields = SJob::getAttrTitle();
//		$fields = ['partNum' => '型号', 'partRev' => '版本','partName' => '客户物料编码','createDate'=>'创建时间','type'=>'类型','status'=>'状态','approveStatus'=>'审批'];
		$job = SJob::where('recId', $erp_id)->select(array_keys($fields))->first()->toArray();
		$columns=[];
		$job =Str::toNumber($job);
		foreach ($fields as $key => $field) {
			if(is_null($job[$key]) || $job[$key]===''){
				unset($job[$key]);
				continue;
			}
			if(in_array($key,['status','type','approveStatus'])){
				$keyTitle=$key.'_text';
			}else{
				$keyTitle = $key;
			}
			$columns[] = ['field' => $keyTitle, 'title' => $field];
		}
		$job = $job ? array_merge($job, SJob::rowFormat($job)) : [];
		return success(['columns' => $columns, 'data' => $job ? [$job] : [], 'id' => 'job_mi_job']);
	}
	
	function jobParams(): Response|array {
		$erp_id = $this->get['erp_id'] ?? 0;
		$sql="
select sp.parameterValue,sp.parametersId,u.name as unitName,p.name as parametersName,p.code as parametersCode from E_JobParams as sp
inner join S_Parameters as p with (nolock) on p.recId=sp.parametersId
left join T_unit as u with (nolock)  on u.recId=p.unitId and u.name not in (N'无')
where sp.jobId=:jobId";
		$list= $erp_id?select($sql,['jobId'=>$erp_id],db:ErpModel::DB_CONN):[];
		$columns=['parametersName#市场参数','parameterValue#参数值','unitName#单位','parametersCode#代码'];
		return success(['columns'=>$columns,'data' => $list,'id'=>'job_mi_job_params']);
	}
	
	
	
	
	function jobRoutes() {
		$id = $this->get['id'] ?? 0;
		$sql=<<<SQL
select jmp.code as mfgpartCode,step.name as stepName,pro.name as processName,sta.name as stationName
      ,jmp.erp_id as jmp_erp_id,jr.erp_id as route_erp_id
     , IIF(jr2.id IS NULL, 1, 2) AS type
     ,jr.id as route_id,jr2.id as station_route_id
     ,isnull(jr2.sort,jr.sort) as sort
from siyi_job_mfgparts as jmp
inner join siyi_job_routes as jr on jr.mfgpart_id=jmp.id and (jr.pid=0 or jr.pid is null)
left join siyi_job_routes as jr2 on jr2.pid= jr.id
left join siyi_steps as step on step.id=jr.step_id
left join siyi_process as pro on pro.id =jr.process_id
left join siyi_station as sta on sta.id=jr2.station_id
where jmp.job_id=:job_id and jmp.flag_pm='M'
order by jmp.part_level desc,jmp.sort,jmp.id,jr.sort,jr2.sort
SQL;
		$list= $id?select($sql,['job_id'=>$id]):[];
		$columns=['mfgpartCode#部件','stepName#工序','processName#工艺','stationName#工段'];
		return success(['columns'=>$columns,'data' => $list,'id'=>'job_mi_job_routes']);
	}
	
	
	
	function jmpParams(): Response|array {
		$mfgpartId = $this->get['jmp_erp_id'] ?? 0;
		$sql="
select jmp.parameterValue,jmp.parametersId,u.name as unitName,p.name as parametersName,p.code as parametersCode from E_JobMfgPartParams as jmp
inner join S_Parameters as p with (nolock) on p.recId=jmp.parametersId
left join T_unit as u with (nolock)  on u.recId=p.unitId and u.name not in (N'无')
where jmp.mfgpartId=:mfgpartId";
		$list= $mfgpartId?select($sql,['mfgpartId'=>$mfgpartId],db:ErpModel::DB_CONN):[];
		$columns=['parametersName#工程参数','parameterValue#参数值','unitName#单位','parametersCode#代码'];
		return success(['columns'=>$columns,'data' => $list,'id'=>'job_mi_job_params']);
	}
	
	function erpRouteParams(): Response|array {
		$id = $this->get['route_erp_id'] ?? 0;
		$sql="
select jrp.parameterValue,jrp.parametersId,u.name as unitName,p.name as parametersName,p.code as parametersCode from E_JobRouteParams as jrp
inner join S_Parameters as p with (nolock) on p.recId=jrp.parametersId
left join T_unit as u with (nolock)  on u.recId=p.unitId and u.name not in (N'无')
where jrp.jobRoutesId=:id";
		$list= $id?select($sql,['id'=>$id],db:ErpModel::DB_CONN):[];
		$columns=['parametersName#工艺参数','parameterValue#参数值','unitName#单位','parametersCode#代码'];
		return success(['columns'=>$columns,'data' => $list,'id'=>'job_mi_job_params']);
	}
	
	function stationRouteParams(): Response|array {
		$id = $this->get['route_id'] ?? 0;
		$sql= "
select jrp.parameter_value as parameterValue,jrp.parameter_id as parametersId,u.name as unitName,p.name as parametersName,p.code as parametersCode from siyi_job_route_params as jrp
inner join siyi_parameters as p with (nolock) on p.id=jrp.parameter_id
left join siyi_unit as u with (nolock)  on u.id=p.unit_id and u.name not in (N'无')
where jrp.route_id=:id";
		$list= select($sql,['id'=>$id]);
		$columns=['parametersName#工段参数','parameterValue#参数值','unitName#单位','parametersCode#代码'];
		return success(['columns'=>$columns,'data' => $list,'id'=>'job_mi_job_params']);
	}



}
