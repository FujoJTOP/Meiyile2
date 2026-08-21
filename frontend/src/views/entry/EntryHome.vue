<template>
  <section class="product-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BUSINESS ENTRY</span>
        <h1>业务录入</h1>
        <p>选择要录的单据类型。</p>
      </div>
    </div>

    <div class="entry-grid">
      <button
        v-for="type in docTypes"
        :key="type.key"
        type="button"
        class="entry-card"
        @click="go(type.to)"
      >
        <span class="entry-card-icon" :style="{ background: type.bg }">
          <i :class="type.icon"></i>
        </span>
        <span class="entry-card-name">{{ type.name }}</span>
        <span class="entry-card-desc">{{ type.desc }}</span>
      </button>
    </div>
  </section>
</template>

<script>
export default {
  name: "EntryHome",
  data() {
    return {
      docTypes: [
        {
          key: "sale",
          name: "销售单",
          desc: "冰淇淋送货单 · 按客户适用价格取价",
          icon: "el-icon-document",
          bg: "linear-gradient(135deg, #1f7a5a, #0e5c42)",
          to: "/entry/sale",
        },
        {
          key: "purchase",
          name: "进货单",
          desc: "采购进货 · 支持行级折扣与折后金额",
          icon: "el-icon-sell",
          bg: "linear-gradient(135deg, #2f9e73, #1f7a5a)",
          to: "/entry/purchase",
        },
      ],
    };
  },
  methods: {
    go(to) {
      this.$router.push(to);
    },
  },
};
</script>
