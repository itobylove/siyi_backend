<?php
declare(strict_types=1);
/**
 * This file is part of webman.
 *
 * Licensed under The MIT License
 * For full copyright and license information, please see the MIT-LICENSE.txt
 * Redistributions of files must retain the above copyright notice.
 *
 * @author    walkor<walkor@workerman.net>
 * @copyright walkor<walkor@workerman.net>
 * @link      http://www.workerman.net/
 * @license   http://www.opensource.org/licenses/mit-license.php MIT License
 */
global $argv;
return [
    'webman' => [
        'handler' => process\Http::class,
        'listen' => 'http://0.0.0.0:8787',
        'count' => cpu_count() * 4,
        'user' => '',
        'group' => '',
        'reusePort' => false,
        'eventLoop' => '',
        'context' => [],
        'constructor' => [
            'requestClass' => support\Request::class,
            'logger' => support\Log::channel('default'),
            'appPath' => app_path(),
            'publicPath' => public_path()
        ]
    ],
    // File update detection and automatic reload
    'monitor' => [
        'handler' => process\Monitor::class,
        'reloadable' => false,
        'constructor' => [
            // Monitor these directories
            'monitorDir' => [
                base_path() . '/app',
                base_path() . '/config',
                base_path() . '/exception',
                base_path() . '/functions',
                base_path() . '/helper',
                base_path() . '/language',
                base_path() . '/middleware',
                base_path() . '/process',
                base_path() . '/queue',
                base_path() . '/service',
                base_path() . '/support',
            ],
            // Files with these suffixes will be monitored
            'monitorExtensions' => ['php', 'html', 'htm', 'env'],
            'options' => [
                'enable_file_monitor' => !in_array('-d', $argv) && DIRECTORY_SEPARATOR === '/',//启动时不带-d和linux系统才启动文件监听
                'enable_memory_monitor' => DIRECTORY_SEPARATOR === '/',//linux系统才启动内存监听
            ]
        ]
    ],
];
