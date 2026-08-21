-- 销售单（送货单）录入：单据头 + 商品明细。
-- 单据编号 XS-YYYY-MM-DD-序号；明细单价联动购买单位的适用价格（myl_unit.price_type 指向 myl_product 价格字段）。
SET NAMES utf8mb4;
-- 导入时必须指定 utf8mb4：
--   mysql --default-character-set=utf8mb4 ... < 005_create_sale_order.sql

CREATE TABLE IF NOT EXISTS `myl_sale_order` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_no` VARCHAR(40) NOT NULL DEFAULT '' COMMENT '单据编号',
  `order_date` DATE NOT NULL COMMENT '录单日期',
  `customer_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '购买单位',
  `customer_name` VARCHAR(128) NOT NULL DEFAULT '' COMMENT '购买单位名称',
  `handler` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '经手人',
  `dept` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '部门',
  `receive_date` DATE NULL DEFAULT NULL COMMENT '收款日期',
  `warehouse` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '发货仓库',
  `summary` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '摘要',
  `note` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '附加说明',
  `discount` DECIMAL(6,2) NOT NULL DEFAULT 0 COMMENT '整单折扣(%)',
  `total_qty` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '合计数量',
  `total_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '合计金额',
  `receive_account` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '收款账户',
  `receive_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '收款金额',
  `discount_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '优惠金额',
  `payable_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '优惠后应收',
  `status` VARCHAR(16) NOT NULL DEFAULT '已保存' COMMENT '状态（已保存/草稿）',
  `created_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '创建人',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  `updated_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '修改人',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_order_date` (`order_date`),
  KEY `idx_customer` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售单';

CREATE TABLE IF NOT EXISTS `myl_sale_order_item` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` INT UNSIGNED NOT NULL COMMENT '所属销售单',
  `product_id` INT UNSIGNED NOT NULL COMMENT '商品',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '商品编码',
  `barcode` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '基本条码',
  `full_name` VARCHAR(128) NOT NULL DEFAULT '' COMMENT '商品全名',
  `unit_relation` DECIMAL(10,2) NOT NULL DEFAULT 1 COMMENT '单位关系',
  `qty` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '数量',
  `price` DECIMAL(14,3) NOT NULL DEFAULT 0 COMMENT '单价',
  `amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '金额',
  `discounted_amount` DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT '折后金额',
  `note` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '单据备注',
  `retail_price` DECIMAL(14,3) NOT NULL DEFAULT 0 COMMENT '零售价',
  `status` VARCHAR(16) NOT NULL DEFAULT '' COMMENT '状态',
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='销售单明细';
