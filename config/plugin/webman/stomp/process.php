<?php
declare(strict_types=1);
return [
    'consumer' => [
        'handler' => Webman\Stomp\Process\Consumer::class,
        'count' => 1, // 可多进程消费
        'constructor' => [
            // 消费者类目录
            'consumer_dir' => base_path() . '/queue/stomp'
        ]
    ]
];