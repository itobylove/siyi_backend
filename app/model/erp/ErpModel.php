<?php
declare(strict_types=1);

namespace app\model\erp;

use app\model\base\BaseModel;

class ErpModel extends BaseModel
{
    const DB_CONN = 'CIMFORCE';
    const DB_NAME = 'cimforce';
    const PRIMARY_KEY = 'recId';
    const FIELD_SYS = ['recId' => 'ID'];
}
