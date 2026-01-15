<?php

namespace app\controller;

use app\controller\base\Controller;
use app\service\sys\Department;
use support\Request;
use support\Response;

class DepartmentController extends Controller
{
    const NO_AUTH = '*';
    const NO_LOGIN = '*';

    /**
     * 获取部门列表
     * @param Request $request
     * @return Response
     */
    public function list(Request $request):Response
    {
        $where = [
            'dept_status' => 1,
        ];
        $columns = ['id','dept_name','dept_pid','dept_levels','dept_status'];
        $data = Department::handlerDeptData($where,$columns);
        return success($data);
    }
}