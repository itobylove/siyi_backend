<?php

namespace app\model\base;

use app\service\Cache;

class ParameterRules extends BaseModel {
	const TABLE_NAME ='siyi_parameter_rules';
	const TABLE_TITLE = '参数';
	
	/**
	 * 参数类型 - 固定值
	 */
	const TYPE_VALUE = 'value';
	
	/**
	 * 参数类型 - ERP-型号属性
	 */
	const TYPE_ERP_JOB = 'erpJob';
	
	/**
	 * 参数类型 - ERP-部件属性
	 */
	const TYPE_ERP_MFG = 'erpMfg';
	
	/**
	 * 参数类型 - ERP-市场参数
	 */
	const TYPE_ERP_JOB_PARAMS = 'erpJobParams';
	
	/**
	 * 参数类型 - ERP-部件参数
	 */
	const TYPE_ERP_MFG_PARAMS = 'erpMfgParams';
	
	/**
	 * 参数类型 - ERP-工艺参数
	 */
	const TYPE_ERP_ROUTE_PARAMS = 'erpRouteParams';
	
	/**
	 * 参数类型 - 自定义函数
	 */
	const TYPE_FUNCTION = 'function';
	
	/**
	 * 参数类型 - ERP-参数列表
	 */
	const TYPE_ERP_PARAMS_LIST = [
		self::TYPE_ERP_JOB_PARAMS,
		self::TYPE_ERP_MFG_PARAMS,
		self::TYPE_ERP_ROUTE_PARAMS,
	];
	
	/**
	 * 参数类型 - ERP属性
	 */
	const TYPE_ERP_ATTR_LIST=[
		self::TYPE_ERP_JOB,
		self::TYPE_ERP_MFG,
	];
	
	/**
	 * 参数类型 - 混合参数
	 */
	const TYPE_MIXED = 'mixed';
	
	const FIELD_CONFIG = [
		'plant_id' => '工厂',
		'code'     => '编码',
		'name'     => '名称',
		'parameter_id' => '参数ID',
		'tag_list' => ['title' => '标签', 'options' => ['cost' => '成本']],
		'type'   => ['title' => '类型',  'options' => [
			self::TYPE_ERP_JOB          => 'ERP-型号属性',
			self::TYPE_ERP_MFG          => 'ERP-部件属性',
			self::TYPE_ERP_JOB_PARAMS   => 'ERP-市场参数',
			self::TYPE_ERP_MFG_PARAMS   => 'ERP-部件参数',
			self::TYPE_ERP_ROUTE_PARAMS => 'ERP-工艺参数',
			self::TYPE_VALUE            => '固定值',
			self::TYPE_FUNCTION         => '自定义函数',
			self::TYPE_MIXED            => '自定义公式',
		]],
		'erp_attr_name'    =>'规则',
		'erp_process_id'   =>  'ERP工艺ID',
		'erp_parameter_id' =>  'ERP参数ID',
		'rules'      => '规则',
		'description'   => '描述',
		'images' => '图片',
	];
	protected $casts = [
		'rules'    => 'array',
		'tag_list' => 'array',
		'images'   => 'array',
	];
	
	/**
	 * 生成编码
	 * @param $data
	 * @return string
	 */
	static function buildCode($data): string {
		$items = [$data['type'] ?? '',$data['parameter_id'] ?? '', $data['erp_attr_name'] ?? '', $data['erp_parameter_id'] ?? '', $data['erp_process_id'] ?? ''];
		return empty($data['code']) ? implode('_', array_filter($items)) : $data['code'];
	}
	
	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
		return Cache::table(self::TABLE_NAME,['id', 'name', 'type', 'id'=>'value', 'name'=>'label'], $keyBy, $cacheTime);
	}
	
	/**
	 * 清除缓存
	 * @return void
	 */
	public static function clearCache(): void {
		self::getSelectOptions(null,-1);
	}
	
}
