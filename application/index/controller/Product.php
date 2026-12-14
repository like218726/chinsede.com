<?php


namespace app\index\controller;


class Product extends Base
{
    public function index() {
        $product_category = $this->productCategory();
        $product_total = $this->productTotal();
        return $this->fetch('Product/index',['product_category'=>$product_category, 'product_total'=>$product_total]);
    }

    function productCategory() {
        $product_categorys = model('ProductCategory')->where(['status'=>1])->order('sort desc, category_id desc')->select();
        if (!empty($product_categorys)) {
            foreach ($product_categorys as $key=>$product_category) {
                $product_categorys[$key]['active'] = $key == 0 ? 'active' : '';
            }
        }
        return $product_categorys;
    }

    function productTotal() {
        $product_total = model('ProductSpecs')->where(['status'=>0])->count();
        return $product_total;
    }

    function getProducts() {
        $result = model('ProductSpecs')->alias('a')
                ->join('Product b', 'a.product_id=b.product_id', 'left')
                ->join('ProductCategory c', 'c.category_id=b.category_id', 'left')
                ->field('specs_id as id, a.sort, specs_name as name,image_url as poster,video_url as video, customized_service as description, c.category_name')
                ->where(['a.status'=>0])
                ->order('sort desc, id desc')
                ->select();

        if (!empty($result)) {
            foreach ($result as $key=>$value) {
                $result[$key]['poster'] = $value['poster'] != '' ? $value['poster'] : '';
                $result[$key]['video'] = $value['video'] != '' ? $value['video'] : '';
                $result[$key]['detailUrl'] = '{:url("product/detail", ["product_id" => '.$value["id"].'])}';
            }
        }

        return [
            'code' => 200,
            'data' => $result,
            'msg'  => '操作成功',
        ];
    }

    public function detail(){
        if ($this->request->isGet()) {
            $product_id = $this->request->param('product_id');
            $product_info = $this->productTitle($product_id);
            $product_images = $this->productImages($product_id);
            $product_image = $this->ProductImage($product_info['product_id']);
            $related_products = $this->relatedProducts($product_id);
            $product_video = $this->ProductVideo($product_id);
            $product_manual = $this->ProductSpecsManual($product_id);
            return $this->fetch('Product/detail', [
                'product_name'=>$product_info['product_name'],
                'specs_name'=>$product_info['specs_name'],
                'category_name'=>$product_info['category_name'],
                'product_info'=>$product_info,
                'product_images'=>$product_images,
                'product_image'=>$product_image,
                'related_products'=>$related_products,
                'product_video' => $product_video,
                'product_manual' => $product_manual
            ]);
        }
    }

    public function productTitle($product_id) {
        $product_info = model('ProductSpecs')->alias('a')
                      ->join('Product b', 'a.product_id=b.product_id', 'left')
                      ->join('ProductCategory c', 'c.category_id=b.category_id', 'left')
                      ->field('a.*,b.product_name, c.category_name')
                      ->where(['specs_id'=>$product_id])->find();
        return $product_info;
    }

    public function productImages($product_id) {
        $product_specs = model('ProductSpecs')->where(['specs_id'=>$product_id, 'status'=>0])->find();
        $specs_detail_image = explode(',', $product_specs['specs_detail_image']);
        $specs_detail_images = [];
        foreach ($specs_detail_image as $key=>$value) {
            $specs_detail_images[$key]['image_url'] = $value;
            $specs_detail_images[$key]['code'] = $product_specs['code'];
        }
        return $specs_detail_images;
    }
    public function productImages2($product_id) {
        $product_specs = model('ProductSpecs')->where(['specs_id'=>$product_id, 'status'=>0])->select();
        return $product_specs;
    }

    public function ProductImage($product_id) {
        $product_images = model('Product')->where(['product_id'=>$product_id])->find();
        $productimages = $product_images['product_images'] ? explode(',', $product_images['product_images']) : [];
        return $productimages;
    }

    public function ProductVideo($product_id) {
        $product_video = model('ProductSpecs')->alias('a')
            ->join('Product b', 'a.product_id=b.product_id', 'left')
            ->join('ProductVideo c', 'b.product_id=c.product_id', 'left')
            ->field('c.*')
            ->where(['a.specs_id'=>$product_id, 'c.status'=>0])
            ->order('video_id desc')
            ->select();

        return $product_video;
    }

    public function ProductSpecsManual($product_id) {
        $result = model('ProductSpecsManual')->where(['specs_id'=>$product_id, 'status'=>0])->select();
        return $result;
    }

    public function relatedProducts2($product_id) {
        $parent_id = model('ProductSpecs')->where(['specs_id'=>$product_id])->value('product_id');
        $related_products = model('ProductSpecs')->alias('a')
                          ->join('Product b', 'a.product_id=b.product_id', 'left')
                          ->field('a.*,b.customized_service')
                          ->where(['a.product_id'=>$parent_id, 'a.status'=>0, 'specs_id'=>['<>', $product_id]])
                          ->limit(0, 4)
                          ->order('a.specs_id desc')
                          ->select();

        if (!empty($related_products)) {
            foreach ($related_products as $key=>$value) {
                $related_products[$key]['image_url'] = $value['image_url'] ? $value['image_url'] : '';
                $related_products[$key]['video_url'] = $value['video_url'] ? $value['video_url'] : '';
            }
        }

        return $related_products;
    }

    public function relatedProducts($product_id)
    {
        // 1. 联表获取当前规格所属的分类ID（参数 product_id 实际为 specs_id）
        $current = model('ProductSpecs')
            ->alias('a')
            ->join('Product b', 'a.product_id=b.product_id')
            ->field('a.specs_id, b.category_id')
            ->where('a.specs_id', $product_id)
            ->where('a.status', 0)
            ->find();

        if (!$current) {
            return [];
        }

        $specs_id   = $current['specs_id'];
        $category_id = $current['category_id'];

        // 2. 统计同分类下其他启用规格的数量
        $countSame = model('ProductSpecs')
            ->alias('a')
            ->join('Product b', 'a.product_id=b.product_id')
            ->where('b.category_id', $category_id)
            ->where('a.specs_id', '<>', $specs_id)
            ->where('a.status', 0)
            ->count();

        // 3. 构建基础查询（排除自身，仅启用状态）
        $query = model('ProductSpecs')
            ->alias('a')
            ->join('Product b', 'a.product_id=b.product_id')
            ->field('a.specs_id, a.specs_name, a.sale_amount, a.image_url, a.video_url, b.customized_service')
            ->where('a.status', 0)
            ->where('a.specs_id', '<>', $specs_id);

        // 4. 根据同分类数量决定查询范围
        if ($countSame >= 4) {
            $query->where('b.category_id', $category_id);
        }
        // 否则不加分类限制，从全局随机取4条（或全部）

        // 5. 使用 orderRaw 实现随机排序（兼容 TP5.0）
        $result = $query->orderRaw('RAND()')->limit(4)->select();

        // 6. 格式化字段默认值
        if (!empty($result)) {
            foreach ($result as &$item) {
                $item['image_url'] = $item['image_url'] ?: '';
                $item['video_url'] = $item['video_url'] ?: '';
            }
        }

        return $result;
    }
}