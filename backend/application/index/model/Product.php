<?php

namespace app\index\model;

use think\Model;

/**
 * 商品信息。字段与第一版 ERP 导出的《商品信息表》一致。
 */
class Product extends Model
{
    protected $name = 'product';

    // 价格与计价相关字段，按表结构顺序维护。
    public static $priceFields = array(
        'retail_price',
        'transfer_price',
        'counter_price',
        'member_price',
        'delivery_price',
        'reference_cost',
        'recent_cost',
        'min_price',
        'factory_price_xd',
        'second_station_price_xd',
        'factory_price',
        'fresh_price',
    );

    protected $type = array(
        'id' => 'integer',
        'unit_relation' => 'float',
        'has_image' => 'integer',
        'batch_manage' => 'integer',
    );
}
