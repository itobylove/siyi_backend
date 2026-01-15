<?php
declare(strict_types=1);

namespace app\controller\cost;

use app\controller\base\Controller;
use app\model\base\BaseModel;
use app\model\cost\Config;

class IndexController extends Controller
{

    /** @var Config */
    protected BaseModel $model;
    const NO_AUTH = ['init'];

    protected function __init(): void
    {
        $this->model = new Config();
    }

}
