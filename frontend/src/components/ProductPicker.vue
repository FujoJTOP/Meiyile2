<template>
  <el-dialog
    :title="title"
    :visible.sync="visible"
    width="760px"
    top="5vh"
    :close-on-click-modal="false"
    @closed="reset"
  >
    <div class="product-picker-toolbar">
      <el-input
        v-model="keyword"
        placeholder="商品编号 / 全名 / 条码"
        clearable
        prefix-icon="el-icon-search"
        style="width: 240px"
        @keyup.enter.native="handleSearch"
        @clear="handleSearch"
      ></el-input>
      <el-button type="primary" @click="handleSearch">查询</el-button>
      <span class="product-picker-hint"
        >勾选后点"加入单据"，单价将按购买单位的适用价格取价。</span
      >
    </div>

    <el-table
      v-loading="loading"
      ref="pickerTable"
      :data="rows"
      height="420"
      @selection-change="handleSelection"
    >
      <el-table-column
        type="selection"
        width="46"
        align="center"
      ></el-table-column>
      <el-table-column label="行号" width="56" align="center">
        <template slot-scope="scope">
          {{ scope.$index + 1 + (page - 1) * pageSize }}
        </template>
      </el-table-column>
      <el-table-column
        label="商品编号"
        prop="code"
        width="100"
      ></el-table-column>
      <el-table-column
        label="商品全名"
        prop="full_name"
        min-width="200"
      ></el-table-column>
      <el-table-column
        label="辅助单位"
        prop="aux_unit"
        width="120"
      ></el-table-column>
      <el-table-column label="零售价" width="90" align="right">
        <template slot-scope="scope">{{
          formatNum(scope.row.retail_price)
        }}</template>
      </el-table-column>
      <el-table-column label="状态" width="80" align="center">
        <template slot-scope="scope">
          <el-tag
            :type="scope.row.status === '停用' ? 'danger' : 'success'"
            size="small"
            effect="plain"
          >
            {{ scope.row.status === "停用" ? "停用" : "在用" }}
          </el-tag>
        </template>
      </el-table-column>
    </el-table>

    <div class="table-footer">
      <span class="table-total">共 {{ total }} 条商品</span>
      <el-pagination
        background
        layout="prev, pager, next, total"
        :current-page.sync="page"
        :page-size="pageSize"
        :total="total"
        @current-change="fetchList"
      >
      </el-pagination>
    </div>

    <div slot="footer">
      <el-button @click="visible = false">取消</el-button>
      <el-button
        type="primary"
        :disabled="selected.length === 0"
        @click="confirm"
      >
        加入单据（{{ selected.length }}）
      </el-button>
    </div>
  </el-dialog>
</template>

<script>
import { fetchProducts } from "../api/product";

export default {
  name: "ProductPicker",
  props: {
    title: { type: String, default: "选择商品" },
  },
  data() {
    return {
      visible: false,
      loading: false,
      rows: [],
      page: 1,
      pageSize: 15,
      total: 0,
      keyword: "",
      selected: [],
    };
  },
  methods: {
    open() {
      this.visible = true;
      this.page = 1;
      this.keyword = "";
      this.fetchList();
    },
    reset() {
      this.selected = [];
    },
    async fetchList() {
      this.loading = true;
      try {
        const params = { page: this.page, pageSize: this.pageSize };
        if (this.keyword) {
          params.keyword = this.keyword;
        }
        const data = await fetchProducts(params, {
          showLoading: false,
          skipAuthRedirect: true,
        });
        this.rows = data.items || [];
        this.total = data.total || 0;
      } catch (error) {
        this.$message.error(error.message || "获取商品失败");
      } finally {
        this.loading = false;
      }
    },
    handleSearch() {
      this.page = 1;
      this.fetchList();
    },
    handleSelection(rows) {
      this.selected = rows;
    },
    confirm() {
      // 回传选中的商品行（含价格字段），由父组件按适用价格取单价
      this.$emit("confirm", this.selected.slice());
      this.visible = false;
    },
    formatNum(value) {
      if (value === null || value === undefined || value === "") {
        return "—";
      }
      return String(Number(value));
    },
  },
};
</script>
