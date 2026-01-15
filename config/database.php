<?php
declare(strict_types=1);
$connections = [];
foreach (['SIYI', 'CIMFORCE', 'HR', 'OA', 'ERP', 'MYSQL'] as $db) {
    $connections[$db] = [
        'host' => config("dbconfig.{$db}.host"),
        'database' => config("dbconfig.{$db}.database"),
        'username' => config("dbconfig.{$db}.username"),
        'password' => config("dbconfig.{$db}.password"),
        'port' => config("dbconfig.{$db}.port", 1433),
        'driver' => config("dbconfig.{$db}.driver", 'sqlsrv'),
        'prefix' => config("dbconfig.{$db}.prefix", ''),
        'charset' => config("dbconfig.{$db}.charset", 'utf8'),
        'encrypt' => true,
        'trust_server_certificate' => true,
        'options' => [
            PDO::SQLSRV_ATTR_FETCHES_NUMERIC_TYPE => true,
        ],
        'pool' => [  // 连接池配置，仅支持swoole/swow驱动
            'max_connections' => 5, // 最大连接数
            'min_connections' => 1, // 最小连接数
            'wait_timeout' => 3,    // 从连接池获取连接等待的最大时间，超时后会抛出异常
            'idle_timeout' => 60,   // 连接池中连接最大空闲时间，超时后会关闭回收，直到连接数为min_connections
            'heartbeat_interval' => 50, // 连接池心跳检测时间，单位秒，建议小于60秒
        ],
    ];
}
return [
    'default' => 'SIYI',
    'connections' => $connections,
];
