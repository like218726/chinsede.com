<?php

namespace app\admin\controller;

class Login extends Base {

	/**
	 * 
	 * 登陆页面
	 * 
	 */
    public function index() {
    	if ($this->request->isGet()) {
    	    $this->assign('captcha', config('captcha'));
        	return $this->fetch("Login/index");
    	}
    }

    /**
     * 
     * 提交登陆
     * 
     */
    public function login() {
    	if ($this->request->isPost()) {
	    	$user = input('post.username', '', 'trim');
	    	$pass = input('post.password', '', 'trim');

	    	$captcha = config('captcha');
	    	if ($captcha > 0) {
                $challenge = input('post.geetest_challenge', 'trim');
                $validate = input('post.geetest_validate', 'trim');
                if(!$challenge || md5($challenge) != $validate){
                    return $this->ajaxError('请先通过验证！');
                }
            }


	    	if (preg_match("/([\x81-\xfe][\x40-\xfe])/", $pass)) {	
	    		return $this->ajaxError('登录不能含有中文');
	    	}
	    	if (strlen($pass)<6 || strlen($pass)>18) {
	    		return $this->ajaxError('登录长度在6-18位之间');
	    	}
	
	        $userInfo = model('AdminUser')->where(array('username' => $user, 'password' => user_md5($pass)))->find();
	
	        if (!empty($userInfo)) {
	            if ($userInfo['status']) {

	                //保存用户信息和登录凭证
	                cache(config('cache.prefix').$userInfo['admin_id'], session_id(), config('ONLINE_TIME'));
	                session(config('cache.prefix').'uid_'.$userInfo['admin_id'], $userInfo['admin_id']);
                    session('admin_id', $userInfo['admin_id']);
	
	                //更新用户数据
	                $ip = $this->request->ip();
	
	                $data['login_count'] = $userInfo['login_count'] + 1;
	                $data['last_ip'] = $ip;
	                $data['last_login'] = time();
	                model('AdminUser')->where(array('admin_id' => $userInfo['admin_id']))->update($data);
	
	                return $this->ajaxSuccess('登录成功');
	            } else {
	                return $this->ajaxError('用户已被封禁，请联系管理员');
	            }
	        } else {
	            return $this->ajaxError('用户名密码不正确');
	        }
    	}
    }

    /**
     * 
     * 退出登陆
     * 
     */
    public function logOut() {
    	if ($this->request->isGet()) {
	        cache(session(config('cache.prefix').'uid_'.$this->uid), null);
	        session('[destroy]');
	        $this->redirect('Login/index');
    	}
    }

    /**
     * 
     * 修改个人信息
     * 
     */
    public function changeUser() {
        $admin_id  = session(config('cache.prefix').'uid_'.$this->uid);
        if ($this->request->isPost()) {
            $nickname = input('post.nickname', '', 'trim');
            $password = input('post.password', '', 'trim');

            if ($password != '') {
	            if (preg_match("/([\x81-\xfe][\x40-\xfe])/", $password)) {	
		    		return $this->ajaxError('密码不能含有中文');
		    	}
		    	if (strlen($password)<6 || strlen($password)>18) {
		    		return $this->ajaxError('密码长度在6-18位之间');
		    	}            
            }

            $row = model("AdminUser")->get(['admin_id'=>$admin_id]);
            
            $newData = array();
            if (!empty($nickname)) {
                $newData['nickname'] = $nickname;
            }
                        
            if ($row['update_time']==0) {
                $newData['password'] = empty($password) ? user_md5('123456') : user_md5($password);
            } else {
            	if (!empty($password)) {
            		$newData['password'] = user_md5($password);
            	}
            }

            $res = model('AdminUser')->where(['admin_id' => $admin_id])->update($newData);

            if ($res === false) {
                return $this->ajaxError('修改失败');
            } else {
                return $this->ajaxSuccess('修改成功');
            }
        } else {
            $userInfo = model('AdminUser')->where(['admin_id' => $admin_id])->find();
            return $this->fetch("Login/add",["uname"=>$userInfo['username'], 'nickname'=>$userInfo['nickname']]);
        }
    }

    /**
     * 
     * 权限提示页
     * 
     */
    public function ruleTip(){
    	if ($this->request->isGet()) {
	        $this->display();
	        return $this->fetch("Login/ruleTip");
    	}
    }

}