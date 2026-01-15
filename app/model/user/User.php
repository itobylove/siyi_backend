<?php
declare(strict_types=1);

namespace app\model\user;

use helper\Str;
use app\model\base\BaseModel;
use app\model\old\User as oldUser;
use app\model\sys\AuthAssignment;
use exception\BusinessException;

class User extends BaseModel
{
    const TABLE_NAME = 'siyi_user';
    const TABLE_TITLE = '用户表';
    /**
     * 游客
     */
    const TYPE_GUEST = 'guest';
    /**
     * 员工
     */
    const TYPE_EMPLOYEE = 'employee';
    /**
     * 供应商
     */
    const TYPE_SUPPLIER = 'supplier';
    /**
     * 客户
     */
    const TYPE_CUSTOMER = 'customer';
    /**
     * 男
     */
    const GENDER_MALE = 'male';
    /**
     * 女
     */
    const GENDER_FEMALE = 'female';
    protected $casts = [
        'client_info' => 'json',
    ];
    const FIELD_CONFIG = [
        'type' => ['title' => '类型', 'options' => [
            self::TYPE_GUEST => '游客', self::TYPE_EMPLOYEE => '员工', self::TYPE_SUPPLIER => '供应商', self::TYPE_CUSTOMER => '客户'
        ]],
        'username' => '用户名',
        'nickname' => '昵称',
        'mobile' => '手机号',
        'email' => '邮箱',
        'avatar' => '头像',
        'gender' => ['title' => '性别', 'options' => [self::GENDER_FEMALE => '女', self::GENDER_MALE => '男']],
        'password' => '密码',
        'token' => 'TOKEN',
        'expire_time' => '过期时间',
        'effective' => '有效秒数',
        'register_info' => '注册信息',
        'login_info' => '登录信息',
    ];
	
	/**
	 * 初始化用户TOKEN登录
     * @return void
	 */
    static function initByToken(): void
    {
		$token = request()->header('x-api-key', '');
		$user = self::findByToken($token) ?: Old::findByToken($token);//先找新系统再找旧系统
		$user && self::login($user, $token);
	}

    /**
     * 通过TOKEN获取有效用户
     * @param string $token
     * @return User|null
     */
    static function findByToken(string $token): ?self
    {
        return $token ? self::where([
            ['token', $token],
            ['expire_time', '>', date('Y-m-d H:i:s', time())],
            ['status', self::STATUS_ACTIVE],
        ])->first() : null;
    }

    /**
     * 获取用户
     * @param array|int|string $where
     * @param array|string $fields
     * @return User|null
     */
    static function getUser(array|int|string $where, array|string $fields = '*'): ?self
    {
        if (is_int($where)) {
            $query = self::where('id', $where);
        } elseif (is_array($where)) {
            $query = self::where($where);
        } else {
            $query = self::orWhere(['username' => $where, 'mobile' => $where, 'email' => $where]);
        }
        return $query->select($fields)->first();
    }
	
	/**
	 * 更新登录状态
	 *
	 * @param User        $user
	 * @param string      $token
	 * @param string|null $login_info
	 * @return void
	 */
    static function login(User $user, string $token, string $login_info = null): void
    {
        //更新用户信息
        $data = ['token' => $token, 'expire_time' => date('Y-m-d H:i:s', time() + $user->effective)];
        if ($login_info !== null) $data['login_info'] = $login_info;
        $user->update($data);
        //获取用户关联数据
	    $userLink = Str::toNumber(UserLink::where('user_id', $user['id'])->pluck('app_key', 'type')->toArray());
	    $userInfo = (object)array_merge($user->toArray(), [
		    'old_uid'       => $userLink[UserLink::TYPE_OLD] ?? null,
		    'erp_uid'       => $userLink[UserLink::TYPE_ERP] ?? null,
		    'supplier_id'   => $userLink[UserLink::TYPE_SUPPLIER] ?? null,
		    'customer_id'   => $userLink[UserLink::TYPE_CUSTOMER] ?? null,
		    'weixin_openid' => $userLink[UserLink::TYPE_WEIXIN] ?? null,
		    'wxwork_userid' => $userLink[UserLink::TYPE_WXWORK] ?? null,
		    'oa_uid'        => $userLink[UserLink::TYPE_OA] ?? null,
		    'hr_uid'        => $userLink[UserLink::TYPE_HR] ?? null,
		    'administrator' => self::isAdmin($user['id']),
	    ]);//记录用户信息
	    request()->user = $userInfo;
	    oldUser::syncLoginStatus((int)$userInfo->old_uid, $token);//更新旧系统登录状态
    }


    /**
     * 验证用户
     *
     * @param string|int $usernameOrId
     * @param string|null $password
     * @return self
     */
    static function validateUser(string|int $usernameOrId, string|null $password = null): self
    {
        $user = self::getUser($usernameOrId);
        if (empty($user)) {
            throw BusinessException::error(BusinessException::USER_NOT_EXIST); //用户不存在
        }
        if (!is_null($password) && password_verify($password, $user->password) === false) {
            throw BusinessException::error(BusinessException::USER_PASSWORD_ERROR); //密码错误
        }
        if ($user->status !== static::STATUS_ACTIVE) {
            throw BusinessException::error(BusinessException::USER_DISABLED); //用户被禁用
        }
        return $user;
    }


    /**
     * 判断用户是否是管理员
     * @param int $uid
     * @return bool
     */
    static function isAdmin(int $uid): bool
    {
        return AuthAssignment::validateAuth($uid, 'administrator');
    }

    /**
     * 登出
     * @param int $uid
     * @return void
     */
    static function logout(int $uid): void
    {
        self::where('id', $uid)->update(['token' => null, 'expire_time' => null]);
    }

    /***********还没有看到的代码**********/

    /**
     * 获取用户名
     *
     * @param int|array $user_id
     * @return string|array
     */
    public static function getUserName(int|array $user_id): string|array
    {
        $result = [];
        static $allUser;
        if (empty($allUser)) {
            $allUser = self::all(['id', 'username', 'nickname'])->toArray();
            $allUser = array_column($allUser, null, 'id');
        }
        $user_ids = is_array($user_id) ? $user_id : [$user_id];
        foreach ($user_ids as $id) {
            $user = $allUser[$id] ?? null;
            if (empty($user)) {
                $allUser[$id] = $user = self::where('id', $id)->select(['username', 'nickname'])->first()?->toArray();
            }
            $result[$id] = $user['nickname'] ?: ($user['username'] ?: '');
        }
        return is_array($user_id) ? $result : $result[$user_id];
    }

    static function getSelectOptions(): array
    {
        return self::query()->select(['id', 'nickname as name'])->where('status', self::STATUS_ACTIVE)->where('type', '=', self::TYPE_EMPLOYEE)->get()->toArray();
    }

}
