<?php

namespace app\index\controller;


class Index extends Base
{
    function index(){
        $banner = $this->banner();
        $banner_single = $this->banner_single();
        $advantage = $this->advantage();
        $product_hit = $this->productHit();
        $contact = $this->contact();
        return $this->fetch("Index/index", ['banner'=>$banner, 'banner_single'=>$banner_single, 'advantage'=>$advantage, 'product_hit'=>$product_hit, 'contact'=>$contact]);
    }

    function banner2() {
        $banner = model('Banner')->where(['status'=>0])->select();
        return $banner;
    }
    function banner()
    {
        // 获取所有启用的 Banner（按 banner_id 升序）
        $bannerList = model('Banner')
            ->where(['status' => 0])
            ->order('banner_id', 'desc')
            ->select();

        // 判断数据集是否为空（TP5.0 支持 isEmpty()）
        if (empty($bannerList)) {
            return [];
        }

        // 转为数组方便操作
        $bannerList = collection($bannerList)->toArray();

        $isMobile = isMobileDevice();
        foreach ($bannerList as &$item) {
            if ($isMobile) {
                // 移动端：如果有移动专用图，则覆盖 image_url
                if (!empty($item['image_url_mobile'])) {
                    $item['image_url'] = $item['image_url_mobile'];
                }
            }
            // 无论 PC 还是移动端，都移除 image_url_mobile 字段
            unset($item['image_url_mobile']);
        }
        // 解除引用，避免后续意外修改
        unset($item);

        return $bannerList;
    }
    function banner_single() {
        $banner = model('Banner')->where(['status'=>0])->find();
        return $banner;
    }

    function advantage() {
        $advantage = model('Advantage')->where(['status'=>0])->limit(0,6)->select();
        return $advantage;
    }

    function productHit() {
        $product_list = model('ProductSpecs')->where(['is_hit'=>0])->limit(0, 6)->order('sort desc,specs_id desc')->select();
        return $product_list;
    }

    function contact() {
        $config = model('SystemConfig')->find();
        $site_phone = explode(',', $config['site_phone']);
        $site_email = explode(',', $config['site_email']);
        $site_whatsapp = explode(',', $config['site_whatsapp']);
        $site_facebook = explode(',', $config['site_facebook']);
        return [
            'site_phone'     => $site_phone,
            'site_email'     => $site_email,
            'site_whatsapp'  => $site_whatsapp,
            'site_instagram' => ['instagram_name'=>$config['site_instagram'], 'instagram_image'=>'/static/index/images/Instagram.jpg'],
            'site_facebook'  => $site_facebook
        ];
    }
}

