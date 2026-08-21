<template>
  <section class="product-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BUSINESS ENTRY</span>
        <h1>销售单</h1>
        <p>冰淇淋送货单。购买单位选定后，明细单价按单位的适用价格自动取价。</p>
      </div>
      <el-button type="primary" icon="el-icon-plus" @click="openTypePicker">
        新增单据
      </el-button>
    </div>

    <el-card shadow="never" class="filter-card">
      <el-form inline @submit.native.prevent="handleSearch">
        <el-form-item label="关键词">
          <el-input
            v-model="filters.keyword"
            placeholder="单据编号 / 购买单位 / 经手人"
            clearable
            prefix-icon="el-icon-search"
            style="width: 220px"
            @clear="handleSearch"
            @keyup.enter.native="handleSearch"
          ></el-input>
        </el-form-item>
        <el-form-item label="日期">
          <el-date-picker
            v-model="dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="yyyy-MM-dd"
            style="width: 240px"
            @change="handleSearch"
          ></el-date-picker>
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">查询</el-button>
          <el-button @click="resetFilters">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" class="table-card">
      <el-table v-loading="loading" :data="items" stripe>
        <el-table-column label="行号" width="64" align="center">
          <template slot-scope="scope">{{ rowIndex(scope.$index) }}</template>
        </el-table-column>
        <el-table-column
          label="单据编号"
          prop="order_no"
          width="180"
        ></el-table-column>
        <el-table-column
          label="录单日期"
          prop="order_date"
          width="110"
        ></el-table-column>
        <el-table-column
          label="购买单位"
          prop="customer_name"
          min-width="180"
        ></el-table-column>
        <el-table-column
          label="经手人"
          prop="handler"
          width="100"
        ></el-table-column>
        <el-table-column label="合计金额" width="110" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.total_amount)
          }}</template>
        </el-table-column>
        <el-table-column label="应收" width="100" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.payable_amount)
          }}</template>
        </el-table-column>
        <el-table-column label="状态" width="90" align="center">
          <template slot-scope="scope">
            <el-tag
              size="small"
              effect="plain"
              :type="scope.row.status === '草稿' ? 'info' : 'success'"
            >
              {{ scope.row.status || "已保存" }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column
          label="创建人"
          prop="created_by"
          width="90"
        ></el-table-column>
        <el-table-column label="操作" width="130" fixed="right">
          <template slot-scope="scope">
            <el-button type="text" size="small" @click="goEdit(scope.row)"
              >编辑</el-button
            >
            <el-button
              type="text"
              size="small"
              class="danger-link"
              @click="handleDelete(scope.row)"
            >
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="table-footer">
        <span class="table-total">共 {{ total }} 张销售单</span>
        <el-pagination
          background
          layout="prev, pager, next, sizes, total"
          :current-page.sync="page"
          :page-size.sync="pageSize"
          :page-sizes="[20, 50, 100]"
          :total="total"
          @current-change="fetchList"
          @size-change="handleSizeChange"
        >
        </el-pagination>
      </div>
    </el-card>

    <DocumentTypePicker ref="typePicker" @confirm="handleTypeSelected" />
  </section>
</template>

<script>
import { deleteSaleOrder, fetchSaleOrders } from "../../api/saleOrder";
import DocumentTypePicker from "../../components/DocumentTypePicker.vue";

export default {
  components: { DocumentTypePicker },
  name: "SaleOrderList",
  data() {
    return {
      filters: {
        keyword: "",
      },
      dateRange: null,
      items: [],
      page: 1,
      pageSize: 20,
      total: 0,
      loading: false,
    };
  },
  created() {
    this.fetchList();
  },
  methods: {
    async fetchList() {
      this.loading = true;
      try {
        const params = {
          page: this.page,
          pageSize: this.pageSize,
        };
        if (this.filters.keyword) {
          params.keyword = this.filters.keyword;
        }
        if (this.dateRange && this.dateRange.length === 2) {
          params.from = this.dateRange[0];
          params.to = this.dateRange[1];
        }
        const data = await fetchSaleOrders(params);
        this.items = data.items || [];
        this.total = data.total || 0;
      } catch (error) {
        this.$message.error(error.message || "获取销售单失败");
      } finally {
        this.loading = false;
      }
    },
    handleSearch() {
      this.page = 1;
      this.fetchList();
    },
    resetFilters() {
      this.filters.keyword = "";
      this.dateRange = null;
      this.handleSearch();
    },
    handleSizeChange() {
      this.page = 1;
      this.fetchList();
    },
    rowIndex(index) {
      return index + 1 + (this.page - 1) * this.pageSize;
    },
    formatNum(value) {
      if (value === null || value === undefined || value === "") {
        return "—";
      }
      return String(Number(value));
    },
    openTypePicker() {
      this.$refs.typePicker.open();
    },
    handleTypeSelected(type) {
      if (type === "销售单") {
        this.$router.push({ name: "SaleOrderCreate" });
        return;
      }
      if (type === "进货单") {
        this.$router.push({ name: "PurchaseOrderCreate" });
        return;
      }
      this.$message.info(`单据类型「${type}」暂未开放，敬请期待`);
    },
    goEdit(row) {
      this.$router.push({ name: "SaleOrderCreate", query: { id: row.id } });
    },
    async handleDelete(row) {
      const confirmed = await this.$confirm(
        `确定删除销售单「${row.order_no}」吗？`,
        "删除确认",
        { type: "warning" }
      ).catch(() => false);
      if (!confirmed) {
        return;
      }
      try {
        await deleteSaleOrder(row.id);
        this.$message.success("已删除销售单");
        if (this.items.length === 1 && this.page > 1) {
          this.page -= 1;
        }
        this.fetchList();
      } catch (error) {
        this.$message.error(error.message || "删除失败");
      }
    },
  },
};
</script>
