<?php
declare(strict_types=1);

namespace app\model\old;

class UserAssignment extends OldModel {
	const TABLE_NAME = 'sys_user_assignment';
	const TABLE_TITLE = '用户部门角色';
	
	/**
	 * 获取用户部门列表
	 *
	 * @param int    $uid
	 * @param string $field
	 * @return array
	 */
	static function getUserDeptList(int $uid, string $field = ''): array {
		$fields = 'ua.id,ua.user_id,ua.dept_id,ua.position_id,ua.agent_uid';
		$fields .= ",dept.plant_id,dept.name as dept_name,dept.nickname as dept_nick";
		$fields .= ",position.name as position_name,position.nickname as position_nick" . $field;
		$sql = <<<SQL
select {$fields} from sys_user_assignment as ua
join sys_department as  dept on ua.dept_id = dept.id
join sys_position as position on  position.id = ua.position_id
where ua.user_id=:uid order by position.sort desc
SQL;
		return self::fromQuery($sql, ['uid' => $uid])->toArray();
	}
	
}
