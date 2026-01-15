<?php
declare(strict_types=1);

namespace app\model\erp;




class TUser extends ErpModel {
	
	const TABLE_TITLE = 'ERP用户表';
	const TABLE_NAME = 't_user';
	
	const FIELD_CONFIG = [
		'loginName' => '用户名',
	];
	
}
