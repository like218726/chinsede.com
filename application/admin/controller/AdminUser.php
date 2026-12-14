<?php

namespace app\admin\controller;


class AdminUser extends Base {

    //列表
    public function index(){
        $this->assign('status', \app\common\datas\AdminUser::$_admin_user['status']);
        $this->assign('group_id', model('AuthGroup')->select());
        return $this->fetch("AdminUser/index");
    }

    //ajax请求
    public function ajaxGetIndex(){
        if ($this->request->isGet()) {
            $page = input('get.page', 1, 'trim');
            $pageSize = input('get.limit', 20, 'trim');
            $username = input('get.username', '', 'trim');
            $nickname = input('get.nickname', '', 'trim');
            $status = input('get.status', '', 'trim');
            $group_id = input('get.group_id', '', 'trim');

            $where = ['admin_id'=>['<>', 5]];
            if ($username != '') {
                $where['a.username'] = $username;
            }
            if ($nickname != '') {
                $where['a.nickname'] = $nickname;
            }
            if ($status != '') {
                $where['a.status'] = $status;
            }
            if ($group_id != '') {
                $where['a.group_id'] = $group_id;
            }

            $count = model('AdminUser')
                   ->alias('a')
                   ->join('AuthGroup b', 'a.group_id=b.group_id', 'left')
                   ->where($where)
                   ->count();
            $result = model('AdminUser')
                    ->alias('a')
                    ->join('AuthGroup b', 'a.group_id=b.group_id', 'left')
                    ->field('a.admin_id,a.username,a.nickname,a.login_count,a.last_login,a.last_ip,a.status,b.name')
                    ->where($where)
                    ->order('a.admin_id desc')
                    ->page($page, $pageSize)
                    ->select();

            $status_on = 0;
            $status_off = 0;
            if (!empty($result)) {
                foreach ($result as $key=>$value) {
                    if ($value['status'] == 0) {
                        $status_off ++;
                    } else {
                        $status_on ++;
                    }
                    $result[$key]['last_login'] = $value['last_login'] ? date('Y-m-d H:i:s', $value['last_login']) : '';
                    $result[$key]['status'] = isset(\app\common\datas\AdminUser::$_admin_user['status'][$value['status']]) ? \app\common\datas\AdminUser::$_admin_user['status'][$value['status']] : '';
                }
            }
            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     * 
     * 添加
     * 
     */
    public function add() {
        if ($this->request->isPost()) {

            $username = input('post.username', '', 'trim');
            $password = input('post.password', '', 'trim');
            $mobile = input('post.mobile', '', 'trim');
            $groupId = input('post.groupId', '0', 'trim');
            $nickname = input('post.nickname', '', 'trim');
                       
            $user = model('AdminUser')->where(['username'=>$username])->find();
            if(!empty($user)){
                return $this->ajaxError('用户已存在');
            }
			if (!is_mobile($mobile)) {
				return $this->ajaxError('手机号码格式不正确');
			}
			$password == '' ? $password = '123456' : $password;
	
            if (preg_match("/([\x81-\xfe][\x40-\xfe])/", $password)) {	
	    		return $this->ajaxError('用户密码不能含有中文');
	    	}
	    	if (strlen($password)<6 || strlen($password)>18) {
	    		return $this->ajaxError('用户密码长度在6-18位之间');
	    	}   			
			$data = [];
	    	$data['username'] = $username;
	    	$data['nickname'] = $nickname;
	    	$data['mobile'] = $mobile;
            $data['password'] = user_md5($password);
            $data['group_id'] = $groupId;
            $data['reg_ip'] = $_SERVER['REMOTE_ADDR'];
            $res = model('AdminUser')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('添加成功');
            }
        } else {
            $roles = model('auth_group')->select();
            return $this->fetch("AdminUser/add", ['roles'=>$roles]);
        }
    }

    /**
     * 
     * 编辑
     * 
     */
    public function edit() {
        if ($this->request->isGet()) {
            $admin_id = input('get.admin_id' ,'0', 'trim');
            $detail = model('AdminUser')->where('admin_id', $admin_id)->find();

            $roles = model('auth_group')->select();

            return $this->fetch("AdminUser/add", ['detail'=>$detail, 'username'=>$detail['username'], 'roles'=>$roles]);
        } elseif ($this->request->isPost()) {

            $admin_id = input('post.admin_id', '0', 'trim');
            $username = input('post.username', '', 'trim');
            $password = input('post.password', '', 'trim');
            $mobile = input('post.mobile', '', 'trim');
            $groupId = input('post.groupId', '0', 'trim');
            $nickname = input('post.nickname', '', 'trim');            
            
            if (!empty($password)) {
	            if (preg_match("/([\x81-\xfe][\x40-\xfe])/", $password)) {	
		    		return $this->ajaxError('用户密码不能含有中文');
		    	}
		    	if (strlen($password)<6 || strlen($password)>18) {
		    		return $this->ajaxError('用户密码长度在6-18位之间');
		    	}               	
            }
            
        	if (!is_mobile($mobile)) {
				return $this->ajaxError('手机号码格式不正确');
			}              
          
            $user = model('AdminUser')->where(['username'=>$username])->find();
            if (!empty($user) && $user['admin_id'] != $admin_id){
                return $this->ajaxError('用户已存在');
            }

            $postData = [];
            $postData['username'] = $username;
            $postData['nickname'] = $nickname;
            $postData['mobile'] = $mobile;
            $postData['group_id'] = $groupId;
            $password != '' ? $postData['password'] = user_md5($password) : '';
            $res = model('AdminUser')->save($postData, ['admin_id'=>$admin_id]);

            if ($res === false) {
                return $this->ajaxError('修改失败');
            } else {
                return $this->ajaxSuccess('修改成功');
            }
        } else {
            return $this->ajaxError('非法操作');
        }
    }

    /**
     * 
     * 启用/禁用
     * 
     */
    public function status() {
    	if ($this->request->isPost()) {
            $admin_id = input('post.admin_id', '0', 'trim');
	        $isAdmin = isAdministrator($admin_id);
	        if ($isAdmin) {
	            return $this->ajaxError('超级管理员不可以被操作');
	        }
	        $admin_user_info = model('AdminUser')->where(['admin_id' => $admin_id])->find();
	        $data = [];
	        $data['status'] = $admin_user_info['status'] == 1 ? 0 : 1;
	        $res = model('AdminUser')->save($data, ['admin_id' => $admin_id]);
	        if ($res === false) {
	            return $this->ajaxError('操作失败');
	        } else {
	            return $this->ajaxSuccess('操作成功');
	        }
    	}
    }

    /**
     * 
     * 删除
     * 
     */
    public function del() {
    	if ($this->request->isPost()) {
    	    $admin_id = input('post.admin_id', '0', 'trim');
	        $isAdmin = isAdministrator($admin_id);
	        if ($isAdmin) {
	            return $this->ajaxError('超级管理员不可以被操作');
	        }
	
	        $res = model('AdminUser')->where(array('admin_id' => $admin_id))->delete();
	        if ($res === false) {
	            return $this->ajaxError('操作失败');
	        } else {
	            return $this->ajaxSuccess('操作成功');
	        }    		
    	}

    }
}