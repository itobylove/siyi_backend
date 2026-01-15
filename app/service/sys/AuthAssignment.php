<?php

namespace app\service\sys;

use app\model\sys\AuthAssignment as AuthAssignmentModel;
use app\model\sys\AuthItem;
use exception\BusinessException;

class AuthAssignment
{
    /**
     * 处理添加authAssignment数据
     * @param int $authId
     * @param array $employeeIds
     * @param int $uid
     * @return bool
     */
    public static function addAuthAssignment(int $authId, array $employeeIds, int $uid):mixed
    {
        $data = [];
        $authItemInfo = AuthItem::getAuthInfoById($authId);//查询当前authItem是否有效
        if(!$authItemInfo){
            //todo 写日志
            throw BusinessException::error('参数错误');
        }
        $fields = ['aa.status','aa.uid','aa.auth_id','ep.name','ep.code'];
        $AuthAssignmentData = AuthAssignmentModel::getAuthAssignmentByAuthid($authId,$fields);
        if(!empty($AuthAssignmentData)){
            foreach ($AuthAssignmentData as $item){
                if(in_array($item -> uid,$employeeIds)){
                    throw BusinessException::error('员工号为：《'.$item -> code.'》，姓名为《'.$item -> name .'》员工已添加权限，请勿重复授权');
                }
            }
        }
        foreach ($employeeIds as $key => $employeeId) {
            $data[$key]['uid'] = $employeeId;
            $data[$key]['auth_id'] = $authItemInfo['id'];
            $data[$key]['remark'] = $authItemInfo['title'];
            $data[$key]['status'] = AuthAssignmentModel::STATUS_ACTIVE;
//            $data[$key]['factory_id'] = 0;//根据用户所在厂区
            $data[$key]['created_uid'] = $uid;
        }
        return AuthAssignmentModel::addAuthAssignment($data);
    }
    public static function delAuthAssignment(int $authId, array $employeeIds,int $uid):int
    {
        $authItemInfo = AuthItem::getAuthInfoById($authId);//查询当前authItem是否有效
        if(!$authItemInfo){
            //todo 写日志
            throw BusinessException::error('参数错误');
        }
        $data = [
            'status' => AuthAssignmentModel::STATUS_DISABLED,
            'updated_uid' => $uid
        ];
        try {
            return AuthAssignmentModel::updateAuthAssignment($data,$employeeIds);
        }catch (\Exception $e){
            throw BusinessException::error($e->getMessage());
        }
    }
}