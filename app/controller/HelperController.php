<?php
declare(strict_types=1);

namespace app\controller;

use helper\Sql;
use support\Response;
use app\controller\base\Controller;

class HelperController extends Controller {
	
	/**
	 * 表结构
	 * @return Response
	 */
	function dictionary(): Response {
		$data = [];
		$classList = Sql::getClassInNamespace();
		foreach ($classList as $className) {
			try {
				$class = new \ReflectionClass($className); // 通过反射获取表名
				$tableName = $class->getConstant('TABLE_NAME');
			} catch (\ReflectionException $e) {
				$this->error($e->getMessage());
			}
			if(empty($tableName)) {
				continue;
			}
			$data[] = array_filter(Sql::getTableStructure($tableName, $className), fn($item) => is_array($item));
		}
		return success($data);
	}
}
