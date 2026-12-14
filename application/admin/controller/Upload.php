<?php
namespace app\admin\controller;

class Upload extends Base{
	
	/**
	 * 
	 * 图片上传
	 * 
	 */
    public function image()
    {
    	$row = model('AdminUser')->get(['admin_id'=>session(config('cache.prefix').'uid_'.$this->uid)]);
    	
    	$rule = model('AuthRule')->where(['url'=>'Upload/image', 'group_id'=>$row['group_id']])->select();
    	if (!$rule) {
			$res = [
                'type'=>0,
                'msg'=>'没有权限',
            ];
            echo json_encode($res); exit;
    	} else {
    		$auth_rule = [];
    		foreach ($rule as $k=>$v) {
    			$auth_rule[$k] = $v['group_id'];
    		}
    		if (!in_array($row['group_id'], $auth_rule)) {
	 			$res = [
	                'type'=>0,
	                'msg'=>'没有权限',
	            ];
	            echo json_encode($res); exit; 			
    		}
    	}
    	
    	// 获取表单上传文件 例如上传了001.jpg
		$file = request()->file('file'); 
		// 移动到框架应用根目录/public/uploads/ 目录下
		$info = $file->validate(['size'=>52428800,'ext'=>'jpg,png,gif,jpeg'])->move(ROOT_PATH . 'public' . DS . 'Uploads');
		if($info){
			// 成功上传后 获取上传信息		
            $res = [
                'type'=>1,
                'msg'=>'success',
                'image_path'=> '/Uploads/'.str_replace("\\", "/", $info->getSaveName()),
            ];
            echo json_encode($res);						
			
		}else{
			$res = [
                'type'=>0,
                'msg'=>$file->getError()
            ];
             echo json_encode($res);	
		}
        
    }
    
    /**
     * 
     * 视频上传
     * 
     */
    public function video() {

        $row = model('AdminUser')->get(['admin_id'=>session(config('cache.prefix').'uid_'.$this->uid)]);

        $rule = model('AuthRule')->where(['url'=>'Upload/video', 'group_id'=>$row['group_id']])->select();
    	if (!$rule) {
			$res = [
                'type'=>0,
                'msg'=>'没有权限',
            ];
            echo json_encode($res); exit;
    	} else {
    		$auth_rule = [];
    		foreach ($rule as $k=>$v) {
    			$auth_rule[$k] = $v['group_id'];
    		}
    		if (!in_array($row['group_id'], $auth_rule)) {
	 			$res = [
	                'type'=>0,
	                'msg'=>'没有权限',
	            ];
	            echo json_encode($res); exit; 			
    		}
    	}    	
    	
    	$file = request()->file('file');    	
		// 移动到框架应用根目录/public/uploads/ 目录下
		$info = $file->validate(['size'=>104857600,'ext'=>'mp4'])->move(ROOT_PATH . 'public' . DS . 'Uploads');

		if($info){ 							
			// 成功上传后 获取上传信息		
            $res = [
                'type'=>1,
                'msg'=>'success',
                'video_path'=> '/Uploads/'.str_replace("\\", "/", $info->getSaveName()),
            ];
            echo json_encode($res);									
		}else{
			$res = [
                'type'=>0,
                'msg'=>$file->getError()
            ];
             echo json_encode($res);	
		}    	
    }

    /**
     *
     * 音频上传
     *
     */
    public function audio() {

        $row = model('AdminUser')->get(['admin_id'=>session(config('cache.prefix').'uid_'.$this->uid)]);

        $rule = model('AuthRule')->where(['url'=>'Upload/audio', 'group_id'=>$row['group_id']])->select();
        if (!$rule) {
            $res = [
                'type'=>0,
                'msg'=>'没有权限',
            ];
            echo json_encode($res); exit;
        } else {
            $auth_rule = [];
            foreach ($rule as $k=>$v) {
                $auth_rule[$k] = $v['group_id'];
            }
            if (!in_array($row['group_id'], $auth_rule)) {
                $res = [
                    'type'=>0,
                    'msg'=>'没有权限',
                ];
                echo json_encode($res); exit;
            }
        }

        $file = request()->file('file');
        // 移动到框架应用根目录/public/uploads/ 目录下
        $info = $file->validate(['size'=>104857600,'ext'=>'mp3'])->move(ROOT_PATH . 'public' . DS . 'Uploads');

        if($info){
            // 成功上传后 获取上传信息
            $res = [
                'type'=>1,
                'msg'=>'success',
                'video_path'=> '/Uploads/'.str_replace("\\", "/", $info->getSaveName()),
            ];
            echo json_encode($res);
        }else{
            $res = [
                'type'=>0,
                'msg'=>$file->getError()
            ];
            echo json_encode($res);
        }
    }

    /**
     *
     * 文件上传
     *
     */
    public function file() {

        $row = model('AdminUser')->get(['admin_id'=>session(config('cache.prefix').'uid_'.$this->uid)]);

        $rule = model('AuthRule')->where(['url'=>'Upload/file', 'group_id'=>$row['group_id']])->select();
        if (!$rule) {
            $res = [
                'type'=>0,
                'msg'=>'没有权限',
            ];
            echo json_encode($res); exit;
        } else {
            $auth_rule = [];
            foreach ($rule as $k=>$v) {
                $auth_rule[$k] = $v['group_id'];
            }
            if (!in_array($row['group_id'], $auth_rule)) {
                $res = [
                    'type'=>0,
                    'msg'=>'没有权限',
                ];
                return json($res);
            }
        }

        $file = request()->file('file');
        if (!$file) {
            return json([
                'type' => 0,
                'msg' => '未接收到文件',
                'debug' => ['files' => $_FILES]
            ]);
        }
        // 移动到框架应用根目录/public/uploads/ 目录下
        $info = $file->validate(['size'=>104857600,'ext'=>'ico,pdf,doc,docx,xls,xlsx,ppt,pptx,txt,zip,rar'])->move(ROOT_PATH . 'public' . DS . 'Uploads');
        if (!$file) {
            return json([
                'type' => 0,
                'msg' => '未接收到文件',
                'debug' => ['files' => $_FILES]
            ]);
        }

        if($info){
            // 成功上传后 获取上传信息
            $res = [
                'type'=>1,
                'msg'=>'success',
                'file_path'=> '/Uploads/'.str_replace("\\", "/", $info->getSaveName()),
            ];
            echo json_encode($res);
        }else{
            $res = [
                'type'=>0,
                'msg'=>$file->getError(),
                'debug' => [
                    'file_name' => $_FILES['file']['name'] ? $_FILES['file']['name'] : '',
                    'file_type' => $_FILES['file']['type'] ? $_FILES['file']['type'] : '',
                    'file_size' => $_FILES['file']['size'] ? $_FILES['file']['size'] : 0,
                ]
            ];
            return json($res);
        }
    }
}