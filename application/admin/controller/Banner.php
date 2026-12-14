<?php
/**
 * Created by PhpStorm.
 * User: hutuo
 * Date: 2018/11/13
 * Time: 09:21
 */

namespace app\admin\controller;

class Banner extends Base {

	/**
	 * 
	 * 列表
	 * 
	 */
    public function index() {
    	if ($this->request->isGet()) {
            $this->assign('status', \app\common\datas\Banner::$_banner['status']);
	        return $this->fetch("Banner/index");
    	}
    }

    //ajax请求
    public function ajaxGetIndex(){
        if ($this->request->isGet()) {
            $page = input('get.page', 1, 'trim');
            $pageSize = input('get.limit', 20, 'trim');

            $where = [];

            $count = model('Banner')
                ->where($where)
                ->count();
            $result = model('Banner')
                ->where($where)
                ->order('banner_id desc')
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
                    $result[$key]['status'] = isset(\app\common\datas\Banner::$_banner['status'][$value['status']]) ? \app\common\datas\Banner::$_banner['status'][$value['status']] : '';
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
            $banner_title = input('post.banner_title', '', 'trim');
            $banner_faith = input('post.banner_faith', '', 'trim');
            $banner_profile= input('post.banner_profile', '', 'trim');
            $url = input('post.url', '', 'trim');
            $banner_caption = input('post.banner_caption', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');
            $image_url_mobile = input('post.image_url_mobile', '', 'trim');
            $video_url = input('post.video_url', '', 'trim');

            if (!$image_url || !$video_url) {
                return $this->ajaxError("广告封面或视频不能为空");
            }
            
            $count = model('Banner')->where(['banner_title'=>$banner_title])->find();
            if ($count) {
//            	return $this->ajaxError("标题已存在,请重新填写");
            }
            $data = [];
            $data['banner_title'] = $banner_title;
            $data['banner_faith'] = $banner_faith;
            $data['banner_profile'] = $banner_profile;
            $data['url'] = $url;
            $data['banner_caption'] = $banner_caption;
            $data['image_url'] = $image_url;
            $data['image_url_mobile'] = $image_url_mobile;
            $data['video_url'] = $video_url;

            $res = model('Banner')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            return $this->fetch("Banner/add");
        }
    }

    /**
     * 
     * 状态
     * 
     */
    public function status() {
    	if ($this->request->isPost()) {
    		$banner_id = input('post.banner_id', '', 'trim');
    		
    		$count = model('Banner')->where('banner_id', $banner_id)->find();
    		if (empty($count)) {
    			return $this->ajaxError("参数非法");
    		}

    		if (!$count['video_url'] || !$count['image_url']) {
                return $this->ajaxError("广告封面或视频不能为空");
            }

    		$banner_info = model('Banner')->where(['status'=>0, 'banner_id'=>['<>', $banner_id]])->find();
    		if (!empty($banner_info)) {
//                return $this->ajaxError("已有其它广告状态为开启，请关闭后再开启该广告");
            }

    		$status = $count['status'] == 0 ? 1 : 0;
    		
    		$res = model('Banner')->save(['status'=>$status],['banner_id'=>$banner_id]);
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
            $banner_id = input('get.banner_id', '0', 'trim');
            $detail = model('Banner')->where('banner_id',$banner_id)->find();
            return $this->fetch("Banner/add", ['detail'=>$detail]);
        } elseif ($this->request->isPost()) {
        	$id = input('post.banner_id', '0', 'trim');
            $banner_title = input('post.banner_title', '', 'trim');
            $banner_faith = input('post.banner_faith', '', 'trim');
            $banner_profile= input('post.banner_profile', '', 'trim');
            $url = input('post.url', '', 'trim');
            $banner_caption = input('post.banner_caption', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');
            $image_url_mobile = input('post.image_url_mobile', '', 'trim');
            $video_url = input('post.video_url', '', 'trim');
            
            $row = model("Banner")->where(['banner_id'=>$id])->find();
            if ($row['banner_title'] != $banner_title) {
                $count = model('Banner')->where(['banner_title'=>$banner_title])->find();
	            if ($count) {
	            	return $this->ajaxError("标题已存在,请重新填写");
	            }            	
            }

            if (!$image_url || !$video_url) {
                return $this->ajaxError("广告封面或视频不能为空");
            }

            $data = [];
            $data['banner_id'] = $id;
            $data['banner_title'] = $banner_title;
            $data['banner_faith'] = $banner_faith;
            $data['banner_profile'] = $banner_profile;
            $data['url'] = $url;
            $data['banner_caption'] = $banner_caption;
            $data['image_url'] = $image_url;
            $data['image_url_mobile'] = $image_url_mobile;
            $data['video_url'] = $video_url;

            $res = model('Banner')->save($data,['banner_id'=>$data['banner_id']]); 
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