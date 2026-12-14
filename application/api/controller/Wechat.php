<?php

namespace app\api\controller;

use think\Cache;
use think\Db;
use app\common\HttpCurl;
use wechat\WXBizDataCrypt;

class Wechat
{
    //这里填写的是小程序的APP_ID和APP_SECRET
    //该参数可用做开发
    const WX_APP_ID = "wx86832420e1ce88de";
    const WX_APP_SECRET = "bc939591f734c87194616f8625f1d862";

    /**
     * 微信小程序--获取openID
     */
    public function getOpenId()
    {
        $code = input('post.code/s');

        $url = "https://api.weixin.qq.com/sns/jscode2session?appid=" . self::WX_APP_ID . "&secret=" . self::WX_APP_SECRET . "&js_code=" . $code . "&grant_type=authorization_code";
        $res = json_decode(HttpCurl::curlRequest($url), true);

        if (empty($res['errcode'])) {
            $openid = $res['openid'];
            //缓存sessionKey，键是openid，值是sessionKey
            Cache::set($res['openid'], $res['session_key']);
            $needAddWx = 1;
            $needBindMobile = 1;
            $user_info = [];
            $wx = model('WxUser')->get(['openid' => $openid]);
            if (!empty($wx)) {
                $needAddWx = 0;

                $user = model('User')->get(['openid' => $openid]);
                if (!empty($user) && $user['status'] == 1) {
                    $needBindMobile = 0;
                    $headimg = strpos($user['headimg'], 'http') !== false ? $user['headimg'] : config('API_URL') . $user['headimg'];
                    $user_info = ['user_id' => $user['user_id'], 'mobile' => $user['mobile'], 'nickname' => $user['nickname'], 'headimg' => $headimg];
                }
            }

            return json(['openid' => $openid,'neddAddWx' => $needAddWx, 'needBindMobile' => $needBindMobile, 'user_info' => $user_info]);
        } else {
            return json(['errcode' => $res['errcode'], 'errmsg' => $res['errmsg']]);
        }

        return json($res);
    }

    /**
     * 微信小程序--写入用户数据
     */
    public function addUserInfo()
    {
        if (empty(input('post.'))) {
            return ajaxError('数据错误');
        }

        $openid = input("post.openid/s");

        if (empty($openid)) {
            return ajaxError('openid不能为空');
        }

        $code = input('post.code', '', 'trim');
        if (!$code) {
            return ajaxError("登陆code不能为空");
        }

        $iv = input('post.iv', '', 'trim');//微信获取手机号接口，得到的加密算法初始向量
        if (!$iv) {
            return ajaxError("获取手机号加密算法的初始向量不能为空");
        }
        //特别注意：原始数据rawData必须/s（匹配所有空格），因为原始数据中包含空格，否则会签名检验不成功
        $rawData = input('post.rawData/s');
        if (!$rawData) {
            return ajaxError("原始数据不能为空");
        }

        $encryptedData = input('post.encryptedData', '', 'trim');//微信获取手机号接口，得到的原始数据
        if (!$encryptedData) {
            return ajaxError("加密数据不能为空");
        }

        //获取缓存中的sessionKey，键是openid，值是sessionKey
        $session_key = Cache::get($openid);
        if (!$session_key) {
            return ajaxError("session_key不能为空");
        }
        $signature2 = sha1($rawData . $session_key);
        if ($signature2 != input('post.signature')) {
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
            $mobile = $data['purePhoneNumber'];
        } else {
            return ajaxError("错误代码:" . $errCode);
        }

        $mobileinfo = model('User')->get(['mobile' => $mobile]);
        if (!empty($mobileinfo)) {
            return ajaxError("手机号已被绑定");
        }

        $user = model('WxUser')->get(['openid' => $openid]);
        if (empty($user)) {
            Db::startTrans();
            try {
                $data = [];
                $data['openid'] = $openid;
                $data['nickname'] = input("post.nickName") ? input("post.nickName") : '';
                $data['sex'] = input("post.gender/d") ? input("post.gender/d") : 0;
                $data['headimg'] = input("post.avatarUrl/s") ? input("post.avatarUrl/s") : '';
                $data['country'] = input("post.country/s") ? input("post.country/s") : '';
                $data['province'] = input("post.province/s") ? input("post.province/s") : '';
                $data['city'] = input("post.city/s") ? input("post.city/s") : '';
                $data['create_time'] = time();
                model('WxUser')->save($data);

                $user = [];
                $user['openid'] = $openid;
                $user['mobile'] = $mobile;
                $user['nickname'] = input("post.nickName") ? input("post.nickName") : '';
                $user['headimg'] = input("post.avatarUrl/s") ? input("post.avatarUrl/s") : '';
                $user['sex'] = input("post.gender/d") ? input("post.gender/d") : 0;
                $user['rec_code'] = rand(100000, 999999);
                $user['status'] = 1;
                $user['create_time'] = time();
                $user['last_login_time'] = time();
                model("User")->save($user);
                $user_id = model('User')->user_id;

                Db::commit();
                return ajaxSuccess("操作成功", 1, ['user_id' => $user_id]);
            } catch (\Exception $e) {
                Db::rollback();
                return ajaxError("操作失败" . $e->getMessage());
            }
        } else {
            $myinfo = model('User')->where(['openid' => $openid])->find();
            model('User')->save(['mobile' => $mobile, 'last_login_time'=>time()], ['openid' => $openid]);
            return ajaxSuccess("操作成功", 1, ['user_id' => $myinfo['user_id'], 'headimg' => $myinfo['headimg'], 'nickname' => $myinfo['nickname'], 'mobile' => $myinfo['mobile']]);
        }
    }

}
