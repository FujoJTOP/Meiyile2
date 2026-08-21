<?php

namespace app\index\controller;

use think\Db;

/**
 * 业务录入：全部类型单据统一列表（销售单 / 进货单 / …）。
 *
 * 各单据表结构不同，按类型分别查询后映射为统一字段（type/type_name/party_name），
 * 合并后按录单日期倒序分页。新单据类型接入时只需在 index() 中追加一个分支。
 */
class EntryOrder extends ApiController
{
    /**
     * GET /api/entry-orders?type=sale|purchase&keyword=..&from=..&to=..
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

        $type = trim((string)$this->input('type', ''));
        $keyword = trim((string)$this->input('keyword', ''));
        $from = trim((string)$this->input('from', ''));
        $to = trim((string)$this->input('to', ''));

        $rows = array();

        if ($type === '' || $type === 'sale') {
            $where = array();
            if ($keyword !== '') {
                $where['order_no|customer_name|handler'] = array('like', '%' . $keyword . '%');
            }
            if ($from !== '') {
                $where['order_date'] = array('>=', $from);
            }
            if ($to !== '') {
                $where['order_date'] = array('<=', $to);
            }

            foreach (Db::name('sale_order')->where($where)->select() as $row) {
                $rows[] = array(
                    'id' => (int)$row['id'],
                    'type' => 'sale',
                    'type_name' => '销售单',
                    'order_no' => $row['order_no'],
                    'order_date' => $row['order_date'],
                    'party_name' => $row['customer_name'],
                    'party_role' => '购买单位',
                    'handler' => $row['handler'],
                    'total_amount' => $row['total_amount'],
                    'payable_amount' => $row['payable_amount'],
                    'status' => $row['status'],
                    'created_by' => $row['created_by'],
                    'created_at' => $row['created_at'],
                );
            }
        }

        if ($type === '' || $type === 'purchase') {
            $where = array();
            if ($keyword !== '') {
                $where['order_no|supplier_name|handler'] = array('like', '%' . $keyword . '%');
            }
            if ($from !== '') {
                $where['order_date'] = array('>=', $from);
            }
            if ($to !== '') {
                $where['order_date'] = array('<=', $to);
            }

            foreach (Db::name('purchase_order')->where($where)->select() as $row) {
                $rows[] = array(
                    'id' => (int)$row['id'],
                    'type' => 'purchase',
                    'type_name' => '进货单',
                    'order_no' => $row['order_no'],
                    'order_date' => $row['order_date'],
                    'party_name' => $row['supplier_name'],
                    'party_role' => '供货单位',
                    'handler' => $row['handler'],
                    'total_amount' => $row['total_amount'],
                    'payable_amount' => $row['payable_amount'],
                    'status' => $row['status'],
                    'created_by' => $row['created_by'],
                    'created_at' => $row['created_at'],
                );
            }
        }

        usort($rows, function ($a, $b) {
            $cmp = strcmp((string)$b['order_date'], (string)$a['order_date']);
            if ($cmp !== 0) {
                return $cmp;
            }
            $cmp = strcmp((string)$b['created_at'], (string)$a['created_at']);
            if ($cmp !== 0) {
                return $cmp;
            }
            return (int)$b['id'] - (int)$a['id'];
        });

        $total = count($rows);
        $items = array_slice($rows, ($page - 1) * $pageSize, $pageSize);

        return $this->ok(
            array(
                'items' => $items,
                'page' => $page,
                'pageSize' => $pageSize,
                'total' => $total,
            )
        );
    }
}
