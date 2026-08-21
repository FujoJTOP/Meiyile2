<template>
  <section class="home-page">
    <div class="home-hero">
      <div class="home-hero-copy">
        <span class="home-hero-eyebrow">MEIYILE · WORKSPACE</span>
        <h1>你好，{{ displayName }}</h1>
        <p>把冰淇淋生意，放进一个系统。</p>
      </div>
      <div class="home-hero-stat">
        <span>今日销售</span>
        <strong>¥{{ formatNum(stats.today_sale_amount) }}</strong>
        <em>{{ today }} · {{ stats.today_sale_count }} 张单据</em>
      </div>
    </div>

    <div class="home-metrics">
      <div
        v-for="m in metrics"
        :key="m.label"
        class="home-metric"
        :style="{ '--m-color': m.color }"
      >
        <span class="home-metric-label">{{ m.label }}</span>
        <strong class="home-metric-value">{{ m.value }}</strong>
        <span class="home-metric-note">{{ m.note }}</span>
      </div>
    </div>

    <div class="home-section">
      <div class="home-section-head">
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
    </div>

    <div v-if="notice" class="home-notice">
      <div class="home-notice-version">
        v{{ notice.version.replace(/^v/, "") }}
      </div>
      <div class="home-notice-copy">
        <strong>{{ notice.title }}</strong>
        <span>{{ notice.released_at }} · 点击"我知道了"查看</span>
      </div>
      <el-button type="text" class="home-notice-ack" @click="acknowledgeNotice">
        我知道了
      </el-button>
      <el-button
        type="text"
        class="home-notice-history"
        @click="historyVisible = true"
      >
        查看历史版本
      </el-button>
    </div>

    <NoticeHistory :visible.sync="historyVisible" />
  </section>
</template>

<script>
import { mapGetters } from "vuex";
import { fetchDashboard } from "../api/dashboard";
import { fetchLatestNotice } from "../api/notice";
import { getStorage, setStorage } from "../utils/storage";
import NoticeHistory from "../components/NoticeHistory.vue";

const NOTICE_READ_KEY = "meiyile.notice_read";

export default {
  name: "HomeView",
  components: { NoticeHistory },
  data() {
    return {
      stats: {
        product_count: 0,
        unit_count: 0,
        sale_order_count: 0,
        today_sale_count: 0,
        today_sale_amount: 0,
      },
      notice: null,
      historyVisible: false,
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
          name: "业务录入",
          desc: "销售单与进货单统一管理",
          icon: "el-icon-document",
          bg: "linear-gradient(135deg, #0f7a58, #0b6e50)",
          to: "/entry/orders",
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
    today() {
      const d = new Date();
      const mm = String(d.getMonth() + 1).padStart(2, "0");
      const dd = String(d.getDate()).padStart(2, "0");
      return `${d.getFullYear()}-${mm}-${dd}`;
    },
    metrics() {
      return [
        {
          label: "商品",
          value: this.stats.product_count,
          note: "商品档案总数",
          color: "#1f7a5a",
        },
        {
          label: "单位",
          value: this.stats.unit_count,
          note: "客户 / 供应商",
          color: "#2f9e73",
        },
        {
          label: "销售单",
          value: this.stats.sale_order_count,
          note: "累计单据",
          color: "#0f7a58",
        },
      ];
    },
  },
  created() {
    this.fetchStats();
    this.fetchNotice();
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
    async fetchNotice() {
      try {
        const data = await fetchLatestNotice({
          showLoading: false,
          skipAuthRedirect: true,
        });
        if (
          data &&
          data.version &&
          data.version !== getStorage(NOTICE_READ_KEY, "")
        ) {
          this.notice = data;
        }
      } catch (error) {
        // 公告不可用不影响
      }
    },
    acknowledgeNotice() {
      if (this.notice) {
        setStorage(NOTICE_READ_KEY, this.notice.version);
        this.notice = null;
      }
    },
    go(to) {
      this.$router.push(to);
    },
    formatNum(value) {
      if (value === null || value === undefined) {
        return "0";
      }
      return String(Number(value));
    },
  },
};
</script>
