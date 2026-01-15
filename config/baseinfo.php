<?php
declare(strict_types=1);
/**
 * 定义一下常用数据
 */
return [
    'options' => [
        'status' => [
            0 => '停用',
            1 => '正常'
        ],
        'isAuth' => [
            0 => '无需授权',
            1 => '需要授权'
        ]
    ],
    'roles' => [
        0 => '全部',
        1 => '员工',
        2 => '供应商',
        3 => 'API',
        4 => '访客'
    ],
    'columns' => [
        '_text.type#类型',
        'nickname#昵称',
        'username#工号',
        'wxname#微信号#h',
        'identity_info#身份',
        ['field' => 'dept_pos_names', 'title' => '部门-岗位', 'width' => 200],
        '_text.gender#性别',
        'mobile#手机号',
        'email#邮箱#h',
        '_text.status#状态',
        'login_status#登录状态',
        'login_info#登录方式',
        '_text.login_at#最近登录',
        'ip#局域网IP',
        'client_info.ip.ip#公网IP',
        'client_info.ip.location#地区',
        'client_info.screen#屏幕尺寸',
        'client_info.window#浏览器尺寸',
        'register_info#注册来源',
        '_text.created_at#注册时间',
        '_text.updated_at#更新时间#h',
        'id#UID',
    ]
];
