<template>
  <div id="app" class="app-fade-in">
    <transition name="page-fade" mode="out-in">
      <router-view />
    </transition>
  </div>
</template>

<script>
const DEV_NOTICE_HTML = [
  '<div class="dev-notice">',
  '  <svg class="dev-notice-icon" viewBox="0 0 24 24" width="52" height="52" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">',
  '    <circle cx="12" cy="12" r="3.4"></circle>',
  '    <path d="M12 1.8v2.6M12 19.6v2.6M1.8 12h2.6M19.6 12h2.6"></path>',
  '    <path d="M4.6 4.6l1.9 1.9M17.5 17.5l1.9 1.9M19.4 4.6l-1.9 1.9M6.5 17.5l-1.9 1.9"></path>',
  '    <circle cx="12" cy="12" r="6.6" stroke-dasharray="6 4.5"></circle>',
  "  </svg>",
  '  <p class="dev-notice-title">此系统仍然开发中</p>',
  '  <p class="dev-notice-note">部分功能与界面会持续调整，敬请期待正式版本。</p>',
  "</div>",
].join("");

export default {
  name: "App",
  mounted() {
    // 应用就绪后淡出首屏启动画面（index.html 中的 #boot-screen）
    const boot = document.getElementById("boot-screen");
    if (boot) {
      boot.classList.add("boot-leave");
      const remove = () => boot.remove();
      boot.addEventListener("transitionend", remove, { once: true });
      // 兜底：即使 transitionend 未触发也要移除，避免遮挡
      window.setTimeout(remove, 700);
    }

    // 启动提示：系统仍在开发中，需用户手动确认。
    // 立即弹出（不等启动屏淡出完成），弹窗层级已提到启动屏之上。
    this.showDevNotice();
  },
  methods: {
    showDevNotice() {
      this.$alert(DEV_NOTICE_HTML, "开发提示", {
        dangerouslyUseHTMLString: true,
        confirmButtonText: "我知道了",
        customClass: "dev-notice-box",
        showClose: false,
        closeOnClickModal: false,
        closeOnPressEscape: false,
      });
    },
  },
};
</script>
