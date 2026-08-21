<template>
  <el-dialog
    :visible="visible"
    :before-close="handleClose"
    custom-class="history-dialog"
    width="560px"
    title="版本历史"
  >
    <div class="history-dialog-head">
      <span class="history-dialog-sub">从 v0.1.0 到最新，记录每一次更新</span>
    </div>

    <div v-if="loading" class="history-empty">
      <i class="el-icon-loading"></i> 正在加载版本历史…
    </div>

    <div v-else-if="error" class="history-empty">
      <span>历史加载失败，请稍后重试</span>
    </div>

    <div v-else-if="items.length === 0" class="history-empty">
      <span>暂无历史版本</span>
    </div>

    <ol v-else class="history-list">
      <li v-for="item in items" :key="item.version" class="history-item">
        <div class="history-dot" aria-hidden="true"></div>
        <div class="history-body">
          <div class="history-head">
            <span class="history-version">v{{ item.version.replace(/^v/, "") }}</span>
            <span class="history-date">{{ item.released_at }}</span>
          </div>
          <div class="history-title">{{ item.title }}</div>
          <ul class="history-items">
            <li v-for="(entry, index) in item.items" :key="index">{{ entry }}</li>
          </ul>
        </div>
      </li>
    </ol>
  </el-dialog>
</template>

<script>
import { fetchNoticeHistory } from "../api/notice";

export default {
  name: "NoticeHistory",
  props: {
    visible: {
      type: Boolean,
      default: false,
    },
  },
  data() {
    return {
      loading: false,
      error: false,
      items: [],
    };
  },
  watch: {
    visible(value) {
      if (value && this.items.length === 0) {
        this.fetchHistory();
      }
    },
  },
  methods: {
    handleClose() {
      this.$emit("update:visible", false);
    },
    async fetchHistory() {
      this.loading = true;
      this.error = false;
      try {
        const data = await fetchNoticeHistory({
          showLoading: false,
          skipAuthRedirect: true,
        });
        this.items = Array.isArray(data) ? data : [];
      } catch (error) {
        this.error = true;
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>
