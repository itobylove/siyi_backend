<?php
declare(strict_types=1);
namespace app\controller\sys;

use app\controller\base\Controller;
use support\Request;
use support\Response;
use app\service\sys\AuthItem;
use app\model\sys\AuthItem as AuthItemModel;
use app\service\sys\AuthAssignment as AuthAssignmentService;
use app\service\sys\Department;
use app\service\Cache;
use Throwable;
use exception\BusinessException;

class AuthItemController extends Controller
{
    const NO_LOGIN = ['index','import','del','operateAuth','getEmployeesByAuthId','addAuthAssignment'];
    const NO_AUTH = ['index','import','operateAuth','getEmployeesByAuthId'];

    /**
     * 权限列表
     * @param Request $request
     * @return Response
     */
    public function index(Request $request):Response
    {
        $data = $request -> get();
        $where = [];
        if(isset($data['status'])){
            $where['status'] = (int)$data['status'];
        }
        if(!empty($data['search'])){
            $where[] = ['name','like',(string)$data['search'].'%'];
        }
        if(isset($data['isAuth'])){
            $where['is_auth'] = (int)$data['isAuth'];
        }
        $page = isset($data['currentPage']) ? (int)$data['currentPage'] : 0;
        $pageNum = isset($data['pageSize']) ? (int)$data['pageSize'] : 0;
        $sortBy = isset($data['sortField']) ? (string)$data['sortField'] : 'id';
        $sortDirection = isset($data['sort']) ? (string)$data['sort'] : 'desc';
        $columns = ['id','name','title','status','is_auth','created_uid','created_time','updated_time'];
        $data = AuthItem::getAuthItemLists($where,$columns,$page,$pageNum,$sortBy,$sortDirection);
        $options = config('baseinfo.options');
        return success(['list' => $data,'option' => $options]);
    }
    public function getEmployeesListsByAuthId(Request $request):Response
    {
        $id = $request -> get('auth_id');
        $id = !empty($id) ? (int)$id : 0;
        if ($id){
            $data = AuthItem::getEmployeeLists([],['id','name','code','status','created_time']); //员工列表
            if($data){
                $exitsData = AuthItem::getAuthAssignmentByAuthId($id,['aa.status','aa.uid','aa.auth_id','ep.name']);
                if ($exitsData){
                    $data = AuthItem::handelData($data,$exitsData);//过滤已授权的用户
                    if(empty($data)){
                        return success(['list' => $data,'flag'=>1]);
                    }
                }
            }
            return success(['list' => $data]);
        }
        return success(['list' => []]);
    }

    public function getEmployeesByAuthId(Request $request):Response
    {
        $id = $request -> get('id');
        $id = !empty($id) ? (int)$id : 0;
        if ($id){
            $fields = ['aa.id','aa.status','aa.uid','aa.auth_id','ep.name','ep.code'];
            $data = AuthItem::getAuthAssignmentByAuthId($id,$fields);
            return success(['list' => $data]);
        }
        return success(['list' => []]);
    }

    /**
     * 操作权限
     * @param Request $request
     * @return Response
     */
    public function operateAuth(Request $request):Response
    {
        $data = $request -> get();
        $where = [
            'dept_status' => 1,
        ];
        $columns = ['id','dept_name','dept_pid','dept_levels','dept_status'];
        $ret = Department::getDeptLists($where,$columns);
        return success(['data' => $ret]);
    }

    /**
     * 添加authAssignment
     * @param Request $request
     * @return Response
     */
    public function addAuthAssignment(Request $request):Response
    {
        $data = $request -> post();
        $uid = $this -> getUid();
        //todo 判断是否有权限操作
        if(!empty($data) && !empty($data['auth_id']) && !empty($data['employee_ids']) && $uid){
            $res = AuthAssignmentService::addAuthAssignment(intval($data['auth_id']),$data['employee_ids'],$uid);
            if($res){
                return success(['count' => count($data['employee_ids'])]);
            }
            return success(['count' => 0]);
        }
        return error('参数错误');
    }

    /**
     * 撤销权限
     * @param Request $request
     * @return Response
     */
    public function delAuthAssignment(Request $request):Response
    {
        $data = $request -> post();
        $uid = $this -> getUid();
        //todo 判断是否有权限操作
        if(!empty($data) && !empty($data['auth_id']) && !empty($data['employee_ids']) && $uid){
            $res = AuthAssignmentService::delAuthAssignment(intval($data['auth_id']),$data['employee_ids'],$uid);
            if($res){
                return success(['count' => $res]);
            }
        }
        return error('参数错误');
    }
    public function del(Request $request): Response
    {
        return success(['data' => '']);
    }

    /**
     * 导入菜单
     * @return Response
     * @throws \ReflectionException
     */
    public function import(Request $request):Response
    {
        Cache::clearTable(AuthItemModel::TABLE_NAME);
        $path = 'app/controller/';
        try {
            $userInfo = $request -> user; //当前登录用户
            $menuData = AuthItem::getMenuInfo($path,$userInfo -> old_uid);
            $data = AuthItem::getHasNewMenuInfo($menuData);
            if(!empty($data)){
                $ret = AuthItemModel::insert($data);
                if($ret){
                    return success(['count' => count($data)]);
                }
            }
            return success(['count' => 0]);
        }catch (Throwable $exception){
            throw BusinessException::error($exception -> getMessage());
        }
    }
}