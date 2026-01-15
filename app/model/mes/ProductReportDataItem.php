<?php
declare(strict_types=1);

namespace app\model\mes;

use app\model\base\BaseModel;
use exception\BusinessException;
use support\Db;

class ProductReportDataItem extends BaseModel
{
    const TABLE_NAME = 'siyi_product_report_data_item';
    const TABLE_TITLE = 'MES报表数据明细';
    /**
     * 合格
     */
    const ACC = 'ACC';
    /**
     * 不合格
     */
    const NG = 'NG';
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
        'reportdata_id' => '报表ID',
        'parameter_id' => '参数ID',
        'standard' => '标准值',
        'value' => '参数值',
        'max' => '最大值',
        'min' => '最小值',
        'result' => ['title' => '结果', 'options' => [self::ACC => '合格', self::NG => '不合格']],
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
        'template_parameter_id' => '报表模板参数ID',
        'template_id' => '报表模板ID',
    ];

    /**
     * 下机
     * @param array $post
     * @return bool
     */
    static function createData(array $post): bool
    {
        if ($post['id'] > 0) {
            $reportData = ProductReportData::where('id', $post['id'])->first();
            if ($reportData?->outtime) {
                throw BusinessException::error('此工单已经下机');
            }
            Db::beginTransaction();
            try {
                $result = self::ACC;
                foreach ($post['parameters'] as $item) {
                    $row = [
                        'reportdata_id' => $post['id'],
                        'parameter_id' => $item['parameter_id'],
                        'standard' => $item['standard'],
                        'value' => $item['value'],
                        'template_id' => $reportData['template_id'],
                        'template_parameter_id' => $item['template_parameter_id'],
                        'qc_type' => $item['qc_type'],
                    ];
                    if ($item['qc_type'] === self::TYPE_DL) {
                        $row['max'] = $item['options']['max'] ?? 0;
                        $row['min'] = $item['options']['min'] ?? 0;
                        $row['result'] = $item['value'] >= $row['min'] && $item['value'] <= $row['max'] ? self::ACC : self::NG;
                    }
                    if ($item['qc_type'] === self::TYPE_DX) {
                        $row['result'] = $item['value'] == $item['standard'] ? self::ACC : self::NG;
                    }
                    if (in_array($item['qc_type'], [self::TYPE_DL, self::TYPE_DX])) {
                        $result = ($result === self::ACC && $row['result'] === self::ACC) ? self::ACC : self::NG;
                    }
                    static::create($row);
                }
                $reportData->update(['result' => $result, 'remark' => $post['remark'] ?? '', 'outtime' => date('Y-m-d H:i:s')]);
                Db::commit();
                return true;
            } catch (BusinessException $e) {
                Db::rollBack();
                throw BusinessException::error($e->getMessage());
            }
        }
        throw BusinessException::error('当前上机数据异常');
    }
}
