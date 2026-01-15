<?php
declare(strict_types=1);

namespace app\model\sys;


use app\model\base\BaseModel;

class LogsRequest extends BaseModel
{
    const TABLE_NAME = 'siyi_logs_request';
    const TABLE_TITLE = '访问请求日志表';
    const FIELD_CONFIG = [
        'method' => '请求类型',
        'remote_ip' => 'IP地址',
        'remote_port' => '端口',
        'path' => '路径',
        'url' => '链接',
        'header' => '请求头',
        'connection' => '数据链接',
        'get' => 'GET数据',
        'post' => 'POST数据',
        'uuid' => 'UUID',
    ];
    protected $casts = [
        'header' => 'json',
        'get' => 'json',
        'post' => 'json',
        'connection' => 'json',
    ];

    protected static function booted(): void
    {
        static::saving(function ($model) {
            $req = request();
            $data = [
                'method' => $req->method(),
                'remote_ip' => $req->getRemoteIp(),
                'remote_port' => $req->getRemotePort(),
                'path' => $req->path(),
                'url' => $req->url(),
                'header' => json_encode($req->header()),
                'connection' => json_encode($req->connection),
                'get' => $req->get() ? json_encode($req->get()) : '',
                'post' => $req->post() ? json_encode($req->post()) : '',
                'uuid' => $req->header('x-api-uuid'),
            ];
            $model->attributes = $data;
        });
        parent::booted();
    }
}
