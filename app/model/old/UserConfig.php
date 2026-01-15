<?php
declare(strict_types=1);

namespace app\model\old;

use helper\Helper;

class UserConfig extends OldModel {
	const TABLE_NAME ='user_config';
	const TABLE_TITLE = '用户配置';
	
	/**
	 * 数据类型是字符串
	 */
	const DATA_TYPE_STRING=0;
	
	/**
	 * 数据类型是数组
	 */
	const DATA_TYPE_ARRAY=1;
	
	/**
	 * 数据类型是对象
	 */
	const DATA_TYPE_OBJECT=2;
	
	/**
	 * 获取用户表配置
	 * @param string|null $tableId
	 * @param int|null    $userId
	 * @return array
	 */
	static function getUserTableConfig(string $tableId = null, int $userId = null): array {
		if(empty($tableId) or empty($userId)) {
			return [];
		}
		return [
			'table'      => self::getConfig(['uid' => $userId, 'name' => $tableId]) ?: ['_k' => $tableId],
			'encryption' => self::getConfig(['uid' => $userId, 'name' => $tableId . '_enc']) ?: [],
		];
	}
	

	static function getConfig($where,$type=null) {
		if(empty($where['id']) && (empty($where['name']) or !isset($where['uid']))){
			return null;
		}
		$type=is_numeric($type)?$type:(isset($where['type']) && is_numeric($where['type'])?$where['type']:null);
		unset($where['data'],$where['type']);
		$config= self::where($where)->select(['group','name','data','type'])->get();
		return self::_formatData($config,$type);
	}
	
	static function getConfigList(array $where): array {
		if (!isset($where['uid'])) {
			return [];
		}
		unset($where['data'],$where['type']);
		$list = self::where($where)->select(['group','name','data','type'])->get()?->toArray();
		$result = [];
		foreach ($list as $config) {
			$config['data']=self::_formatData($config);
			if (is_null($config['group'])) {
				$result[$config['name']] = $config['data'];
			}
			$result[$config['group']][$config['name']] = $config['data'];
		}
		return $result;
	}
	
/*	function saveConfig(array $data): bool|int|string {
		if(!isset($data['uid'])){
			$this->setError('用户不能为空');
			return false;
		}
		if(empty($data['name'])){
			$this->setError('配置名称不能为空');
			return false;
		}
		if(!isset($data['data'])){
			$this->setError('配置值不能为空');
			return false;
		}
		if(!isset($data['type'])){
			$data['type']=is_array($data['data'])?(array_is_list($data['data'])?1:2):0;
		}
		$config=self::where(Arr::pick($data,'uid,name,group'))->select('id')->first();
		$config || $data['status']=$data['status']??1; //新增时默认状态为1
		is_array($data['data']) && $data['data']=Helper::json_encode($data['data']);
		return $config?self::update($config->id,$data):self::insert($data);
	}*/
	
	private static function _formatData($config,$type=null) {
		$type=is_numeric($type)?$type:(isset($config['type']) && is_numeric($config['type'])?$config['type']:null);
		$type=intval($type);
		$data=$config['data']??null;
		if(in_array($type,[self::DATA_TYPE_ARRAY,self::DATA_TYPE_OBJECT])){
			$data=Helper::json_decode($data);
		}
		return match ($type){
			self::DATA_TYPE_STRING=>Helper::isEmpty($data,false)?'':$data,
			self::DATA_TYPE_ARRAY=>Helper::isEmpty($data,false)?[]:$data,
			self::DATA_TYPE_OBJECT=>Helper::isEmpty($data,false)?['_t'=>time()]:$data,
			default=>$data
		};
	}
	
}
