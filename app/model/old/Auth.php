<?php
declare(strict_types=1);

namespace app\model\old;

class Auth extends OldModel {
	const TABLE_NAME = 'auth_assignment';
	const TABLE_TITLE = '用户权限';
	
	const  itemTable = 'auth_item';
	const itemChildTable = 'auth_item_child';
	
	const ITEM_TYPE_ROLE = 1;
	const ITEM_TYPE_PERMISSION = 2;
	
	
	/**
	 * 获取用户导航权限
	 * @param int $userId
	 * @return array
	 */
	public static function getNavPermissions(int $userId): array {
		$list= self::getPermissionsByUser($userId);
		$names= array_unique(array_column($list, 'name'));
		$permissions=[];
		foreach ($names as $name) {
			if(str_starts_with($name, 'nav_') || in_array(substr($name, -3), ['-hb', '-sz', '-zh', '-on'])) {
				$permissions[] = $name; //权限过滤，仅限显示导航，和数据权限
			}
		}
		return $permissions;
	}
	
	/**
	 * 获取用户指定的权限
	 *
	 * @param $roleName
	 * @param $userId
	 * @return array|null
	 */
	public static function getAssignment($roleName, $userId): ?array {
		if(empty($userId) || empty($roleName)) return null;
		return self::where(['user_id' => $userId, 'item_name' => $roleName])->first()?->toArray();
	}
	
	/**
	 * 获取用户权限
	 *
	 * @param int  $userId
	 * @return array []
	 */
	public static function getPermissionsByUser(int $userId): array {
		$directPermission = self::getDirectPermissionsByUser($userId);
		$inheritedPermission = self::getInheritedPermissionsByUser($userId);
		return array_merge($directPermission, $inheritedPermission);
	}
	
	/**
	 * 获取用户直接权限
	 *
	 * @param int $userId
	 * @return array
	 */
	public static function getDirectPermissionsByUser(int $userId): array {
		$sql = " SELECT b.* FROM auth_assignment AS a JOIN auth_item AS b ON a.item_name = b.name WHERE a.user_id = :uid AND b.type = :type ";
		return self::fromQuery($sql, [':uid' => $userId, ':type' => self::ITEM_TYPE_PERMISSION])->toArray();
	}
	
	
	/**
	 * 获取用户继承权限
	 *
	 * @param int $userId
	 * @return array
	 */
	protected static function getInheritedPermissionsByUser(int $userId): array {
		// 1. 获取用户直接分配的角色
		$userRoles = self::fromQuery("SELECT item_name FROM auth_assignment WHERE user_id = :uid", ['uid' => $userId])->toArray();
		$roles = array_column($userRoles, 'item_name');
		if(empty($roles)) {
			return [];
		}
		
		// 2. 获取所有角色继承关系
		$childrenRows = self::fromQuery("SELECT parent, child FROM auth_item_child")->toArray();
		$childrenList = [];
		foreach ($childrenRows as $row) {
			$childrenList[$row['parent']][] = $row['child'];
		}
		
		// 3. 递归计算用户继承的所有权限/角色
		$result = [];
		foreach ($roles as $roleName) {
			self::getChildrenRecursive($roleName, $childrenList, $result);
		}
		if(empty($result)) {
			return [];
		}
		// 4. 获取权限信息
		$names = array_keys($result); // 取所有角色/权限名
		$placeholders = implode(',', array_fill(0, count($names), '?'));
		$sql = "SELECT * FROM auth_item WHERE type = ? AND name IN ($placeholders)";
		return self::fromQuery($sql, array_merge([self::ITEM_TYPE_PERMISSION], $names))->toArray();
	}
	
	/**
	 * 递归获取子角色/权限
	 *
	 * @param string $roleName     当前角色名
	 * @param array  $childrenList 父子关系数组
	 * @param array  $result       递归结果
	 */
	protected static function getChildrenRecursive(string $roleName, array $childrenList, array &$result): void {
		if(isset($result[$roleName])) {
			return;
		}
		$result[$roleName] = true;
		if(isset($childrenList[$roleName])) {
			foreach ($childrenList[$roleName] as $child) {
				self::getChildrenRecursive($child, $childrenList, $result);
			}
		}
	}

    static function getPadSelectOptions():array{
        $sql = <<<SQL
            select uu.id , uu.nickname as name  from auth_assignment aa join user uu on aa.user_id = uu.id where item_name = :item_name
        SQL;
        return self::fromQuery($sql,[':item_name' => 'pad-zh'])->toArray();
    }
	
	
}
