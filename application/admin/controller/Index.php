<?php

namespace app\admin\controller;

use think\Cache;

class Index extends Base {
	
	/**
	 * 
	 * 首页
	 * 
	 */
    public function index() {
        $isAdmin = isAdministrator(); 
        $list = array();
        $menuAll = $this->allMenu;

        foreach ($menuAll as $menu) {
            if ($menu['status'] == 0) {
                if ($isAdmin) {
                    $menu['url'] = $menu['url'] ? url($menu['url']) : '';
                    $list[] = $menu;
                } else {
                    $authObj = new Auth();
                    $authList = $authObj->getAuthList($this->uid);
                    if (in_array(strtolower($menu['url']), $authList) || $menu['url'] == '') {
                        $menu['url'] = $menu['url'] ? url($menu['url']) : '';
                        $list[] = $menu;
                    }
                }
            }
        } ;

        $list = listToTree($list);
        foreach ($list as $key => $item) {
            if(empty($item['_child']) && empty($item['url'])){
                unset($list[$key]);
            }
        }
        $list = formatTree($list);
        return $this->fetch("Index/index",["list"=>$list, 'username'=>$this->userInfo['username'], 'nickname'=>$this->userInfo['nickname']]);
    }
    
    /**
     * 
     * 欢迎页面
     * 
     */
    public function welcome(){

        $versions = getTXTFilePaths(APP_PATH.'common/version/detail');

        $version_array = array_column($versions, 'name');
        usort($version_array, function($a, $b) {
            // 去掉开头的 'V' 字符
            $aVer = ltrim($a, 1);
            $bVer = ltrim($b, 1);
            // version_compare($v1, $v2) 若 v1 > v2 返回正数，降序排列需交换参数位置
            return version_compare($bVer, $aVer);
        });
        $version_head = getTxtFileContents(APP_PATH.'common/version/subject', true, true, '|');
        $version_newest_detail = getTxtFileContents(APP_PATH.'common/version/detail', true, true, '|');
        return $this->fetch("Index/Welcome", [
            'username'=>$this->userInfo['username'],
            'nickname'=>$this->userInfo['nickname'],
            'version_list'=>$version_array,
            'version_subject_head' => array_shift($version_head[0]['content']),
            'version_subject_body' => array_slice($version_head[0]['content'], 1),
            'version_detail_head' => array_shift(end($version_newest_detail)['content']),
            'version_detail_body' => array_slice(end($version_newest_detail)['content'], 1),
        ]);
    }

    /**
     *  获取版本更新记录
     */
    public function getVersionDetail(){
        if ($this->request->isGet()) {
            $version = input('version', '', 'trim');
            if (empty($version)) {
                return json(['code' => 1, 'msg' => '版本参数缺失']);
            }

            // 安全过滤：只允许字母、数字、点、下划线、短横线（防止路径遍历）
            if (!preg_match('/^[a-zA-Z0-9._-]+$/', $version)) {
                return json(['code' => 1, 'msg' => '无效的版本号格式']);
            }

            // 构建文件路径（目录常量 APP_PATH 在 TP5 中已定义，末尾带分隔符）
            $filePath = APP_PATH . 'common/version/detail/' . $version . '.txt';

            // 检查文件是否存在
            if (!is_file($filePath)) {
                return json(['code' => 1, 'msg' => '版本文件不存在']);
            }

            // 读取文件内容
            $content = file_get_contents($filePath);
            if ($content === false) {
                return json(['code' => 1, 'msg' => '读取文件失败']);
            }

            // 按行分割，去除空行和前后空白
            $lines = explode("\n", $content);
            $lines = array_map('trim', $lines);
            $lines = array_filter($lines, function($line) {
                return $line !== '';
            });

            // 将每一行按竖线分割为字段数组
            $data = [];
            foreach ($lines as $line) {
                $fields = explode('|', $line);
                // 对每个字段去除前后空白
                $fields = array_map('trim', $fields);
                $data[] = $fields;
            }

            // 返回成功数据
            return json(['code' => 0, 'data' => $data]);
        }
    }
}