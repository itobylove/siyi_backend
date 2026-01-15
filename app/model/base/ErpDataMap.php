<?php

namespace app\model\base;

use app\service\Cache;
use exception\BusinessException;
use Respect\Validation\Validator as v;

class ErpDataMap extends BaseModel
{
    const TABLE_NAME = 'siyi_erp_data_map';
    const TABLE_TITLE = 'ERP数据映射';
    const TYPE_REG = 'REG';
    const TYPE_MAP = 'MAP';
    const FIELD_CONFIG = [
        'type' => ['title' => '类型', 'options' => [self::TYPE_REG => '正则', self::TYPE_MAP => '映射']],
        'old_value' => '旧值',
        'new_value' => '新值',
        'uptolerance' => '上公差',
        'downtolerance' => '下公差',
        'rules' => '规则',
        'category' => '分类',
        'ukey' => '唯一标识',
    ];

    static function map(string $key, mixed $value): ?array
    {
        $data = Cache::table(ErpDataMap::TABLE_NAME);
        foreach ($data as $item) {
            if ($key === $item['ukey']) {
                switch ($item['type']) {
                    case self::TYPE_REG:
                        preg_match($item['rules'], $value, $marches);
                        if (isset($marches[0])) {
                            return $marches;
                        }
                        break;
                    case self::TYPE_MAP:
                        if ($item['old_value'] == $value) {
                            return [
                                'value' => $item['new_value'],
                                'uptolerance' => $item['uptolerance'],
                                'downtolerance' => $item['downtolerance'],
                            ];
                        }
                        break;
                }
            }
        }
        return null;
    }

    static function saveUnitMapping(array $post): bool
    {
        v::input($post, [
            'type' => v::notEmpty()->length(1, 64)->setName('类型'),
            'value' => v::notEmpty()->length(1, 64)->setName('值'),
            'standard' => v::notEmpty()->length(1, 64)->setName('标准值'),
            'unit_id' => v::notEmpty()->length(1, 64)->setName('单位ID'),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }


    static function deleteUnitMapping(array $post): bool
    {
        try {
            $unitMapping = self::findMany($post['ids']);
            if ($unitMapping->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }
}