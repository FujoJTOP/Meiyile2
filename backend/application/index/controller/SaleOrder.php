<?php

namespace app\index\controller;

use think\Db;

/**
 * 销售单（送货单）录入：单据头 + 商品明细。
 *
 * 明细单价联动购买单位的适用价格：myl_unit.price_type 指向 myl_product 的
 * 一个价格字段，前端在选定购买单位后据此取单价；金额在服务端按数量×单价复算。
 */
class SaleOrder extends ApiController
{
    /**
     * GET /api/sale-orders 分页列表。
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
            $where['order_no|customer_name|handler'] = array('like', '%' . $keyword . '%');
        }

        $from = trim((string)$this->input('from', ''));
        $to = trim((string)$this->input('to', ''));
        if ($from !== '') {
            $where['order_date'] = array('>=', $from);
        }
        if ($to !== '') {
            $where['order_date'] = array('<=', $to);
        }

        $total = Db::name('sale_order')->where($where)->count();
        $items = Db::name('sale_order')
            ->where($where)
            ->order('order_date', 'desc')
            ->order('id', 'desc')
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
     * GET /api/sale-orders/next-no?date=.. 预览下一个单据编号（录入页显示）。
     *
     * @return mixed
     */
    public function nextNo()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $date = (string)$this->input('date', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $date = date('Y-m-d');
        }

