<?php

namespace app\index\controller;

use think\Db;

/**
 * 单位信息维护（基本信息 -> 单位信息）。
 *
 * 「适用价格」字段存的是 myl_product 的价格字段名（如 transfer_price），
 * 与商品信息的价格体系一一对应，见 app_apply_price_types()。
 */
class Unit extends ApiController
{
    /**
     * GET /api/price-types 返回适用价格类型（键 = 商品价格字段名）。
     *
     * @return mixed
     */
    public function priceTypes()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $items = array();
        foreach (app_apply_price_types() as $key => $label) {
            $items[] = array('key' => $key, 'label' => $label);
        }

        return $this->ok($items);
    }

    /**
     * GET /api/units 分页列表，支持编号/全名/简名模糊搜索、状态和分类过滤。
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
            $where['unit_no|full_name|short_name|pinyin_code'] = array('like', '%' . $keyword . '%');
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

        $total = Db::name('unit')->where($where)->count();
        $items = Db::name('unit')
            ->where($where)
            ->order('unit_no', 'asc')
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
     * POST /api/units 新增单位。
     *
     * @return mixed
     */
    public function save()
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $data = $this->readUnitInput();
        $validation = $this->validateUnit($data);
        if ($validation !== null) {
            return $validation;
        }

        $exists = Db::name('unit')->where('unit_no', $data['unit_no'])->count();
        if ($exists > 0) {
            return $this->failure('单位编号已存在：' . $data['unit_no'], 4001);
        }

        $now = date('Y-m-d H:i:s');
        $data['created_by'] = $this->currentAdminName();
        $data['created_at'] = $now;
        $data['updated_by'] = '';
        $data['updated_at'] = null;

        $id = Db::name('unit')->insertGetId($data);
        $item = Db::name('unit')->where('id', $id)->find();

        return $this->ok($item, '已新增单位');
    }

    /**
     * PUT /api/units/:id 修改单位。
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
        $item = Db::name('unit')->where('id', $id)->find();
        if ($item === null) {
            return $this->failure('单位不存在', 4004);
        }

        $data = $this->readUnitInput();
        // 客户端不带 category_id 时保留原分类，避免误归到未分类。
        if (!array_key_exists('category_id', $this->payload())) {
            $data['category_id'] = (int)$item['category_id'];
        }
        $validation = $this->validateUnit($data);
        if ($validation !== null) {
            return $validation;
        }

        if ($data['unit_no'] !== $item['unit_no']) {
            $exists = Db::name('unit')
                ->where('unit_no', $data['unit_no'])
                ->where('id', '<>', $id)
                ->count();
            if ($exists > 0) {
                return $this->failure('单位编号已存在：' . $data['unit_no'], 4001);
            }
        }

        $data['updated_by'] = $this->currentAdminName();
        $data['updated_at'] = date('Y-m-d H:i:s');

        Db::name('unit')->where('id', $id)->update($data);
        $item = Db::name('unit')->where('id', $id)->find();

        return $this->ok($item, '已保存修改');
    }

    /**
     * DELETE /api/units/:id 删除单位。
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
        $item = Db::name('unit')->where('id', $id)->find();
        if ($item === null) {
            return $this->failure('单位不存在', 4004);
        }

        Db::name('unit')->where('id', $id)->delete();

        return $this->ok(null, '已删除单位');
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
     * Read and normalize the editable unit fields from the request body.
     *
     * @return array
     */
    private function readUnitInput()
    {
        $textFields = array(
            'unit_no', 'full_name', 'short_name', 'pinyin_code', 'price_type',
            'status', 'province', 'city', 'district', 'address', 'phone',
            'email', 'contact1', 'contact2', 'mobile1', 'mobile2',
            'default_handler', 'zip_code', 'region_name', 'bank_name',
            'bank_account', 'tax_no', 'remark',
        );

        $data = array();
        foreach ($textFields as $field) {
            $data[$field] = trim((string)$this->input($field, ''));
        }

        $data['exchange_days'] = max(0, (int)$this->input('exchange_days', 0));
        $exchangeRatio = $this->input('exchange_ratio', 100);
        if (is_string($exchangeRatio) && trim($exchangeRatio) === '') {
            $exchangeRatio = 100;
        }
        $data['exchange_ratio'] = round((float)$exchangeRatio, 2);

        $categoryId = (int)$this->input('category_id', 0);
        $data['category_id'] = $categoryId > 0 ? $categoryId : 0;

        return $data;
    }

    /**
     * @param array $data
     * @return mixed|null
     */
    private function validateUnit(array $data)
    {
        if ($data['unit_no'] === '') {
            return $this->failure('请输入单位编号', 4001);
        }
        if ($data['full_name'] === '') {
            return $this->failure('请输入单位全名', 4001);
        }
        if (mb_strlen($data['unit_no']) > 32 || mb_strlen($data['full_name']) > 128) {
            return $this->failure('单位编号或全名过长', 4001);
        }

        // 适用价格必须是商品信息价格字段之一（空 = 无）。
        $priceTypes = app_apply_price_types();
        if ($data['price_type'] !== '' && !array_key_exists($data['price_type'], $priceTypes)) {
            return $this->failure('适用价格不在商品价格体系中', 4001);
        }

        if ($data['category_id'] > 0) {
            $exists = Db::name('unit_category')
                ->where('id', $data['category_id'])
                ->count();
            if ($exists === 0) {
                return $this->failure('所属分类不存在', 4001);
            }
        }

        return null;
    }
}
