<?php
declare(strict_types=1);

namespace app\controller;

use app\controller\base\Controller;
use app\model\old\Auth as oldAuth;
use app\model\old\User as OldUser;
use app\model\old\UserAssignment as oldAssignment;
use app\model\old\UserConfig as oldUserConfig;
use app\model\user\Erp;
use app\model\user\Old;
use app\model\user\User;
use exception\BusinessException;
use helper\Str;
use support\Request;
use support\Response;

class UserController extends Controller
{
    const NO_LOGIN = ['info', 'login', 'wxLogin', 'wwLogin'];
    const NO_AUTH = ['logout'];

    /**
     * 返回用户信息
     * remark:用户详细信息
     * @param Request $request
     * @return Response
     */
    function info(Request $request): Response
    {
        $user = (array)$request->user;
        unset($user['password']);
        $user['permissions'] = oldAuth::getNavPermissions($user['old_uid']); // 旧系统的权限 + 新系统的权限(@todo)
        $user['assignment'] = oldAssignment::getUserDeptList($user['old_uid']); // 旧系统的用户部门+ 新系统的用户部门(@todo)
        $user['plantId'] = $user['assignment'][0]['plant_id'] ?? null; //用户默认工厂
        $config = oldUserConfig::getConfigList(['group' => ['favorites', 'view'], 'uid' => $user['old_uid']]); // 旧系统用户配置
        return success(array_merge($user, $config));
    }


    /**
     * title:用户登录
     * @param Request $request
     * @return Response
     */
    function login(Request $request): Response
    {
        if ($request->user) return success($request->user);
        $username = strtolower($request->post('username', ''));
        $password = $request->post('password', '');
        if ($username === '') $this->error('用户名不能为空');
        if ($password === '') $this->error('密码不能为空');
        if (str_contains($username, '#')) {//代理
            [$proxyUsername, $username] = explode('#', $username);
            if (empty($username)) $this->error('被代理用户不能为空');
            if ($proxyUsername === $username) $this->error('不允许代理自己');
            $proxyUser = $this->validateUser($proxyUsername, $password, '代理人');// 检查代理人
            if (!User::isAdmin($proxyUser->id)) $this->error('代理用户不是管理员');
        }
        $user = $this->validateUser($username, empty($proxyUser) ? $password : null, '用户');
        if (!empty($proxyUser)) {
            User::isAdmin($user->id) && $this->error('不允许代理管理员');
            $user->login_info = '代理人(' . $proxyUser->nickname . ')' . $proxyUser->login_info;
        }
        User::login($user, Str::buildRandomString(), $user->login_info); // 用户密码登录
        return $this->info($request);
    }


    /**
     * 退出登录
     * @param Request $request
     * @return Response
     */
    function logout(Request $request): Response
    {
        User::logout($request->user->id);
        OldUser::logout($request->user->old_uid);
        return success('退出登录成功!');
    }


    /**
     * 验证用户
     *
     * @param string $username 账号
     * @param ?string $password 密码
     * @param string $msg 错误消息
     * @return User
     */
    private function validateUser(string $username, string $password = null, string $msg = ''): User
    {
        $errors = [];

        // 1. 本地用户验证
        try {
            $user = User::validateUser($username, $password);
            $user->login_info = '使用新辅助平台登录';
            return $user;
        } catch (BusinessException $e) {
            $errors[] = $e;  // 非BusinessException错误，会终止，否则继续
        }

        // 2. 旧系统用户验证
        try {
            $user = Old::validateUser($username, $password);
            $user->login_info = '使用旧辅助平台登录';
            return $user;
        } catch (BusinessException $e) {
            $errors[] = $e; // 非BusinessException错误，会终止，否则继续
        }

        // 3. ERP 验证
        try {
            //$doRegister = ($errors[0]->getCode() === BusinessException::USER_NOT_EXIST) && ($errors[1]->getCode() === BusinessException::OLD_USER_NOT_EXIST);
            $user = Erp::validateUser($username, $password);
            $user->login_info = '使用ERP登录';
            return $user;
        } catch (BusinessException $e) {
            $errors[] = $e;
        }

        // 三类验证都失败，抛出自定义响应
        $this->error(
            $msg . '验证失败：' . implode(';', array_map(fn($e) => $e->getMessage(), $errors))
        );
    }


    /**
     * title:微信登录
     * @param Request $request
     * @return Response
     */
    /*	function wxLogin(Request $request): Response {
            $code = $request->get('code');
            $wx = Weixin::init();
            $code || $this->error('code不能为空',data:$wx->getOauthUrl($request->header('referer','')));
            $wxUser = $wx->getOauthInfoByCode($code,true);
            empty($wxUser['openid']) && $this->error('微信授权失败:'.$wx->getMsg());
            $user = \app\model\user\Weixin::validateUser($wxUser+['appid'=>$wx->getAppid()]);
            User::doLogin($user,true); // 微信登录
            return $this->info($request);
        }*/

    /**
     * title:企业微信登录
     *
     * @param Request $request
     * @return Response
     */
    /*	function wwLogin(Request $request): Response {
            $code = $request->post('code');
            $code || $this->error('code不能为空');
            $ww = WxWork::init();
            $wwUser = $ww->oauth2GetUserInfo($code);
            $wwUser || $this->error('微信授权失败:'.$ww->getError());
            $user = \app\model\user\Wxwork::validateUser($wwUser);
            User::doLogin($user,true); // 企业微信登录
            return $this->info($request);
        }*/


}
