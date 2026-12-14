<?php


namespace app\api\controller;


use think\Cache;

class BuildTokenQy
{
    protected $_APP_ID = "wxd040a6bfa50fe7e2";
    protected $_APP_SECERT = "49acfd4c59228fc0168bde078fb10676";
    protected $expires = 86400;

    public function getAccessToken()
    {
        $postData = input('post.');

        if (empty($postData['app_id'])) {
            return ajaxError('缺少企业微信app_id', -1801);
        }

        if ($postData['app_id'] != $this->_APP_ID) {
            return ajaxError('企业微信app_id非法', -1802);
        }

        if (empty($postData['signature'])){
            return ajaxError('缺少企业微信签名', -1803);
        }

        if (empty($postData['user_id'])){
            return ajaxError('缺少管理员id', -1804);
        }

        $signature = $postData['signature'];
        unset($postData['signature']);
        $sign = $this->getAuthToken($this->_APP_SECERT, $postData);
        if ($sign !== $signature) {
            return ajaxError('身份令牌验证失败！服务器signature: '.$sign.', 您的signature: '.$signature, -1805);
        }

        $accessToken = Cache::get("CTOKEN_".$postData['user_id']);
        if ($accessToken) {
            Cache::clear("CTOKEN_".$postData['user_id']);
        }

        $accessToken = md5($this->_APP_ID.$this->_APP_SECERT.$postData['user_id'].rand(100000,999999));
        Cache::set("TOKEN_".$postData['user_id'], $accessToken, $this->expires);

        $return['access_token'] = $accessToken;
        $return['expires_in'] = $this->expires;

        return json($return);
    }


    /**
     * 根据AppSecret和数据生成相对应的身份认证秘钥
     * @param $appSecret
     * @param $data
     * @return string
     */
    public function getAuthToken( $appSecret, $data ){
        if(empty($data)){
            return '';
        }else{
            $preArr = array_merge($data, array('app_secret' => $appSecret));
            ksort($preArr);
            $preStr = http_build_query($preArr);
            return md5($preStr);
        }
    }
}