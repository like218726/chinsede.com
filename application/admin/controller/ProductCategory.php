<?php

#产品分类控制器
namespace app\admin\controller;


class ProductCategory extends Base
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
            return $this->fetch("ProductCategory/index");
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
            $category_name = input('get.category_name', '', 'trim');
            $status = input('get.status', '', 'trim');

            $where = [];
            if ($category_name != '') {
                $where['category_name'] = $category_name;
            }
            if ($status != '') {
                $where['status'] = $status;
            }

            $count = model('ProductCategory')
                ->where($where)
                ->count();
            $result = model('ProductCategory')
                ->where($where)
                ->page($page, $pageSize)
                ->order('category_id desc')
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
                    $result[$key]['status'] = isset(\app\common\datas\Product::$_product_category['status'][$value['status']]) ? \app\common\datas\Product::$_product_category['status'][$value['status']] : '';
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
            $res = model('ProductCategory')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $code = GetCode(model('ProductCategory'), 'CH', 'category_id');
            return $this->fetch("ProductCategory/add", ['code'=>$code]);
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
            $category_id = input('get.category_id' , '0', 'trim');
            $listInfo = model('ProductCategory')->where(['category_id'=>$category_id])->find();
            return $this->fetch("ProductCategory/add",["detail"=>$listInfo]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            $res = model('ProductCategory')->save($postData, ['category_id'=>$postData['category_id']]);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 状态
     * @param int category_id 分类ID
     * @return boolean
     *
     */
    public function status() {
        if ($this->request->isPost()) {
            $category_id = input('post.category_id', '0', 'trim');
            $banner_category_info = model('ProductCategory')->where(['category_id' => $category_id])->find();
            if (empty($banner_category_info)) {
                return $this->ajaxError('参数非法');
            }
            $data = [];
            $data['status'] = $banner_category_info['status'] == 1 ? 2 : 1;
            $res = model('ProductCategory')->save($data, ['category_id' => $category_id]);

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
            $category_id = input('post.category_id', '0', 'trim');
            $row = model('ProductCategory')->where('category_id', $category_id)->find();
            if ($row === false) {
                return $this->ajaxError('参数非法');
            }

            if ($row['status'] == 1) {
                return $this->ajaxError('该分类还在使用中，不允许删除');
            }

            $childNum = model('ProductCategory')->where('parent_id', $category_id)->find();
            if ($childNum) {
                return $this->ajaxError("当前产品分类存在产品,不可以被删除!");
            }

            $res = model('ProductCategory')->where('category_id', $category_id)->delete();
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }
}