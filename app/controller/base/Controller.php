<?php
declare(strict_types=1);

namespace app\controller\base;

use app\model\base\BaseModel;
use app\model\old\UserConfig;
use exception\BusinessException;
use Illuminate\Support\Collection;
use support\Request;
use support\Response;

class Controller
{
    /**
     * 不需要记录日志的操作
     */
    const NO_LOG = [];
    /**
     * 不需要登录的操作
     */
    const NO_LOGIN = [];
    /**
     * 不需要权限的操作
     */
    const NO_AUTH = [];
    /**
     * 模型
     */
    protected BaseModel $model;
    /**
     * GET 参数
     */
    protected Collection $get;
    /**
     * POST 参数
     * @var Collection
     */
    protected Collection $post;

    function __construct()
    {
        $this->__init();
        $this->get = collect(request()->get());
        $this->post = collect(request()->post());
    }

    /**
     * 初始化方法 （在构造方法中调用）
     * @return void
     */
    protected function __init(): void {}

    /**
     * 返回列表
     * @param array $list 列表数据
     * @param ?int $page 页码
     * @param array $result 返回结果
     * @return Response
     */
    protected function _showList(array $list = [], int $page = null, array $result = []): Response
    {
        return success(array_merge(['list' => $list, 'page' => $page], $result));
    }

    /**
     * 显示表格
     * @param array $columns 列配置
     * @param array $option 选项配置
     * @param string|null $tableId 表格ID
     * @param array $result 返回结果
     * @return Response
     */
    protected function _showTable(array $columns = [], array $option = [], string $tableId = null, array $result = []): Response
    {
        if (empty($tableId)) {
            $tableId = empty($this->model::TABLE_NAME) ? static::class : $this->model::TABLE_NAME;
        }
        $result = array_replace_recursive([
            'columns' => $columns,
            'option' => $option,
            'table' => [
                'id' => $tableId,
                'columnSplit' => '#',
                'userConfig' => UserConfig::getUserTableConfig($tableId, request()->user?->old_uid ?? 0)
            ]
        ], $result);
        foreach ($result['columns'] as &$column) {
            if (!is_string($column)) {
                continue; // 非字符串，不处理原样返回
            }
            $split = explode($result['table']['columnSplit'], $column);
            if (isset($split[1])) {
                $split[1] = trans($split[1]);//语言包翻译
            }
            $column = implode($result['table']['columnSplit'], $split);
        }
        return success($result);
    }

    /**
     * 快速返回错误响应
     * @param ...$args
     * @return void
     */
    protected function error(...$args): void
    {
        throw BusinessException::error(...$args);
    }

    /**
     * 获取登录用户ID
     * @return int
     */
    public function getUid(): int
    {
        $userInfo = \request() -> user; //当前登录用户
        return !empty($userInfo) ? (int)$userInfo -> old_uid : 0;
    }
}
