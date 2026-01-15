<?php

namespace app\model\base;

class Plant extends BaseModel {
	const TABLE_NAME = 'sys_plant';
	const TABLE_TITLE = '工厂';
	const FIELD_CONFIG = [
		'code'       => '代码',
		'name'       => '名称',
		'title'       => '全称',
	];
}
