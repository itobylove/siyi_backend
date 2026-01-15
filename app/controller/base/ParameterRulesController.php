<?php
declare(strict_types=1);

namespace app\controller\base;

use helper\Arr;
use app\model\erp\TProcess;
use app\model\base\BaseModel;
use app\model\base\Parameters;
use app\model\base\ParameterRules;
use app\model\erp\EJobMfgParts;
use app\model\erp\SJob;
use app\service\Erp;
use Respect\Validation\Validator as v;
use support\Response;

/**
 * 参数规则 - 参数
 */
class ParameterRulesController extends Controller
{

    /** @var ParameterRules */
    protected BaseModel $model;

    const NO_AUTH = ['init'];


    protected function __init(): void
    {
        $this->model = new ParameterRules();
    }

    public function init(): Response
    {
        $columns = [["field" => "type_text", "title" => "类型", 'mergeCell' => true,],
            'name#名称', 'code#编码#h', 'parameter_id_text#参数','erp_process_id_text#工序', 'erp_parameter_id_text#ERP参数', 'erp_attr_name_text#ERP属性名称',
                    'status_text#状态', 'sort#排序#h', 'created_time#创建时间', 'created_uid_text#创建人#h', 'updated_time#更新时间', 'updated_uid_text#更新人#h', 'id#ID'];
        $option = ParameterRules::getFieldOptions(['type', 'status','tag_list']) + [
//                'parameter_id' => [['label'=>'(从ERP导入)','category'=>'自动导入','value'=>0]]+Parameters::getSelectOptions(),
                'parameter_id' => Parameters::getSelectOptions(),
                'erp_process_id' => TProcess::getSelectOptions(),
                ParameterRules::TYPE_ERP_JOB          => SJob::getAttrTitle(),
                ParameterRules::TYPE_ERP_MFG          => EJobMfgParts::getAttrTitle(),
                ParameterRules::TYPE_ERP_JOB_PARAMS   => Erp::getJobParamsList(),
                ParameterRules::TYPE_ERP_MFG_PARAMS   => Erp::getJobMfgPartParamsList(),
                ParameterRules::TYPE_ERP_ROUTE_PARAMS => Erp::getJobRouteParamsList(),
            ];
		$data=['parameter_types'=>ParameterRules::TYPE_ERP_PARAMS_LIST,'attr_types'=>ParameterRules::TYPE_ERP_ATTR_LIST];
        return $this->_showTable($columns, $option,ParameterRules::TABLE_NAME,$data);
    }

    /**
     * 列表
     * @return Response
     */
    function list(): Response
    {
        $list = $this->model->all()->toArray();
	    $option = ParameterRules::getFieldOptions(['type', 'status','tag_list']) + [
			    'parameter_id' => array_column(Parameters::getSelectOptions(), 'label', 'value'),
			    'erp_process_id' => array_column(TProcess::getSelectOptions(),'label','value'),
			    'erp_attr_name'=>SJob::getAttrTitle() + array_column(EJobMfgParts::getAttrTitle(),'label','value'),
			    'erp_parameter_id'=>array_column(Erp::getJobParamsList(),'label','value')
				    +array_column(Erp::getJobMfgPartParamsList(),'label','value')
				    +array_column(Erp::getJobRouteParamsList(),'label','value'),
		    ];
        return $this->_showList($this->model::listFormat($list,$option));
    }

    /**
     * 保存
     * @return Response
     */
    function save(): Response
    {
        $data = $this->post->toArray();
		$data['code']= $this->model::buildCode($data);
	    $rules = [
		    'plant_id' => v::Number()->length(1)->setName('工厂'),
		    'type'     => v::length(2, 64)->setName('类型'),
		    'name'     => v::length(2, 64)->setName('名称'),
//		    'code'     => v::length(2, 64)->setName('编码')
	    ];
		if(in_array($data['type'],$this->model::TYPE_ERP_PARAMS_LIST)){
			$rules['parameter_id']=v::intVal()->min(1)->setName('参数');
			$rules['erp_parameter_id']=v::intVal()->min(1)->setName('工序');
			if($data['type'] === ParameterRules::TYPE_ERP_ROUTE_PARAMS) {
				$rules['erp_process_id']=v::intVal()->min(1)->setName('工序');
			}
			if(empty($data['parameter_id']) && !empty($data['erp_parameter_id'])){
				$data['parameter_id'] = Parameters::importFromErp($data['erp_parameter_id'])?->id;
			}
		}elseif(in_array($data['type'],$this->model::TYPE_ERP_ATTR_LIST)){
			$rules['erp_attr_name']=v::length(1, 64)->setName('ERP属性名称');
		}
        v::input($data, $rules);
        $res = $this->model->updateOrCreate(['id' => $data['id'] ?? null], $data);
		$this->model::clearCache();
        return $res ? success([], '保存成功') : error('保存失败');
    }

    /**
     * 删除
     * @return Response
     */
    function delete(): Response
    {
        $id = $this->post['id'] ?? [];
        v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($id);
        $res = $this->model->destroy($id);
        return $res ? success($res, '删除成功') : error('删除失败');
    }
	
	/**
	 * 批量设置属性
	 * @return Response|array
	 */
	function set(): Response|array {
		$ids = $this->post['ids'] ?? [];
		$data = $this->post['data'] ?? [];
		$data = Arr::pick($data, ['tag_list','status'],'unset'); // 允许修改的字段
		if(empty($data) || empty($ids)) {
			return error('请选择要修改的数据');
		}
		$res = ParameterRules::whereIn('id', $ids)->update($data);
		ParameterRules::clearCache();
		return success(['count' => $res], '设置成功' . $res . '个');
	}
	
	
}
