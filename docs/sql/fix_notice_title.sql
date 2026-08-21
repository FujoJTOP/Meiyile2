-- 修复公告标题乱码：用 utf8mb4 连接 + UTF-8 文件执行
SET NAMES utf8mb4;
UPDATE `myl_notice` SET `title` = '美怡乐管理平台 v0.1.3 EA Opt1' WHERE `version` = '0.1.3';
