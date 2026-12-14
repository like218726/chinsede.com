<?php


namespace app\api\controller;


class QyUser extends BaseQy
{
    /**
     * 获取企业微信用户信息
     */
    public function qyUserInfo()
    {
        if ($this->request->isPost()) {
            $user_id = $this->_uid;
            if (!$user_id){
                return ajaxError('请登录');
            }
            $info = model('AdminUser')
                ->field('id,userid,sex,headimg,qrCode,username,mobile,position,nickname,password,groupId,apiId,regTime,regIp,
                updateTime,status,last_ip,last_login,login_count')
                ->where(['id' => $user_id,'status'=>1])//状态正常，没有被封号
                ->find();
            if (!empty($info)){
                $info['sex'] = \app\common\datas\User::$_user['sex'][$info['sex']];
            }
            $user_info=[
                'user_info'=>$info,
            ];
            return ajaxSuccess('操作成功', 1, $user_info);
        }
    }
}