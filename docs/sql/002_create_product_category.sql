-- 商品分类表：文件管理器式的树形结构，参照第一版 ERP 的商品分类。
SET NAMES utf8mb4;
-- 导入时必须指定 utf8mb4：
--   mysql --default-character-set=utf8mb4 ... < 002_create_product_category.sql
CREATE TABLE IF NOT EXISTS `myl_product_category` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `parent_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '父分类，0 为顶层',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '分类编号（如 A01）',
  `name` VARCHAR(64) NOT NULL DEFAULT '' COMMENT '分类名称',
  `sort` INT NOT NULL DEFAULT 0 COMMENT '同级排序',
  `created_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '创建人',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  `updated_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '修改人',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  KEY `idx_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品分类';

-- 商品归属分类（0 = 未分类）
ALTER TABLE `myl_product`
  ADD COLUMN `category_id` INT UNSIGNED NOT NULL DEFAULT 0 COMMENT '所属分类' AFTER `id`,
  ADD KEY `idx_category` (`category_id`);

-- 初始分类来自第一版 ERP 截图（名称按截图识别，可在界面上修改）
INSERT INTO `myl_product_category` (`id`, `parent_id`, `code`, `name`, `sort`) VALUES
  (1, 0, '', '商品', 0),
  (2, 1, 'A01', '美怡乐', 1),
  (3, 2, '101', '1元产品', 1),
  (4, 2, '103', '2至3.5元产品', 2),
  (5, 2, '104', '4元及以上产品', 3),
  (6, 1, 'A02', '雪带', 2),
  (7, 1, 'A03', '香典', 3),
  (8, 1, 'A04', '和路雪', 4),
  (9, 8, '', '光明', 1),
  (10, 8, '', '天琪', 2),
  (11, 8, '', '富迪', 3),
  (12, 1, 'C08', '文冰客', 5),
  (13, 1, 'C19', '果冻三露化', 6),
  (14, 1, 'C36', '广州中糖公司', 7),
  (15, 1, 'C40', '南派兔', 8),
  (16, 1, 'C48', '杨荣喜', 9),
  (17, 1, 'C52', '甜薯食品', 10);

-- 按零售价把商品归入美怡乐下的价格段分类
UPDATE `myl_product` SET category_id = 4 WHERE retail_price >= 2 AND retail_price <= 3.5;
UPDATE `myl_product` SET category_id = 5 WHERE retail_price > 3.5;
