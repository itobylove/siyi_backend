<?php
declare(strict_types=1);

namespace middleware;

use app\model\sys\AuthAssignment;
use app\model\sys\LogsRequest;
use app\model\user\User;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;
use exception\BusinessException;

/**
 * 全局中间件
 */
class Middleware implements MiddlewareInterface
{
    /**
     * 中间件处理
     * @param Request $request
     * @param callable $handler
     * @return Response
     */
    function process(Request $request, callable $handler): Response
    {
        try {
            $controller = new \ReflectionClass($request->controller);//通过反射获取控制器
        } catch (\ReflectionException $e) {
            throw BusinessException::error('没有找到控制器：' . $e->getMessage());
        }
        $constants = $controller->getConstants(); //获取所有常量

        User::initByToken();//初始化用户信息

        if ($constants['NO_LOG'] !== '*' && !in_array($request->action, $constants['NO_LOG'])) {
            (new LogsRequest())->save(); //记录日志
        }

        //查询是否要登录
        if ($constants['NO_LOGIN'] === '*' || in_array($request->action, $constants['NO_LOGIN'])) {
            return $handler($request); //请求继续向洋葱芯穿越
        }

        if (!$request->user) {
            throw BusinessException::error(BusinessException::USER_NOT_LOGIN);
        }

        //检查是否要验证权限
        if ($request->user->administrator || $constants['NO_AUTH'] === '*' || in_array($request->action, $constants['NO_AUTH'])) {
            return $handler($request); //请求继续向洋葱芯穿越
        }

        //验证权限 @todo 暂时忽略权限验证
        if (true || AuthAssignment::validateAuth($request->user->id, $request->path())) {
            return $handler($request); //请求继续向洋葱芯穿越
        }

        throw BusinessException::error(BusinessException::USER_NOT_AUTH);
    }
}
