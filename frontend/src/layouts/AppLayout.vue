<template>
  <el-container class="app-layout">
    <el-header
      class="topbar"
      height="64px"
      :class="`season-${season}`"
      ref="topbar"
      @mousemove.native="onTopbarMove"
      @mouseleave.native="onTopbarLeave"
    >
      <div class="topbar-glow" ref="glow"></div>
      <div class="brand">
        <div class="brand-mark">美</div>
        <div class="brand-copy">
          <strong>美怡乐</strong>
          <span>管理平台</span>
        </div>
      </div>

      <el-menu
        :default-active="activeMenu"
        :router="true"
        mode="horizontal"
        class="top-menu"
      >
        <el-menu-item index="/home">
          <span>首页</span>
        </el-menu-item>
        <el-menu-item index="/entry/orders">
          <span>业务录入</span>
        </el-menu-item>
        <el-menu-item index="/query">
          <span>数据查询</span>
        </el-menu-item>
        <el-submenu index="basic">
          <template slot="title">基本信息</template>
          <el-menu-item index="/basic/product">
            <span>商品信息</span>
          </el-menu-item>
          <el-menu-item index="/basic/unit">
            <span>单位信息</span>
          </el-menu-item>
        </el-submenu>
      </el-menu>

      <div class="topbar-spacer"></div>

      <div class="topbar-weather" :title="weatherTitle">
        <WeatherIcon
          :code="weather ? weather.code : null"
          :season="season"
          :desc="weather ? weather.desc : ''"
        />
        <template v-if="weather">
          <span class="weather-temp">{{ weather.temp }}°</span>
          <span class="weather-city">{{ weather.city }}</span>
        </template>
      </div>

      <div class="topbar-user">
        <button
          type="button"
          class="user-setting"
          title="设置"
          aria-label="设置"
          @click="openSettings"
        >
          <svg
            viewBox="0 0 24 24"
            width="17"
            height="17"
            fill="none"
            stroke="currentColor"
            stroke-width="1.7"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
          >
            <circle cx="12" cy="12" r="3.2"></circle>
            <path
              d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.7 1.7 0 0 0-1.87-.34 1.7 1.7 0 0 0-1 1.55V21a2 2 0 1 1-4 0v-.09a1.7 1.7 0 0 0-1-1.55 1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.7 1.7 0 0 0 .34-1.87 1.7 1.7 0 0 0-1.55-1H3a2 2 0 1 1 0-4h.09a1.7 1.7 0 0 0 1.55-1 1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.7 1.7 0 0 0 1.87.34h.01a1.7 1.7 0 0 0 1-1.55V3a2 2 0 1 1 4 0v.09a1.7 1.7 0 0 0 1 1.55h.01a1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.7 1.7 0 0 0-.34 1.87v.01a1.7 1.7 0 0 0 1.55 1H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.55 1z"
            ></path>
          </svg>
        </button>

        <el-dropdown trigger="click" @command="handleCommand">
          <button type="button" class="user-menu">
            <el-avatar :size="30">{{ avatarText }}</el-avatar>
            <span class="user-name">{{ displayName }}</span>
            <i class="el-icon-arrow-down"></i>
          </button>
          <el-dropdown-menu slot="dropdown">
            <el-dropdown-item command="logout">
              <i class="el-icon-switch-button"></i>
              退出登录
            </el-dropdown-item>
          </el-dropdown-menu>
        </el-dropdown>
      </div>
    </el-header>

    <el-main class="app-content">
      <router-view />
    </el-main>
  </el-container>
</template>

<script>
import { mapGetters } from "vuex";
import { get, unwrapApiData } from "../api/client";
import WeatherIcon from "../components/WeatherIcon.vue";

const SEASONS = {
  3: "spring",
  4: "spring",
  5: "spring",
  6: "summer",
  7: "summer",
  8: "summer",
  9: "autumn",
  10: "autumn",
  11: "autumn",
  12: "winter",
  1: "winter",
  2: "winter",
};

