<?php
declare(strict_types=1);

use exception\ExceptionCode;
use helper\File;

/**
 * 错误码配置文件
 *
 * 说明：
 *  - 键名：使用状态码（code）作为数组键
 *  - action：英文标识（原来的键名），用于日志或调试
 *  - msg：中文提示信息，直接用于前端展示
 *
 * 错误码规则：
 *  - 总长度 5 位：XYZZZ
 *      X：模块类型
 *          1 - 用户/认证
 *          2 - 数据/资源
 *          3 - 权限/访问控制
 *          4 - 第三方/服务
 *          5 - 系统/通用
 *      Y：子模块或业务类型
 *         0 - SIYI 系统
 *         1 - ERP 系统
 *
 *      ZZZ：具体错误编号
 *  - 0 表示成功
 *
 * 使用示例：
 *  $error = config('errors.1001');
 *  echo $error['action'];  // USER_NOT_EXIST
 *  echo $error['msg']; // 用户不存在
 */
// 获取错误码
return File::getClassConstantsWithComments(ExceptionCode::class) + [
        0 => ['action' => 'SUCCESS', 'msg' => '操作成功'],
        // 1XXX 用户/认证模块

        // 2XXX 数据/资源模块
        20002 => ['action' => 'DATA_NOT_EXIST', 'msg' => '数据不存在'],
        20003 => ['action' => 'DATA_EXIST', 'msg' => '数据已存在'],
        20004 => ['action' => 'DATA_EXPIRE', 'msg' => '数据已过期'],

        // 3XXX 权限/访问模块
        30001 => ['action' => 'ACTION_PERMISSION_DENIED', 'msg' => '没有模块权限操作'],
        30002 => ['action' => 'DATA_PERMISSION_DENIED', 'msg' => '没有数据权限操作'],

        // 4XXX 第三方服务模块
        40001 => ['action' => 'SERVICE_FAIL', 'msg' => '第三方服务调用失败'],
        40002 => ['action' => 'WXWORK_FAIL', 'msg' => '企业微信接口调用失败'],

        // 5XXX 系统/通用模块
        50001 => ['action' => 'SYSTEM_ERROR', 'msg' => '系统内部错误'],
        50002 => ['action' => 'MYSQL_ERROR', 'msg' => 'MySQL错误'],
        50003 => ['action' => 'SQLSRV_ERROR', 'msg' => 'SqlServer错误'],
        50004 => ['action' => 'REDIS_ERROR', 'msg' => 'Redis错误'],
    ];
