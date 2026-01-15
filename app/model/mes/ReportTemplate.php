<?php
declare(strict_types=1);

namespace app\model\mes;

use app\model\base\BaseModel;
use app\service\Cache;
use exception\BusinessException;
use Respect\Validation\Validator as v;


class ReportTemplate extends BaseModel
{
    const TABLE_NAME = 'siyi_report_template';
    const TABLE_TITLE = 'MES报表模板表';
    const TYPE_SC = 'SC';
    const TYPE_FA = 'FA';
    const TYPE_IPQC = 'IPQC';
    const FIELD_CONFIG = [
        'code' => '编码',
        'name' => '名称',
        'type' => ['title' => '模板类型', 'options' => [self::TYPE_SC => '生产', self::TYPE_FA => '首件', self::TYPE_IPQC => '抽检']],
    ];

    static function saveTemplate(array $post): bool
    {
        v::input($post, [
            'code' => v::notEmpty()->length(1, 64)->setName('模板编码'),
            'name' => v::notEmpty()->length(1, 64)->setName('模板名称'),
            'type' => v::notEmpty()->length(1, 64)->setName('模板类型'),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }


    static function deleteTemplate(array $post): bool
    {
        try {
            $template = self::findMany($post['ids']);
            if ($template->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }

    public static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array
    {
        return Cache::table(self::TABLE_NAME,['id', 'name', 'id' => 'value', 'name' => 'label'], $keyBy, $cacheTime);
    }


}
