<?php

namespace app\model\erp;

class SJob extends ErpModel {
	const TABLE_NAME = 'S_Job';
	const TABLE_TITLE = '生产型号';
	
	const FIELD_CONFIG =[
		'type'=>['title'=>'类型','type'=>'options','options'=>['Sample' => '样板', 'Batch' => '批量', 'Other' => '其它', 'Merger' => '合拼', 'Mgsuit' => '套版', 'Subsuit' => '套版子板']],
		'status'=>['title'=>'状态','type'=>'options','options'=>['Valid' => '通过', 'Active' => '活动']],
		'approveStatus'=>['title'=>'状态','type'=>'options','options'=>['Pending' => '制作中', 'Submit' => '已提交', 'Waiting' => '审批中', 'Approved' => '审批通过', 'Rejected' => '拒绝']],
	];
	
	
	const ATTR_TITLE = [
		'partName'=>'客户型号',
		'custMatCode'=>'客户物料编码',
		'buildMode'=>'叠构方式',
		'createDate'=>'建档时间',
		'submitDate'=>'提交时间',
		'lastModifyDate'=>'更新时间',
		'comment'=>'市场备注',
		'camInstruct'=>'工程备注',
		'sheetNotes'=>'开料备注',
		'panelANotes'=>'PNLA备注',
		'panelBNotes'=>'PNLB备注',
		'stackupNotes'=>'BOM备注',
		'DELIVERY_X'=>'交货形式X',
		'DELIVERY_y'=>'交货形式y',
		'sheetLen'=>'SHEET长',
		'sheetWid'=>'SHEET宽',
		'PARTLENGTH'=>'SET长',
		'PARTWID'=>'SET宽',
		'PNLOFSHEET'=>'拼版A开料方式',
		'PNLOFSHEET_B'=>'拼版B开料方式',
		'PANELLEN'=>'PNLA长',
		'PANELWID'=>'PNLA宽',
		'PANELLEN_B'=>'PNLB长',
		'PANELWID_B'=>'PNLB宽',
	];
	
	static function getAttrTitle(): array {
		return self::ATTR_TITLE;
	}

}
