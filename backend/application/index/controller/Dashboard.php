<?php

namespace app\index\controller;

use think\Db;

/**
 * 主页（工作台）概览：登录后进入主页所需的统计数据。
 */
class Dashboard extends ApiController
{
    /**
     * GET /api/dashboard 返回主页概览数据。
     *
     * @return mixed
     */
    public function index()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $today = date('Y-m-d');

        return $this->ok(
            array(
                'product_count' => Db::name('product')->count(),
                'unit_count' => Db::name('unit')->count(),
                'sale_order_count' => Db::name('sale_order')->count(),
                'today_sale_count' => Db::name('sale_order')
                    ->where('order_date', $today)
                    ->count(),
                'today_sale_amount' => (float)Db::name('sale_order')
                    ->where('order_date', $today)
                    ->sum('total_amount'),
            )
        );
    }
}
