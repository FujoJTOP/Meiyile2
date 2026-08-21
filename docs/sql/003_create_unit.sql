-- 单位信息：分类树 + 单位档案（基本信息 -> 单位信息）。
-- 适用价格（price_type）存的是 myl_product 价格字段名（如 transfer_price），
-- 与商品信息的价格体系一一对应；空字符串表示「无」。
SET NAMES utf8mb4;
-- 导入时必须指定 utf8mb4：
--   mysql --default-character-set=utf8mb4 ... < 003_create_unit.sql

-- 单位分类表：文件管理器式的树形结构，参照第一版 ERP 的单位分类。
CREATE TABLE IF NOT EXISTS `myl_unit_category` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '父分类，0 为顶层',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '分类编号（可留空）',
  `name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '分类名称',
  `sort` INT NOT NULL DEFAULT 0 COMMENT '同级排序',
  `created_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '创建人',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  `updated_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '修改人',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='单位分类';

-- 单位档案表：字段与第一版 ERP 的「单位信息」一致。
CREATE TABLE IF NOT EXISTS `myl_unit` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属分类，0 为未分类',
  `unit_no` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '单位编号',
  `full_name` VARCHAR(128) NOT NULL DEFAULT '' COMMENT '单位全名',
  `short_name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '单位简名',
  `pinyin_code` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '单位拼音码',
  `price_type` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '适用价格（myl_product 价格字段名，空=无）',
  `status` VARCHAR(16) NOT NULL DEFAULT '' COMMENT '状态（空=在用，停用）',
  `province` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '省',
  `city` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '市',
  `district` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '区',
  `address` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '详细地址',
  `phone` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '单位电话',
  `email` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '电子邮件',
  `contact1` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '联系人一',
  `contact2` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '联系人二',
  `mobile1` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '手机一',
  `mobile2` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '手机二',
  `default_handler` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '默认经手人',
  `zip_code` VARCHAR(16) NOT NULL DEFAULT '' COMMENT '邮政编码',
  `region_name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '地区全名',
  `bank_name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '开户银行',
  `bank_account` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '银行账号',
  `tax_no` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '税号',
  `exchange_days` INT NOT NULL DEFAULT 0 COMMENT '换货期限(天)',
  `exchange_ratio` DECIMAL(5,2) NOT NULL DEFAULT 100.00 COMMENT '换货比例(%)',
  `remark` VARCHAR(500) NOT NULL DEFAULT '' COMMENT '备注',
  `created_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '创建人',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  `updated_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '修改人',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  KEY `idx_unit_no` (`unit_no`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='单位信息';

-- 初始分类来自第一版 ERP 截图：全部单位\（供应商 / 雀巢客户 / 客户\（二级批发 / 三级批发 / 门店 / 加盟商））
INSERT INTO `myl_unit_category` (`id`, `parent_id`, `code`, `name`, `sort`) VALUES
  (1, 0, '', '供应商', 1),
  (2, 0, '', '雀巢客户', 2),
  (3, 0, '', '客户', 3),
  (4, 3, '', '二级批发', 1),
  (5, 3, '', '三级批发', 2),
  (6, 3, '', '门店', 3),
  (7, 3, '', '加盟商', 4);
