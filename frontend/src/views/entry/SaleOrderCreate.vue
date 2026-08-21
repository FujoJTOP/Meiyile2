<template>
  <section class="product-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BUSINESS ENTRY</span>
        <h1>{{ editingId ? "编辑销售单" : "新增销售单" }}</h1>
        <p>购买单位选定后，明细单价自动按该单位的适用价格取价。</p>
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
        ref="saleForm"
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
        <el-form-item label="购买单位" prop="customer_id">
          <el-select
            v-model="form.customer_id"
            filterable
            placeholder="选择购买单位"
            style="width: 230px"
            @change="handleCustomerChange"
          >
            <el-option
              v-for="u in customerOptions"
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
        <el-form-item label="收款日期">
          <el-date-picker
            v-model="form.receive_date"
            type="date"
            value-format="yyyy-MM-dd"
            style="width: 150px"
          ></el-date-picker>
        </el-form-item>
        <el-form-item label="发货仓库">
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
      <p v-if="currentPriceLabel" class="price-hint">
        当前购买单位适用价格：<strong>{{ currentPriceLabel }}</strong
        >，添加商品后单价按此取价。
      </p>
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
          min-width="200"
        ></el-table-column>
        <el-table-column
          label="单位"
          prop="aux_unit"
          width="110"
        ></el-table-column>
        <el-table-column label="数量" width="110">
          <template slot-scope="scope">
            <el-input-number
              v-model="scope.row.qty"
              :min="0"
              :precision="2"
              size="small"
              @change="recalc(scope.row)"
            ></el-input-number>
          </template>
        </el-table-column>
        <el-table-column label="单价" width="110">
          <template slot-scope="scope">
            <el-input-number
              v-model="scope.row.price"
              :min="0"
              :precision="3"
              size="small"
              @change="recalc(scope.row)"
            ></el-input-number>
          </template>
        </el-table-column>
        <el-table-column label="金额" width="110" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.amount)
          }}</template>
        </el-table-column>
        <el-table-column label="折后金额" width="110" align="right">
          <template slot-scope="scope">{{
            formatNum(scope.row.discounted_amount)
          }}</template>
        </el-table-column>
        <el-table-column label="单据备注" width="140">
          <template slot-scope="scope">
            <el-input v-model.trim="scope.row.note" size="small"></el-input>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="80" fixed="right">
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
        <el-form inline class="sale-receive">
          <el-form-item label="收款账户">
            <el-input
              v-model.trim="form.receive_account"
              style="width: 150px"
            ></el-input>
          </el-form-item>
          <el-form-item label="收款金额">
            <el-input-number
              v-model="form.receive_amount"
              :min="0"
              :precision="2"
              style="width: 120px"
            ></el-input-number>
          </el-form-item>
          <el-form-item label="优惠金额">
            <el-input-number
              v-model="form.discount_amount"
              :min="0"
              :precision="2"
              style="width: 120px"
            ></el-input-number>
          </el-form-item>
          <el-form-item label="应收">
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
  createSaleOrder,
  fetchSaleOrderDetail,
  fetchSaleOrderNextNo,
} from "../../api/saleOrder";
import { fetchUnits } from "../../api/unit";
import ProductPicker from "../../components/ProductPicker.vue";

