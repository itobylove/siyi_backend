<?php
declare(strict_types=1);

namespace app\controller\cost;

use app\controller\base\Controller;
use app\model\base\BaseModel;
use app\model\cost\Boom;
use app\model\cost\Item;
use Respect\Validation\Validator as v;
use support\Response;

/**
 * 标准成本 - 成本项
 */
class ItemController extends Controller
{

    /** @var Item */
    protected BaseModel $model;

    const NO_AUTH = ['init'];


    protected function __init(): void
    {
        $this->model = new Item();
    }

    public function init(): Response
    {
        $columns = [["field" => "type_text", "title" => "类型", 'mergeCell' => true,], 'name#名称', 'status_text#状态', 'sort#排序#h', 'created_time#创建时间', 'created_uid_text#创建人#h', 'updated_time#更新时间', 'updated_uid_text#更新人#h', 'id#ID'];
        $option = Item::getFieldOptions(['type', 'status']) + [
                'boom_id' => array_column(Boom::getSelectOptions(), null, 'id'),
            ];
        return $this->_showTable($columns, $option);
    }

    /**
     * 列表
     * @return Response
     */
    function list(): Response
    {
        $list = $this->model->all()->toArray();
        return $this->_showList($this->model::listFormat($list));
    }

    /**
     * 保存
     * @return Response
     */
    function save(): Response
    {
        $data = $this->post->only(['id', 'plant_id', 'type', 'name', 'status', 'boom_id', 'sort'])->toArray();
        v::input($data, [
            'plant_id' => v::Number()->length(1)->setName('工厂'),
            'type' => v::length(2, 64)->setName('类型'),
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
