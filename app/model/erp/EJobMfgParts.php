<?php

namespace app\model\erp;

class EJobMfgParts extends ErpModel {
	const TABLE_NAME = 'E_JobMfgParts';
	const TABLE_TITLE = '生产部件';
	const ATTR_TITLE = [
		'mfgPartCode' => '部件编号',
		'mfgPartName' => '部件名称',
		'flagPM'      => '标识',
		'seq'         => '序号',
	];
	
	static function getAttrTitle(): array {
		return self::ATTR_TITLE;
	}
}
