<template>
  <div id="app" class="app-fade-in">
    <transition name="page-fade" mode="out-in">
      <router-view />
    </transition>
  </div>
</template>

<script>
export default {
  name: "App",
  mounted() {
    // 应用就绪后淡出首屏启动画面（index.html 中的 #boot-screen）
    const boot = document.getElementById("boot-screen");
    if (!boot) {
      return;
    }
    boot.classList.add("boot-leave");
    const remove = () => boot.remove();
    boot.addEventListener("transitionend", remove, { once: true });
    // 兜底：即使 transitionend 未触发也要移除，避免遮挡
    window.setTimeout(remove, 700);
  },
};
</script>
