<?php


namespace app\api\controller;


use app\common\HttpCurl;
use think\Cache;
use think\Controller;
use think\Db;
use wechat\WXBizDataCrypt;

class QyWechat extends Controller
{
    //这里填写的是当前绑定在企业微信中的小程序的APP_ID和APP_SECRET
    const WX_APP_ID = "wxd040a6bfa50fe7e2";
    const WX_APP_SECRET = "49acfd4c59228fc0168bde078fb10676";
    //企业微信企业后台--企业ID
    private $corpid = "ww50c56488ac473219";
    //企业微信企业后台--小程序应用秘钥（非企业微信企业秘钥）
    private $corpsecret = "DPD3uEwCbbPyjsCnI4zMdT8KzKiWpRxe6856pqyuDZ0";
    private $access_token = "";
    private $js_code = "";
    private $authorization_code = "authorization_code";

    /**
     * 获取access_token
     */
    public function getAccessToken()
    {
        if ($this->request->isGet()) {
            $url = "https://qyapi.weixin.qq.com/cgi-bin/gettoken?corpid=" . $this->corpid . "&corpsecret=" . $this->corpsecret;
            $res = json_decode(HttpCurl::curlRequest($url), true);
            if (isset($res['access_token'])) {
                //将access_token插入缓存中
                $expires = 86400;//缓存时间设置为一天
                Cache::set($this->corpid, $res['access_token'], $expires);
                //将access_token插入数据库
                $token = model('AccessToken')->where(['corpid' => $this->corpid])->find();
                if ($token) {
                    $data = [
                        'id' => $token['id'],
                        'access_token' => $res['access_token'],
                    ];
                    model('AccessToken')->save($data, ['id' => $token['id']]);
                } else {
                    model('AccessToken')->save(['corpid' => $this->corpid, 'access_token' => $res['access_token']]);
                }
            }
            $data = [$res, self::WX_APP_ID, self::WX_APP_SECRET];
            return json($data);
        }
    }

    /**
     * 获取userid、session_key
     */
    public function getSessionKey()
    {
        if ($this->request->isGet()) {
            $this->js_code = input('get.code', '', 'trim');
            $this->access_token = model('AccessToken')->where(['corpid' => $this->corpid])->value('access_token');
            $url = "https://qyapi.weixin.qq.com/cgi-bin/miniprogram/jscode2session?access_token=" . $this->access_token . "&js_code=" . $this->js_code . "&grant_type=" . $this->authorization_code;
            $res = json_decode(HttpCurl::curlRequest($url), true);
            return json($res);
        }
    }

    /**
     * 获取企业微信用户信息
     */
    function get_user_info($access_token, $userid)
    {
        $url = "https://qyapi.weixin.qq.com/cgi-bin/user/get?access_token=" . $access_token . "&userid=" . $userid;
        $res = json_decode(HttpCurl::curlRequest($url), true);
        return $res;
    }

