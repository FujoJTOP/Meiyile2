-- 进货单（采购单）录入：单据头 + 商品明细。
-- 与销售单互补：供货单位/收货仓库，明细含行级折扣、折后单价、折后金额，底部付款/优惠。
SET NAMES utf8mb4;
-- 导入时必须指定 utf8mb4：
--   mysql --default-character-set=utf8mb4 ... < 007_create_purchase_order.sql

CREATE TABLE IF NOT EXISTS `myl_purchase_order` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '单据编号',
  `order_date` DATE NOT NULL COMMENT '录单日期',
  `supplier_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '供货单位',
  `supplier_name` VARCHAR(128) NOT NULL DEFAULT '' COMMENT '供货单位名称',
  `handler` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '经手人',
  `dept` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '部门',
  `pay_date` DATE NULL DEFAULT NULL COMMENT '付款日期',
  `warehouse` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '收货仓库',
  `summary` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '摘要',
  `note` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '附加说明',
  `discount` DECIMAL(6,2) NOT NULL DEFAULT 0 COMMENT '整单折扣(%)',
  `total_qty` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '合计数量',
  `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '合计金额',
  `total_discounted` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '合计折后金额',
  `pay_account` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '付款账户',
  `pay_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '付款金额',
  `discount_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '优惠金额',
  `payable_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '优惠后金额',
  `status` VARCHAR(16) NOT NULL DEFAULT '已保存' COMMENT '状态（已保存/草稿）',
  `created_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '创建人',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  `updated_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '修改人',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_order_date` (`order_date`),
  KEY `idx_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='进货单';

CREATE TABLE IF NOT EXISTS `myl_purchase_order_item` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL COMMENT '所属进货单',
  `product_id` INT UNSIGNED NOT NULL COMMENT '商品',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '商品编码',
  `full_name` VARCHAR(128) NOT NULL DEFAULT '' COMMENT '商品全名',
  `warehouse_no` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '仓库编号',
  `warehouse_name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '仓库全名',
  `unit_relation` DECIMAL(10,2) NOT NULL DEFAULT 1 COMMENT '单位关系',
  `aux_qty` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '辅助数量',
  `qty` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '数量',
  `price` DECIMAL(14,3) NOT NULL DEFAULT 0 COMMENT '单价',
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '金额',
  `discount` DECIMAL(6,2) NOT NULL DEFAULT 0 COMMENT '折扣(%)',
  `discounted_price` DECIMAL(14,3) NOT NULL DEFAULT 0 COMMENT '折后单价',
  `discounted_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '折后金额',
  `note` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '单据备注',
  `status` VARCHAR(16) NOT NULL DEFAULT '' COMMENT '状态',
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='进货单明细';
