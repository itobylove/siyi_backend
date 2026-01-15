<?php
declare(strict_types=1);

namespace app\model\mes;

use app\model\base\BaseModel;
use app\service\Cache;
use exception\BusinessException;
use Respect\Validation\Validator as v;

class ReportTemplateParameter extends BaseModel
{
    const TABLE_NAME = 'siyi_report_template_parameter';
    const TABLE_TITLE = 'MES报表模板参数关系表';
    /**
     * 记录
     */
    const TYPE_JL = 'JL';
    /**
     * 定量
     */
    const TYPE_DL = 'DL';
    /**
     * 定性
     */
    const TYPE_DX = 'DX';
    /**
     * 不良
     */
    const TYPE_BL = 'BL';
    /**
     * 报废
     */
    const TYPE_BF = 'BF';

    const FIELD_CONFIG = [
        'template_id' => '模板ID',
        'parameter_id' => '参数ID',
        'number' => '录入个数',
        'uptolerance' => '上公差',
        'downtolerance' => '下公差',
        'uptoleranceunit_id' => '上公差单位',
        'downtoleranceunit_id' => '下公差单位',
        'input_options' => '前端控件配置项',
        'erp_parameter_id'=>'参数与ERP的关联取值',
        'default_value' =>  '默认值获取',
        'qc_type' => [
            'title' => '类型',
            'options' => [
                self::TYPE_JL => '记录',
                self::TYPE_DL => '定量',
                self::TYPE_DX => '定性',
                self::TYPE_BL => '不良',
                self::TYPE_BF => '报废',
            ],
            'remark' => "记录普通记录/下拉框,无限制；\n定量为类似尺寸有上下限的类型；\n定性为是/否，有/无,可以定义限制或无限制；\n不良项填写数字,可以定义限制或无限制;"
        ],
        'erpdatamap_key' => 'ERP数据映射',
        'standard_value' => '标准值',
        'where' => '条件',
    ];

    static function saveTemplateParameter(array $post): bool
    {
        v::input($post, [
            'template_id' => v::notEmpty()->intType()->setName('模板'),
            'parameter_id' => v::notEmpty()->intType()->setName('参数'),
        ]);
        try {
            self::updateOrCreate(['id' => $post['id'] ?? null], $post);
            return true;
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
    }


    static function deleteTemplateParameter(array $post): bool
    {
        try {
            $templateParameter = self::findMany($post['ids']);
            if ($templateParameter->count() != count($post['ids'])) {
                throw new BusinessException('操作的数据存在缺失，请刷新重试！');
            }
            self::destroy($post['ids']);
        } catch (\Exception $e) {
            throw BusinessException::error($e->getMessage());
        }
        return true;
    }

    static function getSelectOptions(?string $keyBy = null, int $cacheTime = 600): array
    {
        return Cache::table(table: self::TABLE_NAME, fields: ['id', 'name', 'id' => 'value', 'name' => 'label'], keyBy: $keyBy, cacheTime: $cacheTime);
    }


}
