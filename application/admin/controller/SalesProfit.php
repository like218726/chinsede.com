<?php

# 销售利润
namespace app\admin\controller;


class SalesProfit extends Base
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
            return $this->fetch("SalesProfit/index");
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
            $customer_name = input('get.customer_name', '', 'trim');

            $where = [];
            if ($customer_name != '') {
                $where['customer_name'] = ['like', '%'.$customer_name.'%'];
            }

            $count = model('SalesProfit')
                ->where($where)
                ->count();
            $result = model('SalesProfit')
                ->where($where)
                ->page($page, $pageSize)
                ->order('profit_id desc')
                ->select();

            $status_on = 0;
            $status_off = 0;
            if (!empty($result)) {
                foreach ($result as $key=>$value) {

                }
            }
            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     * @action 新增
     * @return boolean
     *
     */
    public function add() {
        if ($this->request->isPost()) {
            $data = input('post.');
            $res = model('SalesProfit')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            return $this->fetch("SalesProfit/add");
        }
    }

    /**
     * @action 编辑
     * @return boolean
     *
     */
    public function edit() {
        if ($this->request->isGet()) {
            $profit_id = input('get.profit_id' , '0', 'trim');
            $listInfo = model('SalesProfit')->where(['profit_id'=>$profit_id])->find();
            return $this->fetch("SalesProfit/add",["detail"=>$listInfo]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            $res = model('SalesProfit')->save($postData, ['profit_id'=>$postData['profit_id']]);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }
}