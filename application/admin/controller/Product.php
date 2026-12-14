<?php

#产品控制器
namespace app\admin\controller;


class Product extends Base
{

    /**
     * @action 获取列表
     * @param void
     * @return boolean
     *
     */
    public function index() {
        if ($this->request->isGet()) {
            $this->assign('category_id', getAllProductCategory(1));
            $this->assign('status', \app\common\datas\Product::$_product['status']);
            $this->assign('is_hit', \app\common\datas\Product::$_product['is_hit']);
            return $this->fetch("Product/index");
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
            $product_name = input('get.product_name', '', 'trim');
            $status = input('get.status', '', 'trim');
            $is_hit = input('get.is_hit', '', 'trim');
            $category_id = input('get.category_id', '', 'trim');

            $where = [];
            if ($product_name != '') {
                $where['a.product_name'] = ['like', '%'.$product_name.'%'];
            }
            if ($status != '') {
                $where['a.status'] = $status;
            }
            if ($is_hit != '') {
                $where['a.is_hit'] = $is_hit;
            }
            if ($category_id != '') {
                $where['a.category_id'] = $category_id;
            }

            $count = model('Product')->alias('a')
                ->join('ProductCategory b', 'a.category_id=b.category_id','left')
                ->where($where)
                ->count();
            $result = model('Product')->alias('a')
                ->join('ProductCategory b', 'a.category_id=b.category_id','left')
                ->field('a.*,b.category_name')
                ->where($where)
                ->page($page, $pageSize)
                ->order('a.product_id desc')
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
                    $result[$key]['is_hit'] = isset(\app\common\datas\Product::$_product['is_hit'][$value['is_hit']]) ? \app\common\datas\Product::$_product['is_hit'][$value['is_hit']] : '';
                    $result[$key]['status'] = isset(\app\common\datas\Product::$_product['status'][$value['status']]) ? \app\common\datas\Product::$_product['status'][$value['status']] : '';
                }
            }

            $totalRow['era'] = ["status_on" => $status_on, "status_off"=> $status_off, "is_hit_on" => $is_hit_on, "is_hit_off"=> $is_hit_off];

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

