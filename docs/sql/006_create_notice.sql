-- 更新公告：只有发布新版本号时写入新公告（git 上传不触发）。
-- 登录页展示最新公告；前端按"已读版本号"判断是否高亮 NEW。
SET NAMES utf8mb4;
-- 导入时必须指定 utf8mb4：
--   mysql --default-character-set=utf8mb4 ... < 006_create_notice.sql

CREATE TABLE IF NOT EXISTS `myl_notice` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `version` VARCHAR(20) NOT NULL DEFAULT '' COMMENT '版本号（如 v0.2.0）',
  `title` VARCHAR(100) NOT NULL DEFAULT '' COMMENT '公告标题',
  `content` TEXT NULL COMMENT '更新要点（JSON 数组）',
  `released_at` DATE NULL DEFAULT NULL COMMENT '发布日期',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  KEY `idx_version` (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='更新公告';

-- 初始公告：v0.1.3 EA Opt1（发布新版本时在此追加新公告即可）
INSERT INTO `myl_notice` (`version`, `title`, `content`, `released_at`, `created_at`)
VALUES (
  '0.1.3',
  '美怡乐管理平台 v0.1.3 EA Opt1',
  '["新增单位信息模块，适用价格与商品价格体系联动", "新增销售单（送货单）录入与商品选择器", "顶栏季节与本地天气动画（中文市级）", "全新登录页与后台界面视觉升级"]',
  '2026-08-21',
  NOW()
);
