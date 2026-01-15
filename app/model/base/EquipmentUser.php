<?php
declare(strict_types=1);
namespace app\model\base;
use exception\BusinessException;
use Respect\Validation\Validator as v;
use support\Db;

class EquipmentUser extends BaseModel
{
    const TABLE_NAME = 'siyi_equipment_user';
    const TABLE_TITLE = '设备-用户关联表';
    const FIELD_CONFIG = [
        'equipment_id' => '设备ID',
        'user_id' => '用户ID',
    ];

    static function saveUser(array $post): bool
    {
        $equipment_id = $post['equipment_id'] ?? null;
        $status = $post['status'] ?? null;
        $user_ids = $post['user_id'] ?? null;
        $remark = $post['remark'] ?? null;
        v::intVal()->min(1)->setName('设备')->assert($equipment_id);
        v::arrayType()->each(v::intVal()->min(1))->setName('用户')->assert($user_ids);
        v::intVal()->setName('状态')->assert($status);
        return Db::transaction(function () use ($equipment_id, $user_ids, $status, $remark) {
            self::where('equipment_id', $equipment_id)->whereIn('user_id', $user_ids)->select('id')->get()->each->delete();
            foreach ($user_ids as $user_id) {
                self::create(['user_id' => $user_id, 'equipment_id' => $equipment_id, 'status' => $status,'remark' => $remark]);
            }
            return true;
        });
    }


    static function deleteUser(array $post): bool
    {
        try {
            $user = self::findMany($post['ids']);
            if ($user->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }
}
