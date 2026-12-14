<?php

namespace app\admin\controller;

class Log extends Base {
	
	/**
	 * 
	 * 列表
	 * 
	 */
    public function index() {
        $is_admin = 1;
        $user_administrator = config('USER_ADMINISTRATOR');
        if (is_array($user_administrator) && !empty($user_administrator)) {
        	if (!in_array(session(config('cache.prefix').'uid'), $user_administrator)) {
        		$where['admin_id'] = session(config('cache.prefix').'uid');
        		$is_admin = 0;
        	} 
        }
        
        if (!$user_administrator) {
        	$this->userInfo['username'] = trim(strtolower($this->userInfo['username']));
        	if ($this->userInfo['username'] !='admin') {
        		$where['admin_id'] = session(config('cache.prefix').'uid');
        		$is_admin = 0;
        	}
        }
        $this->assign("is_admin", $is_admin);	
        return view("Log/index");
    }

    /**
     * 
     * AJAX查询列表
     * 
     */
    public function ajaxGetIndex(){
        if ($this->request->isGet()) {
            $page = input('get.page', 1, 'trim');
            $pageSize = input('get.limit', 20, 'trim');
            $username = input('get.username', '', 'trim');
            $nickname = input('get.nickname', '', 'trim');
            $status = input('get.status', '', 'trim');
            $group_id = input('get.group_id', '', 'trim');

            $where = [];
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

            $is_admin = 1;
            $user_administrator = config('USER_ADMINISTRATOR');
            if (is_array($user_administrator) && !empty($user_administrator)) {
                if (!in_array(session(config('cache.prefix').'uid_').session('admin_id'), $user_administrator)) {
                    $where['admin_id'] = session(config('cache.prefix').'uid_').session('admin_id');
                    $is_admin = 0;
                }
            }

            if (!$user_administrator) {
                $this->userInfo['username'] = trim(strtolower($this->userInfo['username']));
                if ($this->userInfo['username'] !='admin') {
                    $where['admin_id'] = session(config('cache.prefix').'uid_').session('admin_id');
                    $is_admin = 0;
                }
            }

            $getInfo = input('get.');
            if (isset($getInfo['type']) && !empty($getInfo['type'])) {
                if (isset($getInfo['keyword']) && !empty($getInfo['keyword'])) {
                    switch ($getInfo['type']) {
                        case 1:
                            $where['url'] = array('like', '%' . trim($getInfo['keyword']) . '%');
                            break;
                        case 2:
                            $where['nickname'] = array('like', '%' . trim($getInfo['keyword']) . '%');
                            break;
                        case 3:
                            $where['admin_id'] = trim($getInfo['keyword']);
                            break;
                    }
                }
            }
            if (!empty($getInfo['create_time'])) {
                $create_time =  explode(' - ', $getInfo['create_time']);
                $start_time = strtotime(trim($create_time[0]." 00:00:00"));
                $end_time = strtotime(trim($create_time[1]." 23:59:59"));
                $where['create_time'] = ['between',[$start_time,$end_time]];
            }

            $count = model('AdminUserAction')
                   ->where($where)
                   ->count();
            $result = model('AdminUserAction')
                    ->where($where)
                    ->order('create_time desc')
                    ->page($page, $pageSize)
                    ->select();
            $this->assign("is_admin", $is_admin);

            $totalRow['era'] = [];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     * 
     * 删除日志
     * 
     */
    public function del() {
        $action_id = input('post.action_id');
        $res = model('AdminUserAction')->where(array('action_id' => $action_id))->delete();
        if ($res === false) {
            return $this->ajaxError('操作失败');
        } else {
            return $this->ajaxSuccess('操作成功');
        }
    }

    /**
     * 
     * 批量删除日志
     */
    public function batchDelete()
    {
        $id = rtrim(input('post.id/s'),',');
        $arrId = explode(',', $id);

        $ids = [];
        foreach ($arrId as $val) {
            $data = model('AdminUserAction')->where('action_id', $val)->find();
            if($data){
                $ids[] = $val;
            }
        }

        if(empty($ids))
        {
            return $this->ajaxError('操作失败');
        }else{
            model('AdminUserAction')->where('action_id', 'in', $ids)->delete();
            return $this->ajaxSuccess('批量删除成功');
        }
    }
}