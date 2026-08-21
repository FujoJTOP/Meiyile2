-- 更新公告：v0.1.3 RC3 Patch1（快速补丁1）
-- 用 UTF-8 文件 + --default-character-set=utf8mb4 执行，避免中文乱码。
SET NAMES utf8mb4;

INSERT INTO `myl_notice` (`version`, `title`, `content`, `released_at`, `created_at`)
VALUES (
  '0.1.3 RC3 Patch1',
  '美怡乐管理平台 v0.1.3 RC3 Patch1（快速补丁1）',
  '["业务录入统一列表：所有类型单据集中展示，标注单据类型，支持按类型筛选", "新增「查看历史版本」：登录页 / 主页可查看 v0.1.0 至今全部版本记录", "进货单明细表头补全：仓库编号 / 仓库全名、辅助数量、状态、单据备注", "商品选择器优化：行号与辅助单位列"]',
  '2026-08-21',
  NOW()
);
