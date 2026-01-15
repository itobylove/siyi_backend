<?php
declare(strict_types=1);

namespace app\controller\cost;

use app\controller\base\Controller;
use app\model\base\BaseModel;
use app\model\cost\Boom;
use app\service\Erp;
use Respect\Validation\Validator as v;
use support\Response;

/**
 * 标准成本 - BOOM物料
 */
class BoomController extends Controller
{

    /** @var Boom */
    protected BaseModel $model;

    const NO_AUTH = ['init'];


    function __init(): void
    {
        $this->model = new Boom();
    }

    public function init(): Response
    {
        $columns = ['name#名称', 'erp_type_text#erp物料类型', 'code#代码#h', 'status_text#状态', 'sort#排序#h', 'created_time#创建时间', 'created_uid_text#创建人#h', 'updated_time#更新时间', 'updated_uid_text#更新人#h', 'id#ID'];
        $option = Boom::getFieldOptions(['status']) + [
                'erp_type' => array_column(Erp::getMaterialType(), 'matTypeName', 'matTypeCode'),
            ];
        return $this->_showTable($columns, $option);
    }

    /**
     * 列表
     * @return Response
     */
    function list(): Response
    {
//		Boom::downloadFromErp();
        $list = $this->model->all()->toArray();
        $options = Boom::getFieldOptions(['status']) + [
                'erp_type' => array_column(Erp::getMaterialType(), 'matTypeName', 'matTypeCode'),
            ];
        return $this->_showList($this->model::listFormat($list, $options));
    }

    /**
     * 保存
     * @return Response
     */
    function save(): Response
    {
        $data = $this->post->only(['id', 'plant_id', 'code', 'name', 'erp_type', 'status', 'sort'])->toArray();
        if (empty($data['id']) && empty($data['code'])) {
            $data['code'] = uniqid();
        }
        v::input($data, [
            'plant_id' => v::Number()->length(1)->setName('工厂'),
            'code' => v::length(2, 64)->setName('类型'),
            'name' => v::length(2, 64)->setName('名称')
        ]);
        $res = $this->model->updateOrCreate(['id' => $data['id'] ?? null], $data);
        return $res ? success([], '保存成功') : error('保存失败');
    }

    /**
     * 删除
     * @return Response
     */
    function delete(): Response
    {
        $id = $this->post['id'] ?? [];
        v::arrayType()->each(v::intVal()->min(1))->setName('ID')->assert($id);
        $res = $this->model->destroy($id);
        return $res ? success($res, '删除成功') : error('删除失败');
    }

}
