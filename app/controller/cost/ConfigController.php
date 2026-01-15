<?php
declare(strict_types=1);

namespace app\controller\cost;

use app\model\erp\TProcess;
use app\controller\base\Controller;
use app\model\base\BaseModel;
use app\model\base\Process;
use app\model\base\Steps;
use app\model\cost\Boom;
use app\model\cost\Config;
use app\model\cost\Item;
use app\service\Erp;
use Respect\Validation\Validator as v;
use support\Response;

/**
 * 标准成本 - 配置
 */
class ConfigController extends Controller
{


    /** @var Config */
    protected BaseModel $model;
    const NO_AUTH = ['init'];


    protected function __init(): void
    {
        $this->model = new Config();
    }

    public function init(): Response
    {
        $columns = ['type_text#配置类型', 'status_text#状态', 'sort#排序#h', 'created_time#创建时间', 'created_uid_text#创建人#h', 'updated_time#更新时间', 'updated_uid_text#更新人#h', 'id#ID'];
        $option = Config::getFieldOptions(['type', 'status']) + [
                'item_type' => Item::getFieldOptions('type'),
                'item_id' => array_column(Item::getSelectOptions(), null, 'id'),
                'boom_id' => array_column(Boom::getSelectOptions(), null, 'id'),
                'process_id' => array_column(Process::getSelectOptions(), 'name', 'id'),
                'step_id' => array_column(Steps::getSelectOptions(), 'name', 'id'),
                'process_code' => array_column(TProcess::getSelectOptions(), 'name', 'code'),
            ];
        return $this->_showTable($columns, $option);
    }

    /**
     * 列表
     * @return Response
     */
    public function list(): Response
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
        $data = $this->post->only(['id', 'plant_id', 'type', 'item_id', 'process_id', 'step_id', 'boom_id', 'parameters', 'config', 'status', 'sort'])->toArray();
        v::input($data, [
            'plant_id' => v::Number()->length(1)->setName('工厂'),
            'item_id' => v::intVal()->min(1)->setName('成本项'),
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
