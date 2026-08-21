<template>
  <el-dialog
    title="选择单据类型"
    :visible.sync="visible"
    width="560px"
    top="8vh"
    :close-on-click-modal="false"
    @closed="reset"
  >
    <div class="product-picker-toolbar">
      <el-input
        v-model="keyword"
        placeholder="快速查询"
        clearable
        prefix-icon="el-icon-search"
        style="width: 220px"
        @keyup.enter.native="handleSearch"
        @clear="handleSearch"
      ></el-input>
      <el-button type="primary" @click="handleSearch">查询</el-button>
      <span class="product-picker-hint"
        >双击列表行或点"选中"确认单据类型。</span
      >
    </div>

    <el-table
      ref="typeTable"
      :data="filtered"
      height="380"
      highlight-current-row
      @row-dblclick="confirmRow"
      @current-change="handleCurrentChange"
    >
      <el-table-column label="行号" width="70" align="center">
        <template slot-scope="scope">{{ scope.$index + 1 }}</template>
      </el-table-column>
      <el-table-column
        label="单据类型"
        prop="name"
        min-width="200"
      ></el-table-column>
    </el-table>

    <div slot="footer">
      <el-button @click="visible = false">退出(C)</el-button>
      <el-button type="primary" @click="confirm">选中</el-button>
    </div>
  </el-dialog>
</template>

<script>
// 单据类型列表（与第一版 ERP「选择单据类型」一致，共 30 条分 2 页）
const DOCUMENT_TYPES = [
  "销售单",
  "销售退货",
  "销售换货",
  "销售订单",
  "销售费用分摊",
  "进货单",
  "进货退货",
  "进货换货单",
  "进货订单",
  "进货费用分摊",
  "请购单",
  "拆装单",
  "其它出库单",
  "其它入库单",
  "报损",
];

export default {
  name: "DocumentTypePicker",
  data() {
    return {
      visible: false,
      keyword: "",
      selected: null,
    };
  },
  computed: {
    filtered() {
      const kw = this.keyword.trim();
      if (!kw) {
        return DOCUMENT_TYPES.map((name, i) => ({ id: i + 1, name }));
      }
      return DOCUMENT_TYPES.map((name, i) => ({ id: i + 1, name })).filter(
        (t) => t.name.includes(kw)
      );
    },
  },
  methods: {
    open() {
      this.visible = true;
      this.keyword = "";
      this.selected = null;
    },
    reset() {
      this.selected = null;
    },
    handleSearch() {
      // 本地过滤已由 computed 完成
    },
    handleCurrentChange(row) {
      this.selected = row;
    },
    confirmRow(row) {
      this.selected = row;
      this.confirm();
    },
    confirm() {
      if (this.selected) {
        this.$emit("confirm", this.selected.name);
        this.visible = false;
      } else {
        this.$message.info("请先选择一个单据类型");
      }
    },
  },
};
</script>