export default {
  name: "SaleOrderCreate",
  components: { ProductPicker },
  data() {
    return {
      editingId: null,
      saving: false,
      customerOptions: [],
      customerMap: {},
      previewNo: "",
      form: this.emptyForm(),
      items: [],
      rules: {
        customer_id: [
          { required: true, message: "请选择购买单位", trigger: "change" },
        ],
      },
    };
  },
  computed: {
    currentPriceLabel() {
      const unit = this.customerMap[this.form.customer_id];
      if (!unit || !unit.price_type) {
        return "";
      }
      return this.priceLabel(unit.price_type);
    },
    totalAmount() {
      return this.items.reduce(
        (sum, item) => sum + Number(item.amount || 0),
        0
      );
    },
    payableAmount() {
      const total = this.totalAmount;
      const discount = Number(this.form.discount_amount || 0);
      return Math.max(0, Math.round((total - discount) * 100) / 100);
    },
  },
  created() {
    this.fetchCustomers();
    this.initDefaults();
    const id = this.$route.query.id;
    if (id) {
      this.editingId = Number(id);
      this.loadOrder(id);
    }
  },
  methods: {
    // 初始化默认值：今天日期、当前经手人，并预览单据编号
    initDefaults() {
      const today = this.todayStr();
      this.form.order_date = today;
      this.form.receive_date = today;
      this.form.handler = this.$store.getters["auth/displayName"] || "";
      this.fetchPreviewNo(today);
    },
    todayStr() {
      const d = new Date();
      const mm = String(d.getMonth() + 1).padStart(2, "0");
      const dd = String(d.getDate()).padStart(2, "0");
      return `${d.getFullYear()}-${mm}-${dd}`;
    },
    async fetchPreviewNo(date) {
      try {
        const data = await fetchSaleOrderNextNo(date);
        if (data && data.order_no) {
          this.previewNo = data.order_no;
        }
      } catch (error) {
        // 编号预览失败不影响录单
      }
    },
    emptyForm() {
      return {
        order_date: "",
        customer_id: null,
        handler: "",
        dept: "",
        receive_date: "",
        warehouse: "",
        summary: "",
        note: "",
        discount: 0,
        receive_account: "",
        receive_amount: 0,
        discount_amount: 0,
      };
    },
    async fetchCustomers() {
      try {
        const data = await fetchUnits({ page: 1, pageSize: 200 });
        this.customerOptions = data.items || [];
        const map = {};
        this.customerOptions.forEach((u) => {
          map[u.id] = u;
        });
        this.customerMap = map;
      } catch (error) {
        this.$message.error(error.message || "获取单位失败");
      }
    },
    async loadOrder(id) {
      try {
        const data = await fetchSaleOrderDetail(id);
        this.form.order_date = data.order_date;
        this.form.customer_id = data.customer_id;
        this.form.handler = data.handler;
        this.form.dept = data.dept;
        this.form.receive_date = data.receive_date || "";
        this.form.warehouse = data.warehouse;
        this.form.summary = data.summary;
        this.form.note = data.note;
        this.form.discount = Number(data.discount || 0);
        this.form.receive_account = data.receive_account;
        this.form.receive_amount = Number(data.receive_amount || 0);
        this.form.discount_amount = Number(data.discount_amount || 0);
        this.items = (data.items || []).map((item) => ({
          ...item,
          qty: Number(item.qty),
          price: Number(item.price),
          amount: Number(item.amount),
          discounted_amount: Number(item.discounted_amount),
          aux_unit: item.unit_relation ? `1件=${item.unit_relation}支` : "",
        }));
      } catch (error) {
        this.$message.error(error.message || "加载销售单失败");
      }
    },
    handleCustomerChange() {
      // 单价联动：切换购买单位后，若明细已存在，按新适用价格重取单价
      const unit = this.customerMap[this.form.customer_id];
      const priceKey =
        unit && unit.price_type ? unit.price_type : "retail_price";
      this.items.forEach((item) => {
        const val = item[priceKey];
        if (val !== undefined && val !== null) {
          item.price = Number(val);
        }
        this.recalc(item);
      });
    },
    priceLabel(key) {
      const map = {
        retail_price: "零售价",
        transfer_price: "调拨价",
        counter_price: "上柜价",
        member_price: "会员价",
        delivery_price: "配送价",
        min_price: "最低售价",
        factory_price_xd: "出厂价（雪帝）",
        second_station_price_xd: "二级站价（雪帝）",
        factory_price: "出厂价",
        fresh_price: "鲜果价",
      };
      return map[key] || key;
    },
    openPicker() {
      this.$refs.picker.open();
    },
    addProducts(products) {
      const unit = this.customerMap[this.form.customer_id];
      const priceKey =
        unit && unit.price_type ? unit.price_type : "retail_price";
      const existing = new Set(this.items.map((i) => i.product_id));
      products.forEach((product) => {
        if (existing.has(product.id)) {
          return;
        }
        existing.add(product.id);
        const price = Number(
          product[priceKey] !== undefined
            ? product[priceKey]
            : product.retail_price || 0
        );
        const item = {
          product_id: product.id,
          code: product.code,
          full_name: product.full_name,
          aux_unit: product.aux_unit,
          unit_relation: Number(product.unit_relation || 1),
          qty: 1,
          price: isNaN(price) ? 0 : price,
          amount: 0,
          discounted_amount: 0,
          note: "",
          retail_price: Number(product.retail_price || 0),
        };
        this.recalc(item);
        this.items.push(item);
      });
    },
    recalc(item) {
      const amount =
        Math.round(Number(item.qty || 0) * Number(item.price || 0) * 100) / 100;
      item.amount = amount;
      const discount = Number(this.form.discount || 0);
      item.discounted_amount =
        Math.round(amount * (1 - discount / 100) * 100) / 100;
    },
    removeItem(index) {
      this.items.splice(index, 1);
    },
    async handleSave() {
      const valid = await this.$refs.saleForm.validate().catch(() => false);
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
          customer_id: this.form.customer_id || 0,
          items: this.items.map((item) => ({
            product_id: item.product_id,
            qty: item.qty,
            price: item.price,
            unit_relation: item.unit_relation,
            note: item.note,
          })),
        };
        await createSaleOrder(payload);
        this.$message.success("已保存销售单");
        this.$router.replace({ name: "SaleOrderList" });
      } catch (error) {
        this.$message.error(error.message || "保存失败");
      } finally {
        this.saving = false;
      }
    },
    goBack() {
      this.$router.push({ name: "SaleOrderList" });
    },
    formatNum(value) {
      if (value === null || value === undefined || value === "") {
        return "0";
      }
      return String(Number(value));
    },
  },
};
</script>
