<?php
/**
 * Created by PhpStorm.
 * User: hutuo
 * Date: 2018/11/13
 * Time: 09:21
 */

namespace app\admin\controller;

class Advantage extends Base {

	/**
	 * 
	 * 列表
	 * 
	 */
    public function index() {
    	if ($this->request->isGet()) {
            $this->assign('status', \app\common\datas\Banner::$_banner['status']);
	        return $this->fetch("Advantage/index");
    	}
    }

    //ajax请求
    public function ajaxGetIndex(){
        if ($this->request->isGet()) {
            $page = input('get.page', 1, 'trim');
            $pageSize = input('get.limit', 20, 'trim');

            $where = [];

            $count = model('Advantage')
                ->where($where)
                ->count();
            $result = model('Advantage')
                ->where($where)
                ->order('advantage_id desc')
                ->page($page, $pageSize)
                ->select();

            $status_on = 0;
            $status_off = 0;

            if (!empty($result)) {
                foreach ($result as $key=>$value) {
                    if ($value['status'] == 1) {
                        $status_off ++;
                    } else {
                        $status_on ++;
                    }
                    $result[$key]['status'] = isset(\app\common\datas\Advantage::$_advantage['status'][$value['status']]) ? \app\common\datas\Advantage::$_advantage['status'][$value['status']] : '';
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
            $advantage_title = input('post.advantage_title', '', 'trim');
            $advantage_profile= input('post.advantage_profile', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');

            if (!$image_url) {
                return $this->ajaxError("广告封面或视频不能为空");
            }
            
            $count = model('Advantage')->where(['advantage_title'=>$advantage_title])->find();
            if ($count) {
            	return $this->ajaxError("标题已存在,请重新填写");
            }
            $data = [];
            $data['advantage_title'] = $advantage_title;
            $data['advantage_profile'] = $advantage_profile;
            $data['image_url'] = $image_url;

            $res = model('Advantage')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            return $this->fetch("Advantage/add");
        }
    }

    /**
     * 
     * 状态
     * 
     */
    public function status() {
    	if ($this->request->isPost()) {
    		$advantage_id = input('post.advantage_id', '', 'trim');
    		
    		$count = model('Advantage')->where('advantage_id', $advantage_id)->find();
    		if (empty($count)) {
    			return $this->ajaxError("参数非法");
    		}

    		if (!$count['image_url']) {
                return $this->ajaxError("优势封面不能为空");
            }

    		$status = $count['status'] == 0 ? 1 : 0;
    		
    		$res = model('Advantage')->save(['status'=>$status],['advantage_id'=>$advantage_id]);
    	    if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }    		
    	}
    }
    
    /**
     * 
     * 编辑
     * 
     */
    public function edit() {
        if ($this->request->isGet()) {
            $advantage_id = input('get.advantage_id', '0', 'trim');
            $detail = model('Advantage')->where('advantage_id',$advantage_id)->find();
            return $this->fetch("Advantage/add", ['detail'=>$detail]);
        } elseif ($this->request->isPost()) {
        	$advantage_id = input('post.advantage_id', '0', 'trim');
            $advantage_title = input('post.advantage_title', '', 'trim');
            $advantage_profile= input('post.advantage_profile', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');

            $row = model("Advantage")->where(['advantage_id'=>$advantage_id])->find();
            if ($row['advantage_title'] != $advantage_title) {
                $count = model('Advantage')->where(['advantage_title'=>$advantage_title])->find();
	            if ($count) {
	            	return $this->ajaxError("标题已存在,请重新填写");
	            }            	
            }

            if (!$image_url) {
                return $this->ajaxError("优势封面不能为空");
            }

            $data = [];
            $data['advantage_id'] = $advantage_id;
            $data['advantage_title'] = $advantage_title;
            $data['advantage_profile'] = $advantage_profile;
            $data['image_url'] = $image_url;

            $res = model('Advantage')->save($data,['advantage_id'=>$data['advantage_id']]);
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
     * 删除
     * 
     */
    public function del() {
    	if ($this->request->isPost()) {
    	    $banner_id = input('post.banner_id', '0', 'trim');
			$result = model('Banner')->get(['banner_id'=>$banner_id]);
	        if (!$result) {
	        	return $this->ajaxError('参数非法');
	        }

	        if ($result['status'] == 0) {
                return $this->ajaxError('该广告状态已开启，不允许删除');
            }

	        $res = model('Banner')->where(array('banner_id' => $banner_id))->delete();
	        if ($res === false) {
	            return $this->ajaxError('操作失败');
	        } else {
	            return $this->ajaxSuccess('操作成功');
	        }   		
    	}
    }
}