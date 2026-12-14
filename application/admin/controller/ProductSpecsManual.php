<?php

#属性说明书控制器
namespace app\admin\controller;


class ProductSpecsManual extends Base
{

    /**
     * @action 获取列表
     * @param void
     * @return boolean
     *
     */
    public function index() {
        if ($this->request->isGet()) {
            $this->assign('status', \app\common\datas\Product::$_product_category['status']);
            return $this->fetch("ProductSpecsManual/index");
        }
    }

    /**
     * @action ajax请求
     * @param void
     * @return boolean
     *
     */
    public function ajaxGetIndex(){
        if ($this->request->isGet()) {
            $page = input('get.page', 1, 'trim');
            $pageSize = input('get.limit', 20, 'trim');
            $title = input('get.title', '', 'trim');
            $status = input('get.status', '', 'trim');
            $specs_code = input('get.specs_code', '', 'trim');

            $where = [];
            if ($title != '') {
                $where['title'] = ['like', '%'.$title.'%'];
            }
            if ($status != '') {
                $where['a.status'] = $status;
            }
            if ($specs_code != '') {
                $where['b.code'] = ['like', '%'.$specs_code.'%'];
            }
            $count = model('ProductSpecsManual')->alias('a')
                   ->join('ProductSpecs b', 'a.specs_id=b.specs_id', 'left')
                ->where($where)
                ->count();
            $result = model('ProductSpecsManual')->alias('a')
                ->join('ProductSpecs b', 'a.specs_id=b.specs_id', 'left')
                ->field('a.*,b.code as specs_code')
                ->where($where)
                ->page($page, $pageSize)
                ->order('manual_id desc')
                ->select();

            $status_on = 0;
            $status_off = 0;
            if (!empty($result)) {
                foreach ($result as $key=>$value) {
                    if ($value['status'] == 2) {
                        $status_off ++;
                    } else {
                        $status_on ++;
                    }
                    $result[$key]['status'] = isset(\app\common\datas\Product::$_product_specs_manual['status'][$value['status']]) ? \app\common\datas\Product::$_product_specs_manual['status'][$value['status']] : '';
                }
            }
            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     * @action 新增分类
     * @param string code 编码
     * @param string category_name 分类名称
     * @param int parent_id 上一级自增ID
     * @return boolean
     *
     */
    public function add() {
        if ($this->request->isPost()) {
            $data = input('post.');
            unset($data['file']);
            if (!$data['title']) {
                return $this->ajaxError('标题不能为空');
            }
            if (!$data['profile']) {
                return $this->ajaxError('简介不能为空');
            }
            if (!$data['file_url']) {
                return $this->ajaxError('说明书不能为空');
            }
            if (!$data['specs_id']) {
                return $this->ajaxError('所属规格不能为空');
            }
            $res = model('ProductSpecsManual')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $specs_id = model('ProductSpecs')->order('specs_id desc')->select();
            return $this->fetch("ProductSpecsManual/add", ['specs_id'=>$specs_id]);
        }
    }

    /**
     * @action 编辑分类
     * @param string code 编码
     * @param string category_name 分类名称
     * @param int parent_id 上一级自增ID
     * @return boolean
     *
     */
    public function edit() {
        if ($this->request->isGet()) {
            $manual_id = input('get.manual_id' , '0', 'trim');
            $listInfo = model('ProductSpecsManual')->where(['manual_id'=>$manual_id])->find();
            $specs_id = model('ProductSpecs')->order('specs_id desc')->select();
            return $this->fetch("ProductSpecsManual/add",["detail"=>$listInfo,'specs_id'=>$specs_id]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            unset($postData['file']);
            if (!$postData['title']) {
                return $this->ajaxError('标题不能为空');
            }
            if (!$postData['profile']) {
                return $this->ajaxError('简介不能为空');
            }
            if (!$postData['file_url']) {
                return $this->ajaxError('说明书不能为空');
            }
            if (!$postData['specs_id']) {
                return $this->ajaxError('所属规格不能为空');
            }

            $res = model('ProductSpecsManual')->save($postData, ['manual_id'=>$postData['manual_id']]);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 状态
     * @return boolean
     *
     */
    public function status() {
        if ($this->request->isPost()) {
            $manual_id = input('post.manual_id', '0', 'trim');
            $banner_category_info = model('ProductSpecsManual')->where(['manual_id' => $manual_id])->find();
            if (empty($banner_category_info)) {
                return $this->ajaxError('参数非法');
            }
            $data = [];
            $data['status'] = $banner_category_info['status'] == 0 ? 1 : 0;
            $res = model('ProductSpecsManual')->save($data, ['manual_id' => $manual_id]);

            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 删除分类
     * @param int category_id 分类ID
     * @return boolean
     *
     */
    public function del() {
        if ($this->request->isPost()) {
            $manual_id = input('post.manual_id', '0', 'trim');
            $row = model('ProductSpecsManual')->where('manual_id', $manual_id)->find();
            if ($row === false) {
                return $this->ajaxError('参数非法');
            }

            if ($row['status'] == 0) {
                return $this->ajaxError('该说明书还在使用中，不允许删除');
            }

            $res = model('ProductSpecsManual')->where('manual_id', $manual_id)->delete();
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }
}