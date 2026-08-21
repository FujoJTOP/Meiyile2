# -*- coding: utf-8 -*-
"""Generate docs/sql/001_create_product.sql from the legacy ERP product export."""
from python_calamine import CalamineWorkbook
import json

SRC = r"C:\Users\hooya\Documents\WeChat Files\wxid_puh3qz6rp0ne12\FileStorage\File\2026-08\商品信息表-2026_08_20-14_46_48.xls"
OUT = r"C:\Users\hooya\Documents\ChatGPT\Meiyile\docs\sql\001_create_product.sql"

wb = CalamineWorkbook.from_path(SRC)
rows = wb.get_sheet_by_name("导出数据").to_python(skip_empty_area=False)

cols = {
    1: "code", 2: "full_name", 3: "unit_relation", 4: "retail_price",
    5: "transfer_price", 6: "counter_price", 7: "member_price",
    8: "delivery_price", 9: "reference_cost", 10: "recent_cost",
    11: "min_price", 12: "factory_price_xd", 13: "second_station_price_xd",
    14: "factory_price", 15: "fresh_price", 16: "aux_unit", 17: "barcode",
    18: "status", 19: "has_image", 20: "pricing_mode", 21: "product_attr",
    22: "batch_manage", 23: "created_by", 24: "created_at",
    25: "updated_by", 26: "updated_at",
}
num_cols = {3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 22}


def esc(s):
    return str(s).replace("\\", "\\\\").replace("'", "''")


records = []
for r in rows[10:]:
    if not r or not str(r[1] or "").strip():
        continue
    rec = {}
    for idx, name in cols.items():
        v = r[idx] if idx < len(r) else ""
        if v is None:
            v = ""
        if idx in num_cols:
            try:
                v = float(v)
            except (TypeError, ValueError):
                v = 0.0
            if v == int(v):
                v = int(v)
        elif idx == 19:
            v = 1 if str(v).strip() not in ("", "无", "0") else 0
        else:
            v = str(v).strip()
        rec[name] = v
    records.append(rec)

print("records:", len(records))
print("sample:", json.dumps(records[0], ensure_ascii=False))

ddl = """-- 商品信息表（字段与第一版 ERP 导出的《商品信息表》一致）
CREATE TABLE IF NOT EXISTS `myl_product` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT '行号',
  `code` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '商品编号',
  `full_name` VARCHAR(128) NOT NULL DEFAULT '' COMMENT '商品全名',
  `unit_relation` DECIMAL(10,2) NOT NULL DEFAULT 1.00 COMMENT '单位关系',
  `retail_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '零售价',
  `transfer_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '调拨价',
  `counter_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '上柜价',
  `member_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '会员价',
  `delivery_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '配送价',
  `reference_cost` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '参考成本',
  `recent_cost` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '最近折后进价',
  `min_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '最低售价',
  `factory_price_xd` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '出厂价（雪帝）',
  `second_station_price_xd` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '二级站价（雪帝）',
  `factory_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '出厂价',
  `fresh_price` DECIMAL(10,3) NOT NULL DEFAULT 0.000 COMMENT '鲜果价',
  `aux_unit` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '辅助单位',
  `barcode` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '基本条码',
  `status` VARCHAR(16) NOT NULL DEFAULT '' COMMENT '状态（空=在用，停用）',
  `has_image` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '有无图片',
  `pricing_mode` VARCHAR(16) NOT NULL DEFAULT '普通' COMMENT '计价方式',
  `product_attr` VARCHAR(32) NOT NULL DEFAULT '库存商品' COMMENT '商品属性',
  `batch_manage` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '批次管理',
  `created_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '创建人',
  `created_at` DATETIME NULL DEFAULT NULL COMMENT '创建时间',
  `updated_by` VARCHAR(32) NOT NULL DEFAULT '' COMMENT '修改人',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT '最后修改时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`),
  KEY `idx_full_name` (`full_name`),
  KEY `idx_barcode` (`barcode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='商品信息';

-- 初始数据来自《商品信息表-2026_08_20》导出文件
"""

names = list(cols.values())
lines = []
for rec in records:
    vals = []
    for n in names:
        v = rec[n]
        if isinstance(v, (int, float)):
            vals.append(str(v))
        elif n in ("created_at", "updated_at"):
            vals.append("NULL" if v == "" else "'%s'" % esc(v))
        else:
            vals.append("'%s'" % esc(v))
    lines.append(
        "INSERT INTO `myl_product` (`%s`) VALUES (%s);\n"
        % ("`, `".join(names), ", ".join(vals))
    )

with open(OUT, "w", encoding="utf-8") as f:
    f.write(ddl + "".join(lines))
print("sql written:", OUT, "inserts:", len(lines))
