<?php

namespace app\model\erp;

use Illuminate\Database\Eloquent\Builder;

class EJobRouteParams extends ErpModel {
	const TABLE_NAME = 'E_JobRouteParams';
	const TABLE_TITLE = '工艺参数';
	
	
	function scopeJoinRouter(Builder $query, string $alias = 'b'): Builder {
		$tableAliasA = self::getTableAlias($query);
		return $query->join(EJobRoutes::getFullTableName($alias), $alias . '.recId', '=', $tableAliasA . '.jobRoutesId');
	}
}