        return $this->ok(
            array(
                'order_no' => $this->nextOrderNo($date),
                'date' => $date,
            )
        );
    }

    /**
     * GET /api/sale-orders/:id 单据详情（含明细）。
     *
     * @param int $id
     * @return mixed
     */
    public function detail($id = 0)
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $id = (int)$id;
        $order = Db::name('sale_order')->where('id', $id)->find();
        if ($order === null) {
            return $this->failure('销售单不存在', 4004);
        }

        $order['items'] = Db::name('sale_order_item')
            ->where('order_id', $id)
            ->order('id', 'asc')
            ->select();

        return $this->ok($order);
    }

    /**
     * POST /api/sale-orders 保存销售单（单据 + 明细，事务）。
     *
     * @return mixed
     */
    public function save()
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $orderData = $this->readOrderInput();
        $validation = $this->validateOrder($orderData);
        if ($validation !== null) {
            return $validation;
        }

        $items = $this->readItemsInput();
        if (empty($items)) {
            return $this->failure('请至少添加一条商品明细', 4001);
        }

        $now = date('Y-m-d H:i:s');
        $orderData['order_no'] = $this->nextOrderNo($orderData['order_date']);
        $orderData['created_by'] = $this->currentAdminName();
        $orderData['created_at'] = $now;
        $orderData['updated_by'] = '';
        $orderData['updated_at'] = null;

        Db::startTrans();
        try {
            $orderId = Db::name('sale_order')->insertGetId($orderData);

            $totalQty = 0;
            $totalAmount = 0;
            foreach ($items as &$item) {
                $amount = round($item['qty'] * $item['price'], 2);
                $discounted = round($amount * (1 - $orderData['discount'] / 100), 2);
                $item['order_id'] = $orderId;
                $item['amount'] = $amount;
                $item['discounted_amount'] = $discounted;
                $totalQty += $item['qty'];
                $totalAmount += $amount;
            }
            unset($item);

            Db::name('sale_order_item')->insertAll($items);

            $payable = round($totalAmount - $orderData['discount_amount'], 2);
            Db::name('sale_order')->where('id', $orderId)->update(array(
                'total_qty' => $totalQty,
                'total_amount' => $totalAmount,
                'payable_amount' => $payable,
                'updated_at' => $now,
            ));

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return $this->failure('保存失败：' . $e->getMessage(), 5000);
        }

        return $this->ok($this->loadOrder($orderId), '已保存销售单');
    }

    /**
     * DELETE /api/sale-orders/:id 删除销售单（含明细）。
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
        $order = Db::name('sale_order')->where('id', $id)->find();
        if ($order === null) {
            return $this->failure('销售单不存在', 4004);
        }

        Db::startTrans();
        try {
            Db::name('sale_order_item')->where('order_id', $id)->delete();
            Db::name('sale_order')->where('id', $id)->delete();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return $this->failure('删除失败', 5000);
        }

        return $this->ok(null, '已删除销售单');
    }

    /**
     * 生成单据编号：XS-YYYY-MM-DD-当日序号（5 位）。
     *
     * @param string $date
     * @return string
     */
    private function nextOrderNo($date)
    {
        $prefix = 'XS-' . $date . '-';
        $count = Db::name('sale_order')
            ->where('order_no', 'like', $prefix . '%')
            ->count();
        return $prefix . str_pad((string)($count + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * @param int $id
     * @return array
     */
    private function loadOrder($id)
    {
        $order = Db::name('sale_order')->where('id', $id)->find();
        $order['items'] = Db::name('sale_order_item')
            ->where('order_id', $id)
            ->order('id', 'asc')
            ->select();
        return $order;
    }

    /**
     * @return array
     */
    private function readOrderInput()
    {
        $orderDate = (string)$this->input('order_date', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $orderDate)) {
            $orderDate = date('Y-m-d');
        }

        $receiveDate = (string)$this->input('receive_date', '');
        if ($receiveDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $receiveDate)) {
            $receiveDate = '';
        }

        $customerId = (int)$this->input('customer_id', 0);
        $customer = Db::name('unit')->where('id', $customerId)->find();
        $customerName = $customer ? $customer['full_name'] : '';

        return array(
            'order_date' => $orderDate,
            'customer_id' => $customerId,
            'customer_name' => $customerName,
            'handler' => trim((string)$this->input('handler', '')),
            'dept' => trim((string)$this->input('dept', '')),
            'receive_date' => $receiveDate !== '' ? $receiveDate : null,
            'warehouse' => trim((string)$this->input('warehouse', '')),
            'summary' => trim((string)$this->input('summary', '')),
            'note' => trim((string)$this->input('note', '')),
            'discount' => $this->num('discount', 0, 2),
            'receive_account' => trim((string)$this->input('receive_account', '')),
            'receive_amount' => $this->num('receive_amount', 0, 2),
            'discount_amount' => $this->num('discount_amount', 0, 2),
        );
    }

    /**
     * @param array $orderData
     * @return mixed|null
     */
    private function validateOrder(array $orderData)
    {
        if ($orderData['customer_id'] <= 0) {
            return $this->failure('请选择购买单位', 4001);
        }
        if (mb_strlen($orderData['handler']) > 32
            || mb_strlen($orderData['summary']) > 255
            || mb_strlen($orderData['note']) > 500) {
            return $this->failure('字段长度超限', 4001);
        }
        return null;
    }

    /**
     * @return array
     */
    private function readItemsInput()
    {
        $items = $this->input('items', array());
        if (!is_array($items)) {
            return array();
        }

        $result = array();
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $productId = (int)(isset($row['product_id']) ? $row['product_id'] : 0);
            if ($productId <= 0) {
                continue;
            }

            $product = Db::name('product')->where('id', $productId)->find();
            if ($product === null) {
                continue;
            }

            $result[] = array(
                'product_id' => $productId,
                'code' => $product['code'],
                'barcode' => $product['barcode'],
                'full_name' => $product['full_name'],
                'unit_relation' => $this->num('unit_relation', 1, 2, $row),
                'qty' => $this->num('qty', 0, 2, $row),
                'price' => $this->num('price', 0, 3, $row),
                'note' => trim((string)(isset($row['note']) ? $row['note'] : '')),
                'retail_price' => isset($product['retail_price'])
                    ? round((float)$product['retail_price'], 3) : 0,
                'status' => '',
            );
        }

        return $result;
    }

    /**
     * @param string $key
     * @param float $default
     * @param int $precision
     * @param array|null $source
     * @return float
     */
    private function num($key, $default, $precision, $source = null)
    {
        $value = $this->input($key, $default);
        if (is_array($source)) {
            $value = isset($source[$key]) ? $source[$key] : $default;
        }
        if (is_string($value) && trim($value) === '') {
            $value = $default;
        }
        return round((float)$value, $precision);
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
}
