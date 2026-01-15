<?php
declare(strict_types=1);
namespace app\service\sys;
use app\model\base\BaseModel;
use app\model\base\Employee;
use app\service\Cache;
use helper\File;
use ReflectionClass;
use ReflectionMethod;
use app\model\sys\AuthItem as AuthItemModel;
use app\model\sys\AuthAssignment;
use exception\BusinessException;
use Throwable;

class AuthItem
{
    public static function getMenuInfo($path,$uid = ''):array{
        $data = [];
        $path ='app/controller/';
        $files = File::getFiles($path); //获取path目录下所有文件
        foreach ($files as $file) {
            if(!str_contains($file, 'Controller.php')){ //过滤掉所有非Controller.php文件
                continue;
            }
            if($file == 'app/controller/base/Controller.php'){
                continue;
            }
            $path = strtolower(mb_substr($file, 15, -14)); //截取字符串并转成小写
            $index = strpos($path,'/');
            $groupname = $path;
            if ($index !== false){
                $groupname = mb_substr($path,0, $index);
            }
            try {
                $reflection = new ReflectionClass(trim(str_replace('/', '\\', strstr($file, '.php', true))));
                $noAuthInfo = $reflection -> getConstant ('NO_AUTH');//获取NO_AUTH属性
                $methods = $reflection->getMethods(ReflectionMethod::IS_PUBLIC);//获取所有公共方法
                foreach ($methods as $method) {
                    $name = strtolower($method->getName());//获取方法名
                    if(str_contains($name, '__') || str_contains($name, '_')) {
                        continue;
                    }
                    if(is_array($noAuthInfo)){
                        if(in_array($name, $noAuthInfo)){//判断当前方法是否要授权：0：否1：是
                            $isNoAuth = 0;
                        }else{
                            $isNoAuth = 1;
                        }
                    }else{
                        $isNoAuth = 0;
                    }
                    $docComment = $method->getDocComment(); // 获取方法的注释信息
                    if ($docComment) {
                        $msg = trim(preg_replace(['/^\/\*\*/', '/\*\/$/', '/^\s*\*\s?/m'], '', $docComment));//过滤信息
                        if(!empty($msg)){//过滤信息
                            if (mb_stripos($msg,"\r\n@param")){
                                $msg = mb_strstr($msg,"\r\n@param",true);
                            }
                            if (mb_stripos($msg,"\r\n@return")){
                                $msg = mb_strstr($msg,"\r\n@return",true);
                            }
                            if (mb_stripos($msg,"\r\n\n@throws")){
                                $msg = mb_strstr($msg,"\r\n\n@throws",true);
                            }
                            if (mb_stripos($msg,"\r\nremark")){
                                $msg = mb_substr($msg,15);
                            }
                        }
                    }else{
                        $msg = $path . '/' .$name;
                    }
                    $data[] = [
                        'groupname' => str_replace('\\', '/', $groupname),
                        'name' => str_replace('\\', '/', $path . '/' .$name),
                        'title' => str_replace('\\', '/', $msg),
                        'is_auth' => $isNoAuth,
                        'created_uid' => $uid,
                    ];
                }
            }catch (Throwable $exception){
                throw BusinessException::error($exception -> getMessage());
            }
        }
        return $data;
    }

    /**
     * 判断是否有新菜单信息
     * @param $data
     * @return array
     */
    public static function getHasNewMenuInfo($data):array
    {

        $cacheData = Cache::table(AuthItemModel::TABLE_NAME); //清楚缓存数据
        // 判断是否有新菜单
        if(!empty($cacheData)){
            foreach ($data as $key => $item){
                foreach ($cacheData as $value){
                    if($value['name'] === $item['name'] && $value['title'] === $item['title']){
                        unset($data[$key]);
                        break;
                    }
                }
            }
        }
        return $data;
    }
    /**
     * 获取权限列表
     * @param array $where
     * @param mixed $fields
     * @param int $page
     * @param int $pageNum
     * @param string $sortBy
     * @param string $sortDirection
     * @return array
     */
    public static function getAuthItemLists(array $where = [], mixed $fields = '*', int $page = BaseModel::CURPAGE, int $pageNum = BaseModel::PAGENUM, string $sortBy = 'id', string $sortDirection = 'desc'):array
    {
        $pageData = [
            'page' => $page,
            'pageNum' => $pageNum,
        ];
        $retLists = AuthItemModel::getAuthItemLists($where,$fields,$pageData,$sortBy,$sortDirection);
        $usedAuthItemData = AuthAssignment::getUsedAuthItem();
        if(!empty($retLists) && !empty($usedAuthItemData)){
            foreach ($retLists as &$item){
                foreach ($usedAuthItemData as $value){
                    $item['total'] = 0;
                    if($value -> auth_id === $item['id']){
                        $item['total'] = $value -> total;
                        break;
                    }
                }
            }
        }
        return $retLists;
    }

    /**
     * 获取authassignment信息
     * @param int $id
     * @param mixed $fields
     * @return array
     */
    public static function getAuthAssignmentByAuthId(int $id,mixed $fields = '*'): array
    {
        return AuthAssignment::getAuthAssignmentByAuthId($id,$fields);
    }

    /**
     * 获取员工列表
     * @param array $where
     * @param mixed $fields
     * @param int $page
     * @param int $pageNum
     * @param string $sortBy
     * @param string $sortDirection
     * @return array
     */
    public static function getEmployeeLists(array $where = [], mixed $fields = '*', int $page = BaseModel::CURPAGE, int $pageNum = BaseModel::PAGENUM, string $sortBy = 'id', string $sortDirection = 'desc'): array
    {
        $pageData = [
            'page' => $page,
            'pageNum' => $pageNum,
        ];
        return Employee::getEmployeeLists($where,$fields,$pageData,$sortBy,$sortDirection);
    }

    /**
     * 过滤已授权用户
     * @param array $data1
     * @param array $data2
     * @return array
     */
    public static function handelData(array $data1,array $data2):array
    {
        $flagArr = [];
        $result = [];
        foreach ($data2 as $v){
            $flagArr[] = $v -> uid;
        }
        foreach ($data1 as $item){
            if (in_array($item['id'],$flagArr)){
                continue;
            }
            $result[] = $item;
        }
        return $result;
    }

}