<template>
  <section class="home-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">WORKSPACE</span>
        <h1>欢迎回来，{{ displayName }}</h1>
        <p>这是你的工作台。今天从一笔销售单开始吧。</p>
      </div>
      <el-button type="primary" icon="el-icon-plus" @click="goCreateSale">
        新增销售单
      </el-button>
    </div>

    <div class="home-stats">
      <div class="home-stat" v-for="stat in statCards" :key="stat.label">
        <div class="home-stat-icon" :style="{ background: stat.bg }">
          <i :class="stat.icon"></i>
        </div>
        <div class="home-stat-body">
          <span class="home-stat-label">{{ stat.label }}</span>
          <strong class="home-stat-value">{{ stat.value }}</strong>
          <span class="home-stat-note">{{ stat.note }}</span>
        </div>
      </div>
    </div>

    <el-card shadow="never" class="home-card">
      <div slot="header" class="home-card-head">
        <strong>快捷入口</strong>
        <span>常用功能，一键直达</span>
      </div>
      <div class="home-quick">
        <button
          v-for="entry in quickEntries"
          :key="entry.to"
          type="button"
          class="home-quick-item"
          @click="go(entry.to)"
        >
          <span class="home-quick-icon" :style="{ background: entry.bg }">
            <i :class="entry.icon"></i>
          </span>
          <span class="home-quick-name">{{ entry.name }}</span>
          <span class="home-quick-desc">{{ entry.desc }}</span>
        </button>
      </div>
    </el-card>
  </section>
</template>

<script>
import { mapGetters } from "vuex";
import { fetchDashboard } from "../api/dashboard";

export default {
  name: "HomeView",
  data() {
    return {
      stats: {
        product_count: 0,
        unit_count: 0,
        sale_order_count: 0,
        today_sale_count: 0,
        today_sale_amount: 0,
      },
      quickEntries: [
        {
          name: "商品信息",
          desc: "维护商品档案与价格",
          icon: "el-icon-goods",
          bg: "linear-gradient(135deg, #1f7a5a, #0e5c42)",
          to: "/basic/product",
        },
        {
          name: "单位信息",
          desc: "客户与供应商档案",
          icon: "el-icon-s-shop",
          bg: "linear-gradient(135deg, #2f9e73, #1f7a5a)",
          to: "/basic/unit",
        },
        {
          name: "销售单",
          desc: "冰淇淋送货单录入",
          icon: "el-icon-document",
          bg: "linear-gradient(135deg, #0f7a58, #0b6e50)",
          to: "/entry/sale",
        },
        {
          name: "数据查询",
          desc: "报表与数据浏览",
          icon: "el-icon-data-analysis",
          bg: "linear-gradient(135deg, #12836a, #0e5c42)",
          to: "/query",
        },
      ],
    };
  },
  computed: {
    ...mapGetters("auth", ["displayName"]),
    statCards() {
      return [
        {
          label: "商品",
          value: this.stats.product_count,
          note: "商品档案总数",
          icon: "el-icon-goods",
          bg: "linear-gradient(135deg, #1f7a5a, #0e5c42)",
        },
        {
          label: "单位",
          value: this.stats.unit_count,
          note: "客户 / 供应商",
          icon: "el-icon-s-shop",
          bg: "linear-gradient(135deg, #2f9e73, #1f7a5a)",
        },
        {
          label: "销售单",
          value: this.stats.sale_order_count,
          note: "累计单据",
          icon: "el-icon-document",
          bg: "linear-gradient(135deg, #0f7a58, #0b6e50)",
        },
        {
          label: "今日销售",
          value: this.stats.today_sale_count,
          note: `今日 ¥${this.stats.today_sale_amount}`,
          icon: "el-icon-trend-charts",
          bg: "linear-gradient(135deg, #12836a, #0e5c42)",
        },
      ];
    },
  },
  created() {
    this.fetchStats();
  },
  methods: {
    async fetchStats() {
      try {
        const data = await fetchDashboard({
          showLoading: false,
          skipAuthRedirect: true,
        });
        if (data) {
          this.stats = {
            product_count: data.product_count || 0,
            unit_count: data.unit_count || 0,
            sale_order_count: data.sale_order_count || 0,
            today_sale_count: data.today_sale_count || 0,
            today_sale_amount: Number(data.today_sale_amount || 0),
          };
        }
      } catch (error) {
        // 概览失败不影响页面
      }
    },
    go(to) {
      this.$router.push(to);
    },
    goCreateSale() {
      this.$router.push({ name: "SaleOrderCreate" });
    },
  },
};
</script>