// 与登录启动弹窗一致的「待开发」提示
const SETTINGS_NOTICE_HTML = [
  '<div class="dev-notice">',
  '  <svg class="dev-notice-icon" viewBox="0 0 24 24" width="52" height="52" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">',
  '    <circle cx="12" cy="12" r="3.4"></circle>',
  '    <path d="M12 1.8v2.6M12 19.6v2.6M1.8 12h2.6M19.6 12h2.6"></path>',
  '    <path d="M4.6 4.6l1.9 1.9M17.5 17.5l1.9 1.9M19.4 4.6l-1.9 1.9M6.5 17.5l-1.9 1.9"></path>',
  '    <circle cx="12" cy="12" r="6.6" stroke-dasharray="6 4.5"></circle>',
  "  </svg>",
  '  <p class="dev-notice-title">功能待开发</p>',
  '  <p class="dev-notice-note">设置功能正在建设中，敬请期待后续版本。</p>',
  "</div>",
].join("");

export default {
  name: "AppLayout",
  components: { WeatherIcon },
  data() {
    return {
      weather: null,
    };
  },
  computed: {
    ...mapGetters("auth", ["displayName"]),
    season() {
      return SEASONS[new Date().getMonth() + 1] || "summer";
    },
    avatarText() {
      return this.displayName.slice(0, 1);
    },
    activeMenu() {
      return this.$route.path;
    },
    weatherTitle() {
      if (!this.weather) {
        return "季节天气";
      }
      const desc = this.weather.code_zh || this.weather.desc || "";
      return `${this.weather.city} ${desc} ${this.weather.temp}°`.trim();
    },
  },
  created() {
    this.fetchWeather();
  },
  methods: {
    // 顶栏背景互动：季节色光斑平滑跟随鼠标（transition 平滑 + 减少动效时禁用）
    onTopbarMove(event) {
      const glow = this.$refs.glow;
      if (!glow || !event.currentTarget) {
        return;
      }
      const rect = event.currentTarget.getBoundingClientRect();
      const x = event.clientX - rect.left - 170;
      const y = event.clientY - rect.top - 170;
      glow.style.transform = `translate(${x}px, ${y}px)`;
      glow.classList.add("is-active");
    },
    onTopbarLeave() {
      const glow = this.$refs.glow;
      if (glow) {
        glow.classList.remove("is-active");
      }
    },
    async fetchWeather() {
      // 优先浏览器坐标（更贴近用户所在位置），失败降级为服务器 IP 定位
      const byGeo = () =>
        new Promise((resolve) => {
          if (!navigator.geolocation) {
            resolve(null);
            return;
          }
          navigator.geolocation.getCurrentPosition(
            (pos) =>
              resolve({
                lat: pos.coords.latitude.toFixed(4),
                lon: pos.coords.longitude.toFixed(4),
              }),
            () => resolve(null),
            { timeout: 5000, maximumAge: 600000 }
          );
        });

      try {
        const geo = await byGeo();
        const params = geo ? { lat: geo.lat, lon: geo.lon } : {};
        const data = await get("/weather", params, {
          showLoading: false,
          skipAuthRedirect: true,
        }).then((response) => unwrapApiData(response));
        if (data && data.temp !== null && data.temp !== undefined) {
          this.weather = data;
        }
      } catch (error) {
        // 天气不可用时保持季节氛围，不打扰用户
      }
    },
    openSettings() {
      this.$alert(SETTINGS_NOTICE_HTML, "设置", {
        dangerouslyUseHTMLString: true,
        confirmButtonText: "我知道了",
        customClass: "dev-notice-box",
        showClose: false,
        closeOnClickModal: false,
        closeOnPressEscape: false,
      });
    },
    async handleCommand(command) {
      if (command !== "logout") {
        return;
      }
      await this.$store.dispatch("auth/logout");
      this.$router.push({ name: "Login" });
    },
  },
};
</script>
