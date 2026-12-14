<?php

namespace app\common\datas;

class Product {
	
	public static $_product_category = [
		'status' => ['1'=>'开启','2'=>'关闭'],
	];

    public static $_product = [
        'status' => ['0'=>'上架','1'=>'下架'],
        'is_hit' => ['0'=>'是','1'=>'否'],
    ];

    public static $_product_specs = [
        'status' => ['0'=>'上架','1'=>'下架'],
        'is_hit' => ['0'=>'是','1'=>'否'],
        'is_arriagefree' => ['0'=>'包含','1'=>'不包含'],
        'is_custom_logo' => ['0'=>'支持','1'=>'不支持'],
    ];

    public static $_product_specs_cost = [
        'status' => ['0'=>'开启','1'=>'关闭'],
    ];

    public static $_product_video = [
        'status' => ['0'=>'开启','1'=>'关闭'],
    ];

    public static $_product_instructions = [
        'status' => ['0'=>'开启','1'=>'关闭'],
    ];

    public static $_product_specs_manual = [
        'status' => ['0'=>'开启','1'=>'关闭'],
    ];
}