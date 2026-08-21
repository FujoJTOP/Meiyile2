<template>
  <section class="product-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BUSINESS ENTRY</span>
        <h1>{{ editingId ? "编辑进货单" : "新增进货单" }}</h1>
        <p>采购进货。明细支持行级折扣与折后金额。</p>
      </div>
      <div>
        <el-button @click="goBack">返回</el-button>
        <el-button type="primary" :loading="saving" @click="handleSave"
          >保存单据</el-button
        >
      </div>
    </div>

    <el-card shadow="never" class="sale-head">
      <div class="sale-no-bar">
        <span class="sale-no-label">单据编号</span>
        <span class="sale-no-value">{{ previewNo || "—" }}</span>
        <span class="sale-no-date">录单日期：{{ form.order_date }}</span>
      </div>
      <el-form
        ref="orderForm"
        :model="form"
        :rules="rules"
        label-position="top"
        inline
        class="sale-head-form"
      >
        <el-form-item label="录单日期" prop="order_date">
          <el-date-picker
            v-model="form.order_date"
            type="date"
            value-format="yyyy-MM-dd"
            style="width: 150px"
          ></el-date-picker>
        </el-form-item>
        <el-form-item label="供货单位" prop="supplier_id">
          <el-select
            v-model="form.supplier_id"
            filterable
            placeholder="选择供货单位"
            style="width: 230px"
          >
            <el-option
              v-for="u in supplierOptions"
              :key="u.id"
              :label="u.full_name"
              :value="u.id"
            ></el-option>
          </el-select>
        </el-form-item>
        <el-form-item label="经手人">
          <el-input v-model.trim="form.handler" style="width: 140px"></el-input>
        </el-form-item>
        <el-form-item label="部门">
          <el-input v-model.trim="form.dept" style="width: 120px"></el-input>
        </el-form-item>
        <el-form-item label="付款日期">
          <el-date-picker
            v-model="form.pay_date"
            type="date"
            value-format="yyyy-MM-dd"
            style="width: 150px"
          ></el-date-picker>
        </el-form-item>
        <el-form-item label="收货仓库">
          <el-input
            v-model.trim="form.warehouse"
            placeholder="如 凤凰"
            style="width: 140px"
          ></el-input>
        </el-form-item>
        <el-form-item label="摘要">
          <el-input v-model.trim="form.summary" style="width: 200px"></el-input>
        </el-form-item>
        <el-form-item label="整单折扣(%)">
          <el-input-number
            v-model="form.discount"
            :min="0"
            :max="100"
            :precision="2"
            style="width: 110px"
          ></el-input-number>
        </el-form-item>
        <el-form-item label="附加说明" class="sale-note-item">
          <el-input
            v-model.trim="form.note"
            type="textarea"
            :rows="2"
            maxlength="500"
            style="width: 360px"
          ></el-input>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" class="table-card">
      <div class="sale-table-toolbar">
        <el-button type="primary" icon="el-icon-plus" @click="openPicker"
          >添加商品</el-button
        >
        <span class="sale-table-count">共 {{ items.length }} 项</span>
      </div>

      <el-table :data="items" stripe max-height="420">
        <el-table-column label="行号" width="60" align="center">
          <template slot-scope="scope">{{ scope.$index + 1 }}</template>
        </el-table-column>
        <el-table-column
          label="商品编码"
          prop="code"
          width="100"
        ></el-table-column>
        <el-table-column
          label="商品全名"
          prop="full_name"
          min-width="180"
        ></el-table-column>
        <el-table-column label="仓库编号" width="100">
          <template slot-scope="scope"
            ><el-input
              v-model.trim="scope.row.warehouse_no"
              size="small"
              placeholder="仓库编号"
            ></el-input
          ></template>
        </el-table-column>
        <el-table-column label="仓库全名" width="120">
          <template slot-scope="scope"
            ><el-input
              v-model.trim="scope.row.warehouse_name"
              size="small"
              placeholder="仓库全名"
            ></el-input
          ></template>
        </el-table-column>
        <el-table-column
          label="单位"
          prop="aux_unit"
          width="100"
        ></el-table-column>
        <el-table-column label="辅助数量" width="100">
          <template slot-scope="scope"
            ><el-input-number
              v-model="scope.row.aux_qty"
              :min="0"
              :precision="2"
              size="small"
            ></el-input-number
          ></template>
        </el-table-column>
        <el-table-column label="数量" width="100">
          <template slot-scope="scope"
            ><el-input-number
              v-model="scope.row.qty"
              :min="0"
              :precision="2"
              size="small"
              @change="changeQty(scope.row)"
            ></el-input-number
          ></template>
        </el-table-column>
        <el-table-column label="单价" width="100">
          <template slot-scope="scope"
            ><el-input-number
              v-model="scope.row.price"
              :min="0"
              :precision="3"
              size="small"
              @change="recalc(scope.row)"
            ></el-input-number
          ></template>
        </el-table-column>
        <el-table-column label="金额" width="90" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.amount)
          }}</template>
        </el-table-column>
        <el-table-column label="折扣" width="90">
          <template slot-scope="scope"
            ><el-input-number
              v-model="scope.row.discount"
              :min="0"
              :max="100"
              :precision="2"
              size="small"
              @change="recalc(scope.row)"
            ></el-input-number
          ></template>
        </el-table-column>
        <el-table-column label="折后单价" width="100" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.discounted_price)
          }}</template>
        </el-table-column>
        <el-table-column label="折后金额" width="100" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.discounted_amount)
          }}</template>
        </el-table-column>
        <el-table-column label="单据备注" width="120">
          <template slot-scope="scope"
            ><el-input v-model.trim="scope.row.note" size="small"></el-input
          ></template>
        </el-table-column>
        <el-table-column label="状态" width="90">
          <template slot-scope="scope"
            ><el-input
              v-model.trim="scope.row.status"
              size="small"
              placeholder="状态"
            ></el-input
          ></template>
        </el-table-column>
        <el-table-column label="操作" width="70" fixed="right">
          <template slot-scope="scope">
            <el-button
              type="text"
              size="small"
              class="danger-link"
              @click="removeItem(scope.$index)"
              >删除</el-button
            >
          </template>
        </el-table-column>
      </el-table>

      <div class="sale-summary">
        <div class="sale-summary-item">
          合计金额：<strong>{{ formatNum(totalAmount) }}</strong>
        </div>
        <div class="sale-summary-item">
          折后合计：<strong>{{ formatNum(totalDiscounted) }}</strong>
        </div>
        <el-form inline class="sale-receive">
          <el-form-item label="付款账户">
            <el-input
              v-model.trim="form.pay_account"
              style="width: 140px"
            ></el-input>
          </el-form-item>
          <el-form-item label="付款金额">
            <el-input-number
              v-model="form.pay_amount"
              :min="0"
              :precision="2"
              style="width: 110px"
            ></el-input-number>
          </el-form-item>
          <el-form-item label="优惠金额">
            <el-input-number
              v-model="form.discount_amount"
              :min="0"
              :precision="2"
              style="width: 110px"
              @change="recalcPayable"
            ></el-input-number>
          </el-form-item>
          <el-form-item label="优惠后">
            <strong>{{ formatNum(payableAmount) }}</strong>
          </el-form-item>
        </el-form>
      </div>
    </el-card>

    <ProductPicker ref="picker" @confirm="addProducts" />
  </section>
