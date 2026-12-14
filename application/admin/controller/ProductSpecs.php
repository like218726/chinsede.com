<?php

# 规格管理
namespace app\admin\controller;


class ProductSpecs extends Base
{
    /**
     * @action 获取列表
     * @param void
     * @return boolean
     *
     */
    public function index() {
        if ($this->request->isGet()) {
            $this->assign('status', \app\common\datas\Product::$_product_specs['status']);
            $this->assign('is_hit', \app\common\datas\Product::$_product_specs['is_hit']);
            $this->assign('category_id', getAllProductCategory(1));
            return $this->fetch("ProductSpecs/index");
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
            $code = input('get.code', '', 'trim');
            $status = input('get.status', '', 'trim');
            $is_hit = input('get.is_hit', '', 'trim');
            $category_id = input('get.category_id', '', 'trim');
            $product_name = input('get.product_name', '', 'trim');

            $where = [];
            if ($code != '') {
                $where['a.code'] = ['like', '%'.$code.'%'];
            }
            if ($status != '') {
                $where['a.status'] = $status;
            }
            if ($is_hit != '') {
                $where['a.is_hit'] = $is_hit;
            }
            if ($category_id != '') {
                $where['b.category_id'] = $category_id;
            }
            if ($product_name != '') {
                $where['b.product_name'] = ['like', '%'.$product_name.'%'];
            }
            $count = model('ProductSpecs')->alias('a')
                ->join('Product b', 'a.product_id=b.product_id', 'left')
                ->join('ProductCategory c', 'b.category_id=c.category_id', 'left')
                ->where($where)
                ->count();
            $result = model('ProductSpecs')->alias('a')
                ->join('Product b', 'a.product_id=b.product_id', 'left')
                ->join('ProductCategory c', 'b.category_id=c.category_id', 'left')
                ->field('a.*,b.product_name,b.code as product_code,c.category_name')
                ->where($where)
                ->page($page, $pageSize)
                ->order('a.specs_id desc')
                ->select();

            $status_on = 0;
            $status_off = 0;
            $is_hit_on = 0;
            $is_hit_off = 0;
            if (!empty($result)) {
                foreach ($result as $key=>$value) {
                    if ($value['status'] == 1) {
                        $status_off ++;
                    } else {
                        $status_on ++;
                    }
                    if ($value['is_hit'] == 1) {
                        $is_hit_off ++;
                    } else {
                        $is_hit_on ++;
                    }
                    $result[$key]['is_hit'] = isset(\app\common\datas\Product::$_product_specs['is_hit'][$value['is_hit']]) ? \app\common\datas\Product::$_product_specs['is_hit'][$value['is_hit']] : '';
                    $result[$key]['status'] = isset(\app\common\datas\Product::$_product_specs['status'][$value['status']]) ? \app\common\datas\Product::$_product_specs['status'][$value['status']] : '';
                }
            }
            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off, "is_hit_on" => $is_hit_on, "is_hit_off"=> $is_hit_off];

            return $this->ajaxReturn($result, $count, '操作成功', $totalRow, 0);
        }
    }

    /**
     *
     * 添加
     *
     */
    public function add() {
        if ($this->request->isPost()) {
            $code = input('post.code', '', 'trim');
            $specs_name = input('post.specs_name', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');
            $specs_detail_image = input('post.specs_detail_image/a');
            $video_url= input('post.video_url', '', 'trim');
            $product_id = input('post.product_id', '', 'trim');
            $net_weight = input('post.net_weight', '', 'trim');
            $gross_weight = input('post.gross_weight', '', 'trim');
            $product_size = input('post.product_size', '', 'trim');
            $package_size = input('post.package_size', '', 'trim');
            $memo = input('post.memo', '', 'trim');
            $paramters = input('post.paramters', '', 'trim');
            $specs_detail = input('post.specs_detail', '', 'trim');
            $sale_amount = input('post.sale_amount', '0.00', 'trim');
            $sort = input('post.sort', 0, 'trim');

            $count = model('ProductSpecs')->where(['code'=>$code, 'product_id'=>$product_id])->find();
            if ($count) {
                return $this->ajaxError("编码已存在,请重新填写");
            }
            if (!$specs_detail_image) {
                return ajaxError('请上传规格细节图');
            }
            if (!$product_id) {
                return ajaxError('所属产品不能为空');
            }
            $data = [];
            $data['code'] = strtoupper($code);
            $data['image_url'] = $image_url;
            $data['video_url'] = $video_url;
            $data['product_id'] = $product_id;
            $data['net_weight'] = $net_weight;
            $data['gross_weight'] = $gross_weight;
            $data['product_size'] = $product_size;
            $data['package_size'] = $package_size;
            $data['specs_detail_image'] = implode(',', $specs_detail_image);
            $data['memo'] = $memo;
            $data['specs_detail'] = $specs_detail;
            $data['paramters'] = $paramters;
            $data['specs_name'] = $specs_name;
            $data['sale_amount'] = $sale_amount;
            $data['sort'] = $sort;

            $res = model('ProductSpecs')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $code = getCode(model('ProductSpecs'), 'S', 'specs_id');
            $is_arriagefree = \app\common\datas\Product::$_product_specs['is_arriagefree'];
            $products = model('Product')->where([])->select();
            return $this->fetch("ProductSpecs/add", ['code'=>$code, 'is_arriagefree'=>$is_arriagefree, 'product_info'=>$products]);
        }
    }

    /**
     *
     * 规格编辑
     *
     */
    public function edit() {
        if ($this->request->isGet()) {
            $specs_id = input('get.specs_id', '0', 'trim');
            $detail = model('ProductSpecs')->where('specs_id',$specs_id)->find();
            $detail['specs_detail_image'] = $detail['specs_detail_image'] ? explode(',', $detail['specs_detail_image']) : [];
//            xdebug($detail['specs_detail_image']);
            $is_arriagefree = \app\common\datas\Product::$_product_specs['is_arriagefree'];
            $products = model('Product')->where([])->select();
            return $this->fetch("ProductSpecs/add", ['detail'=>$detail, 'is_arriagefree'=>$is_arriagefree, 'product_info'=>$products]);
        } elseif ($this->request->isPost()) {
            $specs_id= input('post.specs_id', '0', 'trim');
            $code = input('post.code', '', 'trim');
            $specs_name = input('post.specs_name', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');
            $video_url= input('post.video_url', '', 'trim');
            $product_id = input('post.product_id', '', 'trim');
            $specs_detail_image = input('post.specs_detail_image/a');
            $net_weight = input('post.net_weight', '', 'trim');
            $gross_weight = input('post.gross_weight', '', 'trim');
            $product_size = input('post.product_size', '', 'trim');
            $package_size = input('post.package_size', '', 'trim');
            $memo = input('post.memo', '', 'trim');
            $specs_detail = input('post.specs_detail', '', 'trim');
            $paramters = input('post.paramters', '', 'trim');
            $sale_amount = input('post.sale_amount', '0.00', 'trim');
            $sort = input('post.sort', 0, 'trim');

            $row = model("ProductSpecs")->where(['specs_id'=>$specs_id])->find();
            if ($row['code'] != $code) {
                $count = model('ProductSpecs')->where(['code'=>$code])->count();
                if ($count) {
                    return $this->ajaxError("规格编码已存在,请重新填写");
                }
            }
            $row = model("ProductSpecs")->where(['specs_id'=>$specs_id])->find();
            if ($row['specs_name'] != $specs_name) {
                $count = model('ProductSpecs')->where(['specs_name'=>$specs_name])->count();
                if ($count) {
                    return $this->ajaxError("规格名称已存在,请重新填写");
                }
            }
            if (!$specs_detail_image) {
                return ajaxError('请上传规格细节图');
            }
            if (!$product_id) {
                return ajaxError('所属产品不能为空');
            }
            $data = [];
            $data['code'] = strtoupper($code);
            $data['image_url'] = $image_url;
            $data['video_url'] = $video_url;
            $data['specs_id'] = $specs_id;
            $data['product_id'] = $product_id;
            $data['net_weight'] = $net_weight;
            $data['gross_weight'] = $gross_weight;
            $data['product_size'] = $product_size;
            $data['package_size'] = $package_size;
            $data['specs_name'] = $specs_name;
            $data['memo'] = $memo;
            $data['specs_detail'] = $specs_detail;
            $data['specs_detail_image'] = implode(',', $specs_detail_image);
            $data['paramters'] = $paramters;
            $data['sale_amount'] = $sale_amount;
            $data['sort'] = $sort;

            $res = model('ProductSpecs')->save($data,['specs_id'=>$data['specs_id']]);
            if ($res === false) {
                return $this->ajaxError('修改失败');
            } else {
                return $this->ajaxSuccess('修改成功');
            }
        } else {
            return $this->ajaxError('非法操作');
        }
    }

    /**
     *
     * 规格状态
     *
     */
    public function status() {
        if ($this->request->isPost()) {
            $specs_id= input('post.specs_id', '0', 'trim');
            $result = model('ProductSpecs')->get(['specs_id'=>$specs_id]);
            if (!$result) {
                return $this->ajaxError('参数非法');
            }
            $data = [];
            $data['status'] = $result['status'] == 0 ? 1 : 0;
            $res = model('ProductSpecs')->save($data, array('specs_id' => $specs_id));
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
            $specs_id = input('post.specs_id', '0', 'trim');
            $row = model('ProductSpecs')->where('specs_id', $specs_id)->find();
            if ($row === false) {
                return $this->ajaxError('参数非法');
            }

            $res = model('ProductSpecs')->where('specs_id', $specs_id)->delete();
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 爆款
     * @return boolean
     *
     */
    public function hit() {
        if ($this->request->isPost()) {
            $specs_id = input('post.specs_id', '0', 'trim');
            $product_info = model('ProductSpecs')->where(['specs_id' => $specs_id])->find();
            if (empty($product_info)) {
                return ajaxError('参数非法');
            }
            if ($product_info['status'] == 1) {
                return ajaxError('该产品规格状态为下架，无法设置爆款，请开启后再操作');
            }
            $product_specs = model('ProductSpecs')->where(['specs_id'=>$specs_id])->find();
            if ($product_specs['video_url'] === '') {
                return ajaxError('产品规格的视频为空，不能设置为爆款');
            } elseif ($product_specs['image_url'] == '') {
                return ajaxError('产品规格的图片为空，不能设置为爆款');
            }
            $data = [];
            $data['is_hit'] = $product_info['is_hit'] == 0 ? 1 : 0;
            $res = model('ProductSpecs')->save($data, ['specs_id' => $specs_id]);

            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }
}