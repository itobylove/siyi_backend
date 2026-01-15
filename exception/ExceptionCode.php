<?php
declare(strict_types=1);

namespace exception;

trait ExceptionCode
{
    /**
     * 成功
     */
    const CODE_SUCCESS = 20000;
    /**
     * 错误
     */
    const CODE_ERROR = 20001;
    /**
     *  提示
     */
    const CODE_INFO = 21000;
    /**
     * 警告
     */
    const CODE_WARNING = 22000;
    /**
     * 输入参数错误
     */
    const INPUT_ERROR = 10000;

    /**
     * 验证错误
     */
    const VALIDATION_ERROR = 11000;

    /**
     * 没有登录
     */
    const USER_NOT_LOGIN = 11001;
    /**
     * 没有权限
     */
    const USER_NOT_AUTH = 11002;
    /**
     * 登录过期
     */
    const USER_LOGIN_EXPIRE = 11003;
    /**
     * 用户不存在
     */
    const USER_NOT_EXIST = 11004;
    /**
     * 密码错误
     */
    const USER_PASSWORD_ERROR = 11005;
    /**
     * 用户被禁用
     */
    const USER_DISABLED = 11006;
    /**
     * 用户未关联
     */
    const USER_NOT_LINK = 11007;
    /**
     * 用户已存在
     */
    const USER_IS_EXIST = 11008;
    /**
     * ERP用户不存在
     */
    const ERP_NOT_EXIST = 11101;
    /**
     * ERP密码错误
     */
    const ERP_PASSWORD_ERROR = 11102;
    /**
     * ERP账号被禁用
     */
    const ERP_DISABLED = 11103;
    /**
     * ERP账号未初始化
     */
    const EMPLOYEE_NOT_INIT = 11104;
    /**
     * 通过ERP账号注册失败
     */
    const EMPLOYEE_REGISTER_FAIL = 11105;
    /**
     * 微信未绑定
     */
    const WX_NOT_INIT = 11201;
    /**
     * 通过微信注册失败
     */
    const WX_REGISTER_FAIL = 11202;
    /**
     * 企业微信接口错误
     */
    const WX_API_ERROR = 11203;
    /**
     * 企业微信配置错误
     */
    const WX_INVALID_CONFIG = 11204;
    /**
     * 企业微信token失效
     */
    const WX_INVALID_TOKEN = 11205;
    /**
     * 微信未绑定
     */
    const WW_NOT_INIT = 11301;
    /**
     * 通过微信注册失败
     */
    const WW_REGISTER_FAIL = 11302;
    /**
     * 企业微信接口错误
     */
    const WW_API_ERROR = 11303;
    /**
     * 企业微信配置错误
     */
    const WW_INVALID_CONFIG = 11304;
    /**
     * 企业微信token失效
     */
    const WW_INVALID_TOKEN = 11305;
    /**
     * 数据不存在
     */
    const DATA_NOT_EXIST = 20002;
    /**
     * 数据已存在
     */
    const DATA_EXIST = 20003;
    /**
     * 旧系统用户不存在
     */
    const OLD_USER_NOT_EXIST = 11401;
    /**
     * 旧系统密码错误
     */
    const OLD_USER_PASSWORD_ERROR = 11402;
    /**
     * 旧系统用户被禁用
     */
    const OLD_USER_DISABLED = 11403;
    /**
     * 用户账号未初始化
     */
    const OLD_USER_NOT_INIT = 11404;
    /**
     * 用户账号注册失败
     */
    const OLD_USER_REGISTER_FAIL = 11405;
    /**
     * URL不存在
     */
    const ROUTE_NOT_FUND = 40400;
    /**
     * 系统错误
     */
    const SYSTEM_ERROR = 50000;
    /**
     * SQL执行错误
     */
    const SQL_ERROR = 51000;


}
