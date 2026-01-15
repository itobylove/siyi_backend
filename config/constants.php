<?php
declare(strict_types=1);
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));     // 项目根目录
defined('IS_PROD') || define('IS_PROD', env('APP_ENV') !== 'dev'); // 是否生产环境
defined('IS_DEV') || define('IS_DEV', env('APP_ENV') === 'dev'); // 是否开发环境