    /**
     * 保存用户信息
     */
    public function saveUserInfo()
    {
        if (empty(input('post.'))) {
            return ajaxError('数据错误');
        }

        $userid = input("post.userid/s");
        if (empty($userid)) {
            return ajaxError('userid不能为空');
        }

        $code = input('post.code', '', 'trim');
        if (!$code) {
            return ajaxError("登陆code不能为空");
        }

        $iv = input('post.iv', '', 'trim');//加密算法初始向量
        if (!$iv) {
            return ajaxError("加密算法的初始向量不能为空");
        }

        $rawData = input('post.rawData', '', 'trim');//不包括敏感信息的原始数据字符串，用于计算签名
        if (!$rawData) {
            return ajaxError("原始数据不能为空");
        }

        $encryptedData = input('post.encryptedData', '', 'trim');//包括敏感数据在内的完整用户信息的加密数据
        if (!$encryptedData) {
            return ajaxError("加密数据不能为空");
        }

        $session_key = input('post.session_key');
        if (!$session_key) {
            return ajaxError("session_key不能为空");
        }
        $signature = sha1($rawData . $session_key);
        if ($signature != input('post.signature/s')) {
            return ajaxError("签名非法");
        }

        Vendor("wechat.wxBizDataCrypt");

        $pc = new WXBizDataCrypt(self::WX_APP_ID, $session_key);
        $errCode = $pc->decryptData($encryptedData, $iv, $data);
        //其中$data包含用户的所有数据

        $mobile = '';
        if ($errCode == 0) {
            $data = json_decode($data, true);//解密后的手机号信息
            if (self::WX_APP_ID != $data['watermark']['appid']) {
                return ajaxError("appId不一致");
            }
//            $mobile = $data['purePhoneNumber'];
        } else {
            return ajaxError("错误代码:" . $errCode);
        }

        $mobileinfo = model('User')->get(['mobile' => $mobile]);
        if (!empty($mobileinfo)) {
            return ajaxError("手机号已被绑定");
        }

        $user = model('QyWxUser')->get(['userid' => $userid]);
        $assess_token = model('AccessToken')->where(['corpid' => $this->corpid])->value('access_token');
        $qyUser = $this->get_user_info($assess_token, $userid);
        if (empty($user)) {
            Db::startTrans();
            try {
                $data = [];
                $data['userid'] = $userid;
                $data['nickname'] = input("post.name") ? input("post.name") : '';
                $data['sex'] = input("post.gender/d") ? input("post.gender/d") : 0;
                $data['headimg'] = input("post.avatar") ? input("post.avatar") : '';//头像
                $data['qrCode'] = input("post.qrCode") ? input("post.qrCode") : '';//企业成员个人二维码
                $data['mobile'] = $qyUser['mobile'];//手机号
                $data['position'] = $qyUser['position'];//职位
                $data['create_time'] = time();
                model('QyWxUser')->save($data);

                $adminUser = [];
                $adminUser['userid'] = $userid;
                $adminUser['nickname'] = input("post.name") ? input("post.name") : '';//用户真实姓名
                $adminUser['sex'] = input("post.gender/d") ? input("post.gender/d") : 0;
                $adminUser['headimg'] = input("post.avatar") ? input("post.avatar") : '';//头像
                $adminUser['qrCode'] = input("post.qrCode") ? input("post.qrCode") : '';//企业成员个人二维码
                $adminUser['username'] = $userid;//默认用户登录名称为企业微信userid
                $adminUser['mobile'] = $qyUser['mobile'];//手机号
                $adminUser['position'] = $qyUser['position'];//职位
                $adminUser['groupId'] = 21;//默认首次注册进来对应的后台管理角色（无后台任何操作权限，需管理员分配）
                $adminUser['apiId'] = 2;//默认首次注册进来对应的企业微信接口操作角色（无后台任何操作权限，需管理员分配）
                $adminUser['password'] = user_md5("123456");//默认后台账号密码为123456
                $adminUser['regTime'] = time();//注册时间
                $id = model("AdminUser")->insertGetId($adminUser);

                //当前用户角色ID
                $apiID = $adminUser['apiId'];
                //当前用户角色名称
                $apiID_name = \app\common\datas\QyUser::$_qy_user['apiID_name'][$apiID];
                //当前用户角色对应的接口权限列表
                $urlList = model('ApiRule')->field('url')->where(['groupId' => $apiID])->select();

                Db::commit();
                return ajaxSuccess("操作成功", 1,
                    [
                        'user_id' => $id,//用户ID
                        'apiID' => $apiID,//用户角色ID
                        'apiID_name' => $apiID_name,//用户角色名称
                        'urlList' => $urlList//用户角色对应的接口权限列表
                    ]);
            } catch (\Exception $e) {
                Db::rollback();
                return ajaxError("操作失败" . $e->getMessage());
            }
        } else {
            $myinfo = model('AdminUser')->where(['userid' => $userid])->find();
            $update = [];
            $update['id'] = $myinfo['id'];
            $update['userid'] = $userid;
            $update['updateTime'] = time();

            model('AdminUser')->save($update, ['id' => $update['id']]);

            //当前用户角色ID
            $apiID = $myinfo['apiId'];
            //获取api角色名称
            $apiID_name = explode(',',$apiID);
            $A = [];
            foreach ($apiID_name as $k => $v){
                $cname = model('ApiAuth')->getApiName($v);
                $cname = array_values($cname);//只获取数组值
                $cname = join(',',$cname);//去下标
                array_push($A,$cname);//放到新数组中
            }
            $A=join(',',$A);//再去下标，得到字符串
            $apiID_name = $A;//放到当前循环中
            //当前用户角色对应的接口权限列表
            $urlList = model('ApiRule')->field('url')->where(['groupId'=>['in',$apiID]])->select();

            return ajaxSuccess("操作成功", 1,
                [
                    'user_id' => $myinfo['id'],//用户ID
                    'nickname' => $myinfo['nickname'],//用户昵称
                    'apiID' => $apiID,//用户角色ID
                    'apiID_name' => $apiID_name,//用户角色名称
                    'urlList' => $urlList//用户角色对应的接口权限列表
                ]);
        }
    }


}