            if (!$data['code']) {
                return ajaxError('请填写型号');
            }
            if (model('Product')->where('code', $data['code'])->find()) {
                return ajaxError('型号已存在，请重新填写');
            }
            if (!$data['category_id']) {
                return ajaxError('请选择产品分类');
            }
            $res = model('Product')->save($data);
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        } else {
            $code = GetCode(model('Product'), 'P','product_id');
            $product_category = getAllProductCategory(1);
            return $this->fetch("Product/add", ['code'=>$code, 'product_category'=>$product_category]);
        }
    }

    /**
     *
     * @action 获取产品分类
     * @param int category_id 产品分类ID
     * @return json
     *
     */
    public function getProductCategory() {
        if ($this->request->isPost()) {
            $category_id = input('post.category_id', 0, 'trim');
            $data = getProductCategory($category_id);
            if (empty($data)) {
                echo json_encode(['code'=>-1, 'msg'=>'数据为空', 'data'=>[]], 256); die;
            } else {
                echo json_encode(['code'=>1, 'msg'=>'操作成功', 'data'=>$data], 256); die;
            }
        }
    }

    /**
     * @action 编辑
     * @return boolean
     *
     */
    public function edit() {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id' , '0', 'trim');
            $row = model('Product')->where(['product_id'=>$product_id])->find();
            $product_category = getAllProductCategory(1);

            return $this->fetch("Product/add",["detail"=>$row, 'product_category'=>$product_category]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            if (!$postData['code']) {
                return ajaxError('请填写型号');
            }
            $row = model('Product')->where('code', $postData['code'])->find();
            if (!empty($row)) {
                if ($row['product_id'] != $postData['product_id']) {
                    return ajaxError('型号已存在，请重新填写');
                }
            }

            if (!$postData['category_id']) {
                return ajaxError('请选择产品分类');
            }
            $res = model('Product')->save($postData, ['product_id'=>$postData['product_id']]);
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 产品规格
     * @return boolean
     *
     */
    public function specs() {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id' , '0', 'trim');
            $row = model('Product')->alias('a')->join('ProductCategory b', 'a.category_id=b.category_id', 'left')
                ->join('ProductCategory c', 'a.parent_id=c.category_id', 'left')
                ->field('a.code,a.product_name,a.is_hit,a.status,b.category_name,c.category_name as parent_name')
                ->where(['product_id'=>$product_id])
                ->find();
            $row['is_hit'] = isset(\app\common\datas\Product::$_product['is_hit'][$row['is_hit']]) ? \app\common\datas\Product::$_product['is_hit'][$row['is_hit']] : '';
            $row['status'] = isset(\app\common\datas\Product::$_product['status'][$row['status']]) ? \app\common\datas\Product::$_product['status'][$row['status']] : '';
            $listInfo = model('ProductSpecs')->where(['product_id'=>$product_id])->select();
            if ($listInfo) {
                foreach ($listInfo as $key => $value) {
                    $listInfo[$key]['status'] = \app\common\datas\Product::$_product_specs['status'][$value['status']];
                    $listInfo[$key]['is_custom_logo'] = \app\common\datas\Product::$_product_specs['is_custom_logo'][$value['is_custom_logo']];
                    $listInfo[$key]['is_arriagefree'] = \app\common\datas\Product::$_product_specs['is_arriagefree'][$value['is_arriagefree']];
                }
            }
            return $this->fetch("Product/specs",["detail"=>$row, 'list'=>$listInfo, 'product_id'=>$product_id]);
        }
    }

    /**
     *
     * 规格添加
     *
     */
    public function specsAdd() {
        if ($this->request->isPost()) {
            $code = input('post.code', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');
            $video_url= input('post.video_url', '', 'trim');
            $product_id = input('post.product_id', '', 'trim');
            $net_weight = input('post.net_weight', '', 'trim');
            $gross_weight = input('post.gross_weight', '', 'trim');
            $product_size = input('post.product_size', '', 'trim');
            $package_size = input('post.package_size', '', 'trim');
            $memo = input('post.memo', '', 'trim');
            $specs_detail = input('post.specs_detail', '', 'trim');

            $count = model('ProductSpecs')->where(['code'=>$code, 'product_id'=>$product_id])->find();
            if ($count) {
                return $this->ajaxError("编码已存在,请重新填写");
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
            $data['memo'] = $memo;
            $data['specs_detail'] = $specs_detail;

            $res = model('ProductSpecs')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $product_id = input('get.product_id' , '0', 'trim');
            $code = getCode(model('ProductSpecs'), 'S', 'specs_id');
            $is_arriagefree = \app\common\datas\Product::$_product_specs['is_arriagefree'];
            return $this->fetch("Product/specsAdd", ['product_id'=>$product_id, 'code'=>$code, 'is_arriagefree'=>$is_arriagefree]);
        }
    }

    /**
     *
     * 规格编辑
     *
     */
    public function specsEdit() {
        if ($this->request->isGet()) {
            $specs_id = input('get.specs_id', '0', 'trim');
            $detail = model('ProductSpecs')->where('specs_id',$specs_id)->find();
            $is_arriagefree = \app\common\datas\Product::$_product_specs['is_arriagefree'];
            return $this->fetch("Product/specsAdd", ['detail'=>$detail, 'product_id'=>$detail['product_id'], 'is_arriagefree'=>$is_arriagefree]);
        } elseif ($this->request->isPost()) {
            $specs_id= input('post.specs_id', '0', 'trim');
            $code = input('post.code', '', 'trim');
            $image_url = input('post.image_url', '', 'trim');
            $video_url= input('post.video_url', '', 'trim');
            $product_id = input('post.product_id', '', 'trim');
            $net_weight = input('post.net_weight', '', 'trim');
            $gross_weight = input('post.gross_weight', '', 'trim');
            $product_size = input('post.product_size', '', 'trim');
            $package_size = input('post.package_size', '', 'trim');
            $memo = input('post.memo', '', 'trim');
            $specs_detail = input('post.specs_detail', '', 'trim');

            $row = model("ProductSpecs")->where(['specs_id'=>$specs_id])->find();
            if ($row['code'] != $code) {
                $count = model('ProductSpecs')->where(['code'=>$code])->count();
                if ($count) {
                    return $this->ajaxError("编码已存在,请重新填写");
                }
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
            $data['memo'] = $memo;
            $data['specs_detail'] = $specs_detail;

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
    public function specsStatus() {
        if ($this->request->isPost()) {
            $specs_id = input('post.specs_id', '0', 'trim');
            $result = model('ProductSpecs')->get(['specs_id'=>$specs_id]);
            if (!$result) {
                return $this->ajaxError('参数非法');
            }
            $specs_info = model('ProductSpecs')->where(['specs_id'=>['<>', $specs_id, 'product_id'=>$result['product_id']], 'status'=>0])->find();
            if (empty($specs_info)) {
                return $this->ajaxError('当前'.$result['code'].'状态不允许变更，原因是除此之外已没其它规格的状态开启');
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
     * @action 产品规格价格
     * @return boolean
     *
     */
    public function specsCost() {
        if ($this->request->isGet()) {
            $specs_id = input('get.specs_id' , '0', 'trim');
            $product_specs = model('ProductSpecs')->where(['specs_id'=>$specs_id])->field('product_id,is_arriagefree')->find();
            $row = model('Product')->alias('a')->join('ProductCategory b', 'a.category_id=b.category_id', 'left')
                ->join('ProductCategory c', 'a.parent_id=c.category_id', 'left')
                ->field('a.code,a.product_name,a.is_hit,a.status,b.category_name,c.category_name as parent_name')
                ->where(['product_id'=>$product_specs['product_id']])
                ->find();
            $row['is_hit'] = isset(\app\common\datas\Product::$_product['is_hit'][$row['is_hit']]) ? \app\common\datas\Product::$_product['is_hit'][$row['is_hit']] : '';
            $row['status'] = isset(\app\common\datas\Product::$_product['status'][$row['status']]) ? \app\common\datas\Product::$_product['status'][$row['status']] : '';
            $listInfo = model('ProductSpecsCost')->alias('a')
                ->join('ProductSpecs b','a.specs_id=b.specs_id', 'left')
                ->field('a.*,b.code')
                ->where(['a.specs_id'=>$specs_id])->select();
            if ($listInfo) {
                foreach ($listInfo as $key => $value) {
                    $listInfo[$key]['status'] = \app\common\datas\Product::$_product_specs['status'][$value['status']];
                }
            }
            $is_arriagefree_visibity = $product_specs['is_arriagefree'] == 1 ? 'class = "element-display"' : '';
            return $this->fetch("Product/specsCost",["detail"=>$row, 'list'=>$listInfo, 'specs_id'=>$specs_id, 'is_arriagefree_visibity'=>$is_arriagefree_visibity]);
        }
    }

    /**
     *
     * 规格价格添加
     *
     */
    public function specsCostAdd() {
        if ($this->request->isPost()) {
            $specs_id = input('post.specs_id', '', 'trim');
            $country = input('post.country', '', 'trim');
            $currency= input('post.currency', '', 'trim');
            $purchase_price_renminbi = input('post.purchase_price_renminbi', '', 'trim');
            $air_freight_renminbi = input('post.air_freight_renminbi', '', 'trim');
            $ocean_freight_renminbi = input('post.ocean_freight_renminbi', '', 'trim');
            $express_renminbi = input('post.express_renminbi', '', 'trim');
            $minimum_selling_usd = input('post.minimum_selling_usd', '', 'trim');
            $selling_usd = input('post.selling_usd', '', 'trim');
            $sales_discount_price_usd = input('post.sales_discount_price_usd', '', 'trim');
            $air_freight_usd = input('post.air_freight_usd', '', 'trim');
            $ocean_freight_usd = input('post.ocean_freight_usd', '', 'trim');
            $express_usd = input('post.express_usd', '', 'trim');

            $count = model('ProductSpecsCost')->where(['specs_id'=>$specs_id, 'country'=>$country])->find();
            if ($count) {
                return $this->ajaxError("国家已存在,请重新填写");
            }
            $product_id = model('ProductSpecs')->where(['specs_id'=>$specs_id])->value('product_id');
            $data = [];
            $data['specs_id'] = $specs_id;
            $data['product_id'] = $product_id;
            $data['country'] = $country;
            $data['currency'] = $currency;
            $data['purchase_price_renminbi'] = $purchase_price_renminbi;
            $data['air_freight_renminbi'] = $air_freight_renminbi;
            $data['ocean_freight_renminbi'] = $ocean_freight_renminbi;
            $data['express_renminbi'] = $express_renminbi;
            $data['minimum_selling_usd'] = $minimum_selling_usd;
            $data['selling_usd'] = $selling_usd;
            $data['sales_discount_price_usd'] = $sales_discount_price_usd;
            $data['air_freight_usd'] = $air_freight_usd;
            $data['ocean_freight_usd'] = $ocean_freight_usd;
            $data['express_usd'] = $express_usd;

            $res = model('ProductSpecsCost')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $specs_id = input('get.specs_id' , '0', 'trim');
            $product_specs = model('ProductSpecs')->where(['specs_id'=>$specs_id])->field('is_arriagefree')->find();
            $is_arriagefree_visibity = $product_specs['is_arriagefree'] == 1 ? ' element-display' : '';
            return $this->fetch("Product/specsCostAdd", ['specs_id'=>$specs_id,'is_arriagefree_visibity'=>$is_arriagefree_visibity]);
        }
    }

    /**
     *
     * 规格编辑
     *
     */
    public function specsCostEdit() {
        if ($this->request->isGet()) {
            $cost_id = input('get.cost_id', '0', 'trim');
            $detail = model('ProductSpecsCost')->where('cost_id',$cost_id)->find();
            $product_specs = model('ProductSpecs')->where(['specs_id'=>$detail['specs_id']])->field('is_arriagefree')->find();
            $is_arriagefree_visibity = $product_specs['is_arriagefree'] == 1 ? ' element-display' : '';
            return $this->fetch("Product/specsCostAdd", ['detail'=>$detail, 'specs_id'=>$detail['specs_id'],'is_arriagefree_visibity'=>$is_arriagefree_visibity]);
        } elseif ($this->request->isPost()) {
            $cost_id= input('post.cost_id', '0', 'trim');
            $country = input('post.country', '', 'trim');
            $currency= input('post.currency', '', 'trim');
            $purchase_price_renminbi = input('post.purchase_price_renminbi', '', 'trim');
            $air_freight_renminbi = input('post.air_freight_renminbi', '', 'trim');
            $ocean_freight_renminbi = input('post.ocean_freight_renminbi', '', 'trim');
            $express_renminbi = input('post.express_renminbi', '', 'trim');
            $minimum_selling_usd = input('post.minimum_selling_usd', '', 'trim');
            $selling_usd = input('post.selling_usd', '', 'trim');
            $sales_discount_price_usd = input('post.sales_discount_price_usd', '', 'trim');
            $air_freight_usd = input('post.air_freight_usd', '', 'trim');
            $ocean_freight_usd = input('post.ocean_freight_usd', '', 'trim');
            $express_usd = input('post.express_usd', '', 'trim');
            $specs_id= input('post.specs_id', '0', 'trim');

            $row = model("ProductSpecsCost")->where(['cost_id'=>$cost_id])->find();
            if ($row['country'] != $country) {
                $count = model('ProductSpecsCost')->where(['country'=>$country, 'specs_id'=>$specs_id])->count();
                if ($count) {
                    return $this->ajaxError("国家已存在,请重新填写");
                }
            }

            $data = [];
            $data['cost_id'] = $cost_id;
            $data['specs_id'] = $specs_id;
            $data['country'] = $country;
            $data['currency'] = $currency;
            $data['purchase_price_renminbi'] = $purchase_price_renminbi;
            $data['air_freight_renminbi'] = $air_freight_renminbi;
            $data['ocean_freight_renminbi'] = $ocean_freight_renminbi;
            $data['express_renminbi'] = $express_renminbi;
            $data['minimum_selling_usd'] = $minimum_selling_usd;
            $data['selling_usd'] = $selling_usd;
            $data['sales_discount_price_usd'] = $sales_discount_price_usd;
            $data['air_freight_usd'] = $air_freight_usd;
            $data['ocean_freight_usd'] = $ocean_freight_usd;
            $data['express_usd'] = $express_usd;

            $res = model('ProductSpecsCost')->save($data,['cost_id'=>$data['cost_id']]);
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
    public function specsCostStatus() {
        if ($this->request->isPost()) {
            $cost_id = input('post.cost_id', '0', 'trim');
            $result = model('ProductSpecsCost')->get(['cost_id'=>$cost_id]);
            if (!$result) {
                return $this->ajaxError('参数非法');
            }
            $data = [];
            $data['status'] = $result['status'] == 0 ? 1 : 0;
            $res = model('ProductSpecsCost')->save($data, array('cost_id' => $cost_id));
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     *
     * 规格细节图
     *
     */
    public function specsDetailImage(){
        if ($this->request->isGet()) {
            $specs_id = input('get.specs_id', 0, 'trim');
            $product_specs = model('ProductSpecs')->where(['specs_id'=>$specs_id])->field('specs_id,product_id,code,specs_detail_image')->find();
            $row = model('Product')->alias('a')
                ->join('ProductCategory b', 'a.parent_id=b.category_id', 'left')
                ->field('product_id,product_name,a.code,a.category_id,product_images,b.category_name as parent_name')
                ->where(['product_id'=>$product_specs['product_id']])
                ->find();
//            $row['product_images'] = $row['product_images'] ? explode(',', $row['product_images']) : [];
            $row['specs_detail_image'] = $product_specs['specs_detail_image'] ? explode(',', $product_specs['specs_detail_image']) : [];
            $row['specs_code'] = $product_specs['code'];
            $row['specs_id'] = $product_specs['specs_id'];
            $product_category = model('ProductCategory')->column('category_id,category_name');
            return $this->fetch("Product/specsDetailImage",["detail"=>$row, 'product_category'=>$product_category]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            unset($postData['file']);
            unset($postData['code']);
            unset($postData['specs_code']);
            unset($postData['category_id']);
            unset($postData['product_name']);
            if (!$postData['specs_id']) {
                return ajaxError('参数非法');
            }
            if (!isset($postData['specs_detail_image'])) {
                return ajaxError('请上传规格细节图');
            }
            $row = model('ProductSpecs')->where('specs_id', $postData['specs_id'])->find();
            if (empty($row)) {
                return ajaxError('参数错误');
            }
            $data = [];
            $data['specs_detail_image'] = implode(',', $postData['specs_detail_image']);
            $res = model('ProductSpecs')->save($data, ['specs_id'=>$postData['specs_id']]);
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 详情
     * @return boolean
     *
     */
    public function detail()
    {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id', '0', 'trim');
            $detail = [];
            // 基础信息
            $list = model('Product')->alias('a')->join('ProductCategory b', 'a.category_id=b.category_id', 'left')
                  ->field('a.*,b.category_name')
                  ->where(['product_id'=>$product_id])
                  ->find();
            $list['status'] = \app\common\datas\Product::$_product['status'][$list['status']];
            $list['is_hit'] = \app\common\datas\Product::$_product['is_hit'][$list['is_hit']];
            $detail['list'] = $list;
            // 产品规格
            $specs = model('ProductSpecs')->where(['product_id'=>$product_id])->select();

            if (!empty($specs)) {
                foreach ($specs as $key=>$value) {
                    $specs[$key]['is_custom_logo'] = isset($value['is_custom_logo']) ? \app\common\datas\Product::$_product_specs['is_custom_logo'][$value['is_custom_logo']] : '';
                    $specs[$key]['is_arriagefree'] = isset($value['is_arriagefree']) ? \app\common\datas\Product::$_product_specs['is_arriagefree'][$value['is_arriagefree']] : '';
                    $specs[$key]['status'] = isset($value['status']) ? \app\common\datas\Product::$_product_specs['status'][$value['status']] : '';
                }
            }
            $detail['specs'] = $specs;
            // 规格价格
            $specs_cost = model('ProductSpecsCost')->alias('a')
                        ->join('ProductSpecs b', 'a.specs_id=b.specs_id', 'left')
                        ->field('a.*,b.code,b.is_arriagefree')
                        ->where(['a.product_id'=>$product_id])
                        ->select();
            if (!empty($specs_cost)) {
                foreach ($specs_cost as $key=>$value) {
                    if ($value['is_arriagefree'] == '1') {
                        $specs_cost[$key]['air_freight_renminbi'] = '不包含';
                        $specs_cost[$key]['ocean_freight_renminbi'] = '不包含';
                        $specs_cost[$key]['express_renminbi'] = '不包含';
                        $specs_cost[$key]['air_freight_usd'] = '不包含';
                        $specs_cost[$key]['ocean_freight_usd'] = '不包含';
                        $specs_cost[$key]['express_usd'] = '不包含';
                    }
                    $specs_cost[$key]['status'] = isset($value['status']) ? \app\common\datas\Product::$_product_specs_cost['status'][$value['status']] : '';
                }
            }
            $detail['specs_cost'] = $specs_cost;
            $detail['list']['cover'] = $specs ? $specs['0']['image_url'] : '';
            $detail['list']['video_url'] = $specs ? $specs['0']['video_url'] : '';
            $detail['list']['specs_detail'] = $specs ? $specs['0']['specs_detail'] : '';
            $detail['list']['detail_images'] = $specs ? ($specs['0']['specs_detail_image'] ? explode(',', $specs['0']['specs_detail_image']) : []) : '';
            // 白底图
            $detail['list']['product_images'] = !empty($list['product_images']) ? explode(',', $list['product_images']) : [];
            // 说明书
            $instructions = model('ProductInstructions')->where(['product_id'=>$product_id])->find();
            if (!empty($instructions)) {
                $instructions['status'] = isset($value['status']) ? \app\common\datas\Product::$_product_instructions['status'][$instructions['status']] : '';
            }
            $detail['instructions'] = $instructions;
            // 产品视频
            $product_video = model('ProductVideo')->where(['product_id'=>$product_id])->select();
            $detail['product_video'] = $product_video;
            return $this->fetch("Product/detail",["detail"=>$detail]);
        }
    }

    /**
     * @action 状态
     * @return boolean
     *
     */
    public function status() {
        if ($this->request->isPost()) {
            $product_id = input('post.product_id', '0', 'trim');
            $product_info = model('Product')->where(['product_id' => $product_id])->find();
            if (empty($product_info)) {
                return ajaxError('参数非法');
            }
            if ($product_info['status'] == 0) {
                $product_specs_count = model('ProductSpecs')->where(['product_id'=>$product_id, 'status'=>0])->count();
                if ($product_specs_count > 0) {
                    return ajaxError('该产品下还有属性在使用，不允许下架');
                }
            }
            $data = [];
            $data['status'] = $product_info['status'] == 0 ? 1 : 0;
            $res = model('Product')->save($data, ['product_id' => $product_id]);

            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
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
            $product_id = input('post.product_id', '0', 'trim');
            $product_info = model('Product')->where(['product_id' => $product_id])->find();
            if (empty($product_info)) {
                return ajaxError('参数非法');
            }
            if ($product_info['status'] == 1) {
                return ajaxError('该产品状态为关闭，无法设置爆款，请开启后再操作');
            }
            $product_specs = model('ProductSpecs')->where(['product_id'=>$product_id])->select();
            $product_specs = collection($product_specs)->toArray();
            if (count($product_specs) == 1) {
                if ($product_specs['0']['video_url'] === '') {
                    return ajaxError('产品规格的视频为空，不能设置为爆款');
                }
            } elseif (count($product_specs) == 0) {
                return ajaxError('产品规格为空，不能设置为爆款');
            } elseif (count($product_specs) > 1) {
                $product_specs_video = array_column($product_specs, 'video_url');
                // 过滤空字符串（保留非空值）
                $non_empty_videos = array_filter($product_specs_video);
                // 如果过滤后为空（所有视频都空），则报错
                if (empty($non_empty_videos)) {
                    return ajaxError('产品规格的视频为空，不能设置为爆款');
                }
            }
            $data = [];
            $data['is_hit'] = $product_info['is_hit'] == 0 ? 1 : 0;
            $res = model('Product')->save($data, ['product_id' => $product_id]);

            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 删除
     * @return boolean
     *
     */
    public function del() {
        if ($this->request->isPost()) {
            $product_id = input('post.product_id', '0', 'trim');
            $row = model('Product')->where('product_id', $product_id)->find();
            if ($row === false) {
                return ajaxError('参数非法');
            }

            if ($row['status'] == 0) {
                return ajaxError('该产品还在使用中，不允许删除');
            }

            $childNum = model('ProductSpecs')->where('product_id', $product_id)->count();
            if ($childNum) {
                return ajaxError("当前产品存在数据,不可以被删除!");
            }

            $res = model('Product')->where('product_id', $product_id)->delete();
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 说明书
     * @return boolean
     *
     */
    public function instructions() {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id' , '0', 'trim');
            $row = model('Product')->alias('a')
                 ->join('ProductInstructions b', 'a.product_id=b.product_id', 'left')
                 ->join('ProductCategory c', 'a.parent_id=c.category_id', 'left')
                 ->field('a.product_id,a.product_name,a.code,a.category_id,b.eng,b.zh_cn,b.es,c.category_name as parent_name')
                 ->where(['a.product_id'=>$product_id])
                 ->find();
            $product_category = model('ProductCategory')->column('category_id,category_name');
            return $this->fetch("Product/instructions",["detail"=>$row, 'product_category'=>$product_category]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            unset($postData['file']);
            unset($postData['code']);
            unset($postData['category_id']);
            unset($postData['product_name']);
            if (!$postData['product_id']) {
                return ajaxError('参数非法');
            }
            $row = model('Product')->where('product_id', $postData['product_id'])->find();
            if (empty($row)) {
                return ajaxError('参数错误');
            }
            $specs = model('ProductInstructions')->where(['product_id'=>$postData['product_id']])->find();
            if (empty($specs)) {
                $res = model('ProductInstructions')->save($postData);
            } else {
                $res = model('ProductInstructions')->save($postData, ['product_id'=>$postData['product_id']]);
            }
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 白底图
     * @return boolean
     *
     */
    public function ProductImages() {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id' , '0', 'trim');
            $row = model('Product')->alias('a')
                 ->join('ProductCategory b', 'a.category_id=b.category_id', 'left')
                 ->field('product_id,product_name,a.code,a.category_id,product_images,b.category_name')
                 ->where(['product_id'=>$product_id])
                 ->find();
            $row['product_images'] = $row['product_images'] ? explode(',', $row['product_images']) : [];
            $product_category = getAllProductCategory(1);
            return $this->fetch("Product/ProductImages",["detail"=>$row, 'product_category'=>$product_category]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            unset($postData['file']);
            unset($postData['code']);
            unset($postData['category_id']);
            unset($postData['product_name']);
            if (!$postData['product_id']) {
                return ajaxError('参数非法');
            }
            if (!isset($postData['product_images'])) {
                return ajaxError('请上传白底图');
            }
            $row = model('Product')->where('product_id', $postData['product_id'])->find();
            if (empty($row)) {
                return ajaxError('参数错误');
            }
            $data = [];
            $data['product_images'] = implode(',', $postData['product_images']);
            unset($postData['product_images']);
            $res = model('Product')->save($data, ['product_id'=>$postData['product_id']]);
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 产品视频
     * @return boolean
     *
     */
    public function ProductVideo() {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id' , '0', 'trim');
            $row = model('Product')->alias('a')
                 ->join('ProductCategory b', 'a.category_id=b.category_id', 'left')
                 ->field('product_id,product_name,a.code,b.category_name')
                 ->where(['product_id'=>$product_id])->find();
            $listInfo = model('ProductVideo')->where(['product_id'=>$product_id])->select();
            if ($listInfo) {
                foreach ($listInfo as $key => $value) {
                    $listInfo[$key]['status'] = \app\common\datas\Product::$_product_video['status'][$value['status']];
                }
            }
            return $this->fetch("Product/ProductVideo",["detail"=>$row, 'list'=>$listInfo, 'product_id'=>$product_id]);
        }
    }

    /**
     *
     * 产品视频添加
     *
     */
    public function ProductVideoAdd() {
        if ($this->request->isPost()) {
            $title = input('post.title', '', 'trim');
            $cover = input('post.cover', '', 'trim');
            $video_url= input('post.video_url', '', 'trim');
            $product_id = input('post.product_id', '', 'trim');

            if (!$cover) {
                return $this->ajaxError("封面不能为空");
            }

            if (!$video_url) {
                return $this->ajaxError("视频不能为空");
            }

            $count = model('ProductVideo')->where(['product_id'=>$product_id,'title'=>$title])->find();
            if ($count) {
                return $this->ajaxError("标题已存在,请重新填写");
            }

            $data = [];
            $data['title'] = $title;
            $data['cover'] = $cover;
            $data['video_url'] = $video_url;
            $data['product_id'] = $product_id;

            $res = model('ProductVideo')->save($data);
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        } else {
            $product_id = input('get.product_id' , '0', 'trim');
            return $this->fetch("Product/ProductVideoAdd", ['product_id'=>$product_id]);
        }
    }

    /**
     *
     * 产品视频编辑
     *
     */
    public function ProductVideoEdit() {
        if ($this->request->isGet()) {
            $video_id = input('get.video_id', '0', 'trim');
            $detail = model('ProductVideo')->where('video_id',$video_id)->find();
            return $this->fetch("Product/ProductVideoAdd", ['detail'=>$detail, 'product_id'=>$detail['product_id']]);
        } elseif ($this->request->isPost()) {
            $video_id= input('post.video_id', '0', 'trim');
            $title = input('post.title', '', 'trim');
            $cover = input('post.cover', '', 'trim');
            $video_url= input('post.video_url', '', 'trim');
            $product_id = input('post.product_id', '', 'trim');

            $row = model("ProductVideo")->where(['video_id'=>$video_id])->find();
            if ($row['title'] != $title) {
                $count = model('ProductVideo')->where(['title'=>$title])->count();
                if ($count) {
                    return $this->ajaxError("标题已存在,请重新填写");
                }
            }

            $data = [];
            $data['title'] = $title;
            $data['cover'] = $cover;
            $data['video_url'] = $video_url;
            $data['video_id'] = $video_id;
            $data['product_id'] = $product_id;

            $res = model('ProductVideo')->save($data,['video_id'=>$data['video_id']]);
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
     * 产品视频删除
     *
     */
    public function ProductVideoDel() {
        if ($this->request->isPost()) {
            $video_id = input('post.video_id', '0', 'trim');
            $result = model('ProductVideo')->get(['video_id'=>$video_id]);
            if (!$result) {
                return $this->ajaxError('参数非法');
            }

            $res = model('ProductVideo')->where(array('video_id' => $video_id))->delete();
            if ($res === false) {
                return $this->ajaxError('操作失败');
            } else {
                return $this->ajaxSuccess('操作成功');
            }
        }
    }

    /**
     * @action 工厂信息
     * @return boolean
     *
     */
    public function factory() {
        if ($this->request->isGet()) {
            $product_id = input('get.product_id' , '0', 'trim');
            $row = model('Product')->alias('a')
                 ->join('ProductFactory b', 'a.product_id=b.product_id', 'left')
                 ->join('ProductCategory c', 'a.parent_id=c.category_id', 'left')
                 ->field('a.product_id,a.product_name,a.code,a.category_id,b.factory_name,b.contact,b.mobile,b.wechat,c.category_name as parent_name')
                 ->where(['a.product_id'=>$product_id])
                 ->find();
            $product_category = model('ProductCategory')->column('category_id,category_name');
            return $this->fetch("Product/factory",["detail"=>$row, 'product_category'=>$product_category]);
        } elseif ($this->request->isPost()) {
            $postData = input('post.');
            unset($postData['file']);
            unset($postData['code']);
            unset($postData['category_id']);
            unset($postData['product_name']);
            if (!$postData['product_id']) {
                return ajaxError('参数非法');
            }
            $row = model('Product')->where('product_id', $postData['product_id'])->find();
            if (empty($row)) {
                return ajaxError('参数错误');
            }
            $specs = model('ProductFactory')->where(['product_id'=>$postData['product_id']])->find();
            if (empty($specs)) {
                $res = model('ProductFactory')->save($postData);
            } else {
                $res = model('ProductFactory')->save($postData, ['product_id'=>$postData['product_id']]);
            }
            if ($res === false) {
                return ajaxError('操作失败');
            } else {
                return ajaxSuccess('操作成功');
            }
        }
    }
}