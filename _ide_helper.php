<?php
declare(strict_types=1);

use support\Request;

class MyRequest extends Request
{
    /**
     * 用户信息(私有，不可直接返回)
     *
     * @var object|null
     */
    public ?object $user = null;
}
