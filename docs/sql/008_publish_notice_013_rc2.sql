-- 更新公告：v0.1.3 RC2（面向公众）
-- 用 UTF-8 文件 + --default-character-set=utf8mb4 执行，避免中文乱码。
SET NAMES utf8mb4;

INSERT INTO `myl_notice` (`version`, `title`, `content`, `released_at`, `created_at`)
VALUES (
  '0.1.3 RC2',
  '美怡乐管理平台 v0.1.3 RC2',
  '["新增进货单（采购）录入：供货单位、收货仓库，商品明细支持行级折扣", "进货单金额联动：折后单价、折后金额、付款方式与优惠金额自动计算", "业务录入统一入口：点击直达销售单列表，「新增单据」一键选择销售单 / 进货单", "顶栏新增设置入口（功能预告，敬请期待）"]',
  '2026-08-21',
  NOW()
);