</template>

<script>
import {
  createPurchaseOrder,
  fetchPurchaseOrderDetail,
  fetchPurchaseOrderNextNo,
} from "../../api/purchaseOrder";
import { fetchUnits } from "../../api/unit";
import ProductPicker from "../../components/ProductPicker.vue";

export default {
  name: "PurchaseOrderCreate",
  components: { ProductPicker },
  data() {
    return {
      editingId: null,
      saving: false,
      supplierOptions: [],
      previewNo: "",
      form: this.emptyForm(),
      items: [],
      rules: {
        supplier_id: [
          { required: true, message: "请选择供货单位", trigger: "change" },
        ],
      },
    };
  },
  computed: {
    totalAmount() {
      return this.items.reduce((s, i) => s + Number(i.amount || 0), 0);
    },
    totalDiscounted() {
      return this.items.reduce(
        (s, i) => s + Number(i.discounted_amount || 0),
        0
      );
    },
    payableAmount() {
      return Math.max(
        0,
        Math.round(
          (this.totalDiscounted - Number(this.form.discount_amount || 0)) * 100
        ) / 100
      );
    },
  },
  created() {
    this.fetchSuppliers();
    this.initDefaults();
    const id = this.$route.query.id;
    if (id) {
      this.editingId = Number(id);
      this.loadOrder(id);
    }
  },
  methods: {
    emptyForm() {
      return {
        order_date: "",
        supplier_id: null,
        handler: "",
        dept: "",
        pay_date: "",
        warehouse: "",
        summary: "",
        note: "",
        discount: 0,
        pay_account: "",
        pay_amount: 0,
        discount_amount: 0,
      };
    },
    todayStr() {
      const d = new Date();
      return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(
        2,
        "0"
      )}-${String(d.getDate()).padStart(2, "0")}`;
    },
    initDefaults() {
      const today = this.todayStr();
      this.form.order_date = today;
      this.form.pay_date = today;
      this.form.handler = this.$store.getters["auth/displayName"] || "";
      this.fetchPreviewNo(today);
    },
    async fetchPreviewNo(date) {
      try {
        const data = await fetchPurchaseOrderNextNo(date);
        if (data && data.order_no) this.previewNo = data.order_no;
      } catch (error) {
        // 编号预览失败不影响
      }
    },
    async fetchSuppliers() {
      try {
        const data = await fetchUnits({ page: 1, pageSize: 200 });
        this.supplierOptions = data.items || [];
      } catch (error) {
        this.$message.error(error.message || "获取单位失败");
      }
    },
    async loadOrder(id) {
      try {
        const data = await fetchPurchaseOrderDetail(id);
        this.form.order_date = data.order_date;
        this.form.supplier_id = data.supplier_id;
        this.form.handler = data.handler;
        this.form.dept = data.dept;
        this.form.pay_date = data.pay_date || "";
        this.form.warehouse = data.warehouse;
        this.form.summary = data.summary;
        this.form.note = data.note;
        this.form.discount = Number(data.discount || 0);
        this.form.pay_account = data.pay_account;
        this.form.pay_amount = Number(data.pay_amount || 0);
        this.form.discount_amount = Number(data.discount_amount || 0);
        this.items = (data.items || []).map((item) => ({
          ...item,
          qty: Number(item.qty),
          price: Number(item.price),
          discount: Number(item.discount),
          amount: Number(item.amount),
          discounted_price: Number(item.discounted_price),
          discounted_amount: Number(item.discounted_amount),
          aux_qty: Number(item.aux_qty || 0),
          status: item.status || "",
          aux_unit: item.unit_relation ? `1件=${item.unit_relation}支` : "",
        }));
      } catch (error) {
        this.$message.error(error.message || "加载进货单失败");
      }
    },
    openPicker() {
      this.$refs.picker.open();
    },
    addProducts(products) {
      const existing = new Set(this.items.map((i) => i.product_id));
      products.forEach((product) => {
        if (existing.has(product.id)) return;
        existing.add(product.id);
        // 进货单价默认取最近折后进价（recent_cost），否则参考成本
        const price = Number(
          product.recent_cost !== undefined &&
            product.recent_cost !== null &&
            product.recent_cost !== ""
            ? product.recent_cost
            : product.reference_cost || 0
        );
        const item = {
          product_id: product.id,
          code: product.code,
          full_name: product.full_name,
          aux_unit: product.aux_unit,
          unit_relation: Number(product.unit_relation || 1),
          warehouse_no: "",
          warehouse_name: "",
          aux_qty: 0,
          qty: 1,
          price: isNaN(price) ? 0 : price,
          discount: 0,
          amount: 0,
          discounted_price: 0,
          discounted_amount: 0,
          note: "",
          status: "",
        };
        this.recalc(item);
        this.items.push(item);
      });
    },
    // 数量变化：联动辅助数量（辅助数量 = 数量 ÷ 单位关系），再重算金额
    changeQty(item) {
      const relation = Number(item.unit_relation || 0);
      item.aux_qty =
        relation > 0
          ? Math.round((Number(item.qty || 0) / relation) * 100) / 100
          : 0;
      this.recalc(item);
    },
    recalc(item) {
      const amount =
        Math.round(Number(item.qty || 0) * Number(item.price || 0) * 100) / 100;
      const discount = Number(item.discount || 0);
      item.amount = amount;
      item.discounted_price =
        Math.round(Number(item.price || 0) * (1 - discount / 100) * 1000) /
        1000;
      item.discounted_amount =
        Math.round(amount * (1 - discount / 100) * 100) / 100;
    },
    recalcPayable() {
      // 触发 computed payableAmount 更新（优惠金额联动优惠后）
    },
    removeItem(index) {
      this.items.splice(index, 1);
    },
    async handleSave() {
      const valid = await this.$refs.orderForm.validate().catch(() => false);
      if (!valid) {
        this.$message.error("请完善单据必填信息");
        return;
      }
      if (this.items.length === 0) {
        this.$message.error("请至少添加一条商品明细");
        return;
      }
      this.saving = true;
      try {
        const payload = {
          ...this.form,
          supplier_id: this.form.supplier_id || 0,
          items: this.items.map((item) => ({
            product_id: item.product_id,
            qty: item.qty,
            price: item.price,
            unit_relation: item.unit_relation,
            aux_qty: item.aux_qty || 0,
            discount: item.discount || 0,
            warehouse_no: item.warehouse_no || "",
            warehouse_name: item.warehouse_name || "",
            note: item.note,
            status: item.status || "",
          })),
        };
        await createPurchaseOrder(payload);
        this.$message.success("已保存进货单");
        this.$router.replace({ name: "EntryList" });
      } catch (error) {
        this.$message.error(error.message || "保存失败");
      } finally {
        this.saving = false;
      }
    },
    goBack() {
      this.$router.push({ name: "EntryList" });
    },
    formatNum(value) {
      if (value === null || value === undefined || value === "") return "0";
      return String(Number(value));
    },
  },
};
</script>
