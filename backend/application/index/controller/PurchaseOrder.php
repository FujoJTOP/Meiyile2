<?php

namespace app\index\controller;

use think\Db;

/**
 * 进货单（采购单）录入：单据头 + 商品明细。
 *
 * 与销售单互补：供货单位/收货仓库，明细含行级折扣、折后单价、折后金额，
 * 底部付款/优惠；金额在服务端按数量×单价复算。
 */
class PurchaseOrder extends ApiController
{
    /**
     * GET /api/purchase-orders 分页列表。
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
            $where['order_no|supplier_name|handler'] = array('like', '%' . $keyword . '%');
        }

        $from = trim((string)$this->input('from', ''));
        $to = trim((string)$this->input('to', ''));
        if ($from !== '') {
            $where['order_date'] = array('>=', $from);
        }
        if ($to !== '') {
            $where['order_date'] = array('<=', $to);
        }

        $total = Db::name('purchase_order')->where($where)->count();
        $items = Db::name('purchase_order')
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
     * GET /api/purchase-orders/next-no?date=.. 预览下一个单据编号。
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
     * GET /api/purchase-orders/:id 单据详情（含明细）。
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
        $order = Db::name('purchase_order')->where('id', $id)->find();
        if ($order === null) {
            return $this->failure('进货单不存在', 4004);
        }

        $order['items'] = Db::name('purchase_order_item')
            ->where('order_id', $id)
            ->order('id', 'asc')
            ->select();

        return $this->ok($order);
    }

    /**
     * POST /api/purchase-orders 保存进货单（单据 + 明细，事务）。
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
            $orderId = Db::name('purchase_order')->insertGetId($orderData);

            $totalQty = 0;
            $totalAmount = 0;
            $totalDiscounted = 0;
            foreach ($items as &$item) {
                $amount = round($item['qty'] * $item['price'], 2);
                $discountedPrice = round(
                    $item['price'] * (1 - $item['discount'] / 100),
                    3
                );
                $discountedAmount = round($amount * (1 - $item['discount'] / 100), 2);
                $item['order_id'] = $orderId;
                $item['amount'] = $amount;
                $item['discounted_price'] = $discountedPrice;
                $item['discounted_amount'] = $discountedAmount;
                $totalQty += $item['qty'];
                $totalAmount += $amount;
                $totalDiscounted += $discountedAmount;
            }
            unset($item);

            Db::name('purchase_order_item')->insertAll($items);

            $payable = round($totalDiscounted - $orderData['discount_amount'], 2);
            Db::name('purchase_order')->where('id', $orderId)->update(array(
                'total_qty' => $totalQty,
                'total_amount' => $totalAmount,
                'total_discounted' => $totalDiscounted,
                'payable_amount' => $payable,
                'updated_at' => $now,
            ));

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return $this->failure('保存失败：' . $e->getMessage(), 5000);
        }

        return $this->ok($this->loadOrder($orderId), '已保存进货单');
    }

    /**
     * DELETE /api/purchase-orders/:id 删除进货单（含明细）。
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
        $order = Db::name('purchase_order')->where('id', $id)->find();
        if ($order === null) {
            return $this->failure('进货单不存在', 4004);
        }

        Db::startTrans();
        try {
            Db::name('purchase_order_item')->where('order_id', $id)->delete();
            Db::name('purchase_order')->where('id', $id)->delete();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            return $this->failure('删除失败', 5000);
        }

        return $this->ok(null, '已删除进货单');
    }

    /**
     * @param string $date
     * @return string
     */
    private function nextOrderNo($date)
    {
        $prefix = 'JH-' . $date . '-';
        $count = Db::name('purchase_order')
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
        $order = Db::name('purchase_order')->where('id', $id)->find();
        $order['items'] = Db::name('purchase_order_item')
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

        $payDate = (string)$this->input('pay_date', '');
        if ($payDate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $payDate)) {
            $payDate = '';
        }

        $supplierId = (int)$this->input('supplier_id', 0);
        $supplier = Db::name('unit')->where('id', $supplierId)->find();
        $supplierName = $supplier ? $supplier['full_name'] : '';

        return array(
            'order_date' => $orderDate,
            'supplier_id' => $supplierId,
            'supplier_name' => $supplierName,
            'handler' => trim((string)$this->input('handler', '')),
            'dept' => trim((string)$this->input('dept', '')),
            'pay_date' => $payDate !== '' ? $payDate : null,
            'warehouse' => trim((string)$this->input('warehouse', '')),
            'summary' => trim((string)$this->input('summary', '')),
            'note' => trim((string)$this->input('note', '')),
            'discount' => $this->num('discount', 0, 2),
            'pay_account' => trim((string)$this->input('pay_account', '')),
            'pay_amount' => $this->num('pay_amount', 0, 2),
            'discount_amount' => $this->num('discount_amount', 0, 2),
        );
    }

    /**
     * @param array $orderData
     * @return mixed|null
     */
    private function validateOrder(array $orderData)
    {
        if ($orderData['supplier_id'] <= 0) {
            return $this->failure('请选择供货单位', 4001);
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
                'full_name' => $product['full_name'],
                'warehouse_no' => trim((string)(isset($row['warehouse_no']) ? $row['warehouse_no'] : '')),
                'warehouse_name' => trim((string)(isset($row['warehouse_name']) ? $row['warehouse_name'] : '')),
                'unit_relation' => $this->num('unit_relation', 1, 2, $row),
                'aux_qty' => $this->num('aux_qty', 0, 2, $row),
                'qty' => $this->num('qty', 0, 2, $row),
                'price' => $this->num('price', 0, 3, $row),
                'discount' => $this->num('discount', 0, 2, $row),
                'note' => trim((string)(isset($row['note']) ? $row['note'] : '')),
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
