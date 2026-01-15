<?php
declare(strict_types=1);
namespace app\model\base;

use app\service\Cache;
use exception\BusinessException;
use Respect\Validation\Validator as v;

class Employee extends BaseModel
{
    const TABLE_NAME = 'siyi_employee';
    const TABLE_TITLE = '员工表';
    const FIELD_CONFIG = [
        'code' => '工号',
        'name' => '名称',
        'erp_businessman_id' => 'ERP雇员ID',
    ];
    protected $appends = ['status_text'];
    public function getStatusTextAttribute():string{
        return $this->attributes['status'] ? '有效' : '无效';
    }
    const STATUS_PENDING = 0;//有效
    const STATUS_ACTIVE = 1;//有效

	public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array {
        $sql = "select id, code, name,concat(name,' (',code,' )') as label,id as value from " . self::TABLE_NAME . " where status=1 order by sort";
        return Cache::select($sql, keyBy: $keyBy, cacheTime: $cacheTime);
	}

    static function saveEmployee(array $post): bool
    {
        v::input($post, [
            'code' => v::notEmpty()->length(1, 64)->setName('工号'),
            'name' => v::notEmpty()->length(1, 64)->setName('姓名'),
            'erp_businessman_id' => v::optional(v::IntType()->setName('ERP雇员ID')),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }

    static function deleteEmployee(array $post):bool
    {
        try {
            $employee = self::findMany($post['ids']);
            if ($employee->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }
    public static function getEmployeeLists(array $where,mixed $fields,array $page,string $sortBy,string $sortDirection):array
    {
        $query = self::where($where)
            -> orderBy($sortBy,$sortDirection)// 然后按照姓名升序排序
            -> paginateData($page);
        return $query -> get($fields) -> toArray();
    }



}
