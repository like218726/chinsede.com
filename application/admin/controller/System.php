<?php

namespace app\admin\controller;

class System extends Base
{

    /**
     *
     * 列表
     *
     */
    public function index()
    {
        if ($this->request->isGet()) {
            $config = model('SystemConfig')->find()->toArray();
            $this->assign('config',$config);
            return $this->fetch('System/index');
        }
    }

    /**
     *
     * 保存
     *
     */
    public function save()
    {
        if ( $this->request->isPost() ) {
            $config = $this->request->post();
            unset($config['file']);
            if (empty($config['config_id'])){
                $res = model('SystemConfig')->add($config);
            } else {
                $res = model('SystemConfig')->update($config,array('config_id'=>$config['config_id']));
            }

            if ($res === false){
                return ajaxError('保存失败');
            }
            return ajaxSuccess('保存成功');
        }
    }

    /**
     * 
     * 清空缓存
     * 
     */
    public function clear()
    {
        if (delete_dir_file(CACHE_PATH) && delete_dir_file(TEMP_PATH)
        	&& delete_dir_file(LOG_PATH )) {
            return $this->success('清除缓存成功');
        } else {
            return $this->error('清除缓存失败');
        }  	
    }
}