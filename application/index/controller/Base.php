<?php


namespace app\index\controller;


use think\Controller;

class Base extends Controller
{
    public function _initialize(){
        $config = model('SystemConfig')->find();
        $product_category = model('ProductCategory')->where(['status'=>1])->select();
        $this->assign('site_title', $config['site_title']);
        $this->assign('site_icon', $config['site_icon']);
        $this->assign('site_key', $config['site_key']);
        $this->assign('site_desc', $config['site_desc']);
        $this->assign('site_copyright', $config['site_copyright']);
        $this->assign('site_phone', $config['site_phone'] ? explode(',', $config['site_phone'])[0] : '');
        $this->assign('site_email', $config['site_email'] ? explode(',', $config['site_email'])[0] : '');
        $this->assign('site_whatsapp', $config['site_whatsapp'] ? explode(',', $config['site_whatsapp'])[0] : '');
        $this->assign('product_category', $product_category);
    }


    /**
     * Ajax正确返回，自动添加debug数据
     * @param $msg
     * @param array $data
     * @param int $code
     */
    public function ajaxSuccess( $msg, $code = 1, $data = array() ){
        $returnData = array(
            'code' => $code,
            'msg' => $msg,
            'data' => $data
        );
        if( !empty($this->debug) ){
            $returnData['debug'] = $this->debug;
        }
        return json($returnData);
    }

    /**
     * Ajax错误返回，自动添加debug数据
     * @param $msg
     * @param array $data
     * @param int $code
     */
    public function ajaxError( $msg, $code = 0, $data = array() ){
        $returnData = array(
            'code' => $code,
            'msg' => $msg,
            'data' => $data
        );
        if( !empty($this->debug) ){
            $returnData['debug'] = $this->debug;
        }

        return json($returnData);
    }
}