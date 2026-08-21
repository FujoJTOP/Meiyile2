<?php

namespace app\index\controller;

use app\common\ApiResponse;
use think\Db;

/**
 * 商品信息维护（基本信息 -> 商品信息）。
 *
 * 字段集合与第一版 ERP 导出的《商品信息表》一致；业务录入和数据查询
 * 模块后续也复用这张表，不在控制器里做跨域业务编排。
 */
class Product extends ApiController
{
    private $textFields = array(
        'code',
        'full_name',
        'aux_unit',
        'barcode',
        'status',
        'pricing_mode',
        'product_attr',
    );

    private $intFields = array('has_image', 'batch_manage');

    /**
     * GET /api/products 分页列表，支持编号/名称/条码模糊搜索和状态过滤。
     *
     * @return mixed
     */
    public function index()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $page = max(1, (int)$this->input('page', 1));
        $pageSize = (int)$this->input('pageSize', 20);
        if ($pageSize < 1 || $pageSize > 200) {
            $pageSize = 20;
        }

        $where = array();

        $keyword = trim((string)$this->input('keyword', ''));
        if ($keyword !== '') {
            $where['code|full_name|barcode'] = array('like', '%' . $keyword . '%');
        }

        $status = (string)$this->input('status', '');
        if ($status !== '' && $status !== 'all') {
            if ($status === 'active' || $status === '在用') {
                $where['status'] = '';
            } else {
                $where['status'] = $status;
            }
        }

        $categoryId = (int)$this->input('categoryId', 0);
        if ($categoryId > 0) {
            $where['category_id'] = $categoryId;
        }

        $total = Db::name('product')->where($where)->count();
        $items = Db::name('product')
            ->where($where)
            ->order('id', 'asc')
            ->page($page, $pageSize)
            ->select();

        return $this->ok(
            array(
                'items' => $items,
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
            )
        );
    }

    /**
     * POST /api/products 新增商品。
     *
     * @return mixed
     */
    public function save()
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $data = $this->readProductInput();
        $validation = $this->validateProduct($data);
        if ($validation !== null) {
            return $validation;
        }

        $exists = Db::name('product')->where('code', $data['code'])->count();
        if ($exists > 0) {
            return $this->failure('商品编号已存在：' . $data['code'], 4001);
        }

        $now = date('Y-m-d H:i:s');
        $data['created_by'] = $this->currentAdminName();
        $data['created_at'] = $now;
        $data['updated_by'] = '';
        $data['updated_at'] = null;

        $id = Db::name('product')->insertGetId($data);
        $item = Db::name('product')->where('id', $id)->find();

        return $this->ok($item, '已新增商品');
    }

    /**
     * PUT /api/products/:id 修改商品。
     *
     * @param int $id
     * @return mixed
     */
    public function update($id = 0)
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $id = (int)$id;
        $item = Db::name('product')->where('id', $id)->find();
        if ($item === null) {
            return $this->failure('商品不存在', 4004);
        }

        $data = $this->readProductInput();
        // 客户端不带 category_id 时保留原分类，避免误归到未分类。
        if (!array_key_exists('category_id', $this->payload())) {
            $data['category_id'] = (int)$item['category_id'];
        }
        $validation = $this->validateProduct($data);
        if ($validation !== null) {
            return $validation;
        }

        if ($data['code'] !== $item['code']) {
            $exists = Db::name('product')
                ->where('code', $data['code'])
                ->where('id', '<>', $id)
                ->count();
            if ($exists > 0) {
                return $this->failure('商品编号已存在：' . $data['code'], 4001);
            }
        }

        $data['updated_by'] = $this->currentAdminName();
        $data['updated_at'] = date('Y-m-d H:i:s');

        Db::name('product')->where('id', $id)->update($data);
        $item = Db::name('product')->where('id', $id)->find();

        return $this->ok($item, '已保存修改');
    }

    /**
     * DELETE /api/products/:id 删除商品。
     *
     * @param int $id
     * @return mixed
     */
    public function delete($id = 0)
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $id = (int)$id;
        $item = Db::name('product')->where('id', $id)->find();
        if ($item === null) {
            return $this->failure('商品不存在', 4004);
        }

        Db::name('product')->where('id', $id)->delete();

        return $this->ok(null, '已删除商品');
    }

    /**
     * Shared login + same-origin + CSRF guard for mutation endpoints.
     *
     * @return mixed|null
     */
    private function guardMutation()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        return $this->securityFailure();
    }

    /**
     * Read and normalize the editable product fields from the request body.
     *
     * @return array
     */
    private function readProductInput()
    {
        $data = array(
            'unit_relation' => 1.0,
        );

        foreach ($this->textFields as $field) {
            $data[$field] = trim((string)$this->input($field, ''));
        }

        foreach (array('retail_price', 'transfer_price', 'counter_price', 'member_price',
            'delivery_price', 'reference_cost', 'recent_cost', 'min_price',
            'factory_price_xd', 'second_station_price_xd', 'factory_price',
            'fresh_price') as $field) {
            $value = $this->input($field, 0);
            if (is_string($value) && trim($value) === '') {
                $value = 0;
            }
            $data[$field] = round((float)$value, 3);
        }

        $unitRelation = $this->input('unit_relation', 1);
        if (is_string($unitRelation) && trim($unitRelation) === '') {
            $unitRelation = 1;
        }
        $data['unit_relation'] = round((float)$unitRelation, 2);

        foreach ($this->intFields as $field) {
            $data[$field] = (int)(bool)$this->input($field, 0);
        }

        $categoryId = (int)$this->input('category_id', 0);
        $data['category_id'] = $categoryId > 0 ? $categoryId : 0;

        return $data;
    }

    /**
     * @param array $data
     * @return mixed|null
     */
    private function validateProduct(array $data)
    {
        if ($data['code'] === '') {
            return $this->failure('请输入商品编号', 4001);
        }
        if ($data['full_name'] === '') {
            return $this->failure('请输入商品全名', 4001);
        }
        if (mb_strlen($data['code']) > 32 || mb_strlen($data['full_name']) > 128) {
            return $this->failure('商品编号或名称过长', 4001);
        }
        if ($data['category_id'] > 0) {
            $exists = Db::name('product_category')
                ->where('id', $data['category_id'])
                ->count();
            if ($exists === 0) {
                return $this->failure('所属分类不存在', 4001);
            }
        }

        return null;
    }
}
