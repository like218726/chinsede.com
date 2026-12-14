<?php
/**
 * Created by PhpStorm.
 * User: hutuo
 * Date: 2018/11/02
 * Time: 09:21
 */

namespace app\api\controller;

use think\Cache;
use think\Controller;
use think\Request;

class BaseQy extends Controller
{

    protected $_weburl = '';
    protected $_uid = 1;
    protected $url = '';

    public function _initialize()
    {
        parent::_initialize();

        header('Access-Control-Allow-Origin: *');
        header('Access-Control-Allow-Methods: GET, POST, PUT,DELETE,OPTIONS');
        header("Access-Control-Allow-Headers:x-foo, x-requested-with, Content-Type, MUserAgent, MToken, UID,mid,token");


        $header = Request::instance()->header();

        if (empty($header['uid'])) {
            ajaxError('请登录企业微信', -1200)->send();
            exit;
        } else {
            $this->_uid = $header['uid'];
        }

        //校验token合法性
        if (empty($header['token'])) {
            ajaxError('企业微信TOKEN信息不存在', -1901)->send();
            exit;
        }

        $accessToken = Cache::get("TOKEN_" . $this->_uid);

        if (empty($accessToken)) {
            ajaxError('请获取企业微信TOKEN信息', -1902)->send();
            exit;
        }

        if ($accessToken != $header['token']) {
            ajaxError('TOKEN失效，请重新获取：服务端token: ' . $accessToken . " header Token: " . $header['token'], -1903)->send();
            exit;
        }
        $this->_weburl = "http://" . $_SERVER['HTTP_HOST'];
        $this->iniSystem();
    }

    /**
     * 获取文件路径
     * @param $path文件路径
     */
    public function getFile($path)
    {

        return $path ? $this->_weburl . $path : '';
    }

    /**
     * @param $json
     * @return mixed
     *
     */
    function get_img_json_url($json)
    {

        $http = '';
        if ((!empty($_SERVER['REQUEST_SCHEME']) && $_SERVER['REQUEST_SCHEME'] == 'https') || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] == 'on') || (!empty($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == '443')) {

            $http = 'https';

        } else {

            $http = 'http';

        }
        $host = $http . '://' . $_SERVER["SERVER_NAME"];
        $str_json = json_encode($json);
        $str_json = str_replace('\/ueditor\/php\/upload', $host . '\/ueditor\/php\/upload', $str_json);
        return json_decode($str_json, true);
    }

    private function iniSystem()
    {
        $request = Request::instance();
        $this->url = '/'.$request->controller() . '/' . $request->action();
        if ($this->url == '') {
            $this->url = '/'.$request->controller() . '/' . $request->action();
        }
        $this->checkRule();
    }

    /**
     *
     * 检测权限
     *
     */
    private function checkRule() {
            $authObj = new AuthQy();
            $check = $authObj->check(strtolower($this->url), $this->_uid);
            if (!$check) {
                return ajaxError('没有权限',0);
        }
    }


}