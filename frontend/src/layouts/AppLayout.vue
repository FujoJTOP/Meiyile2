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
        <el-menu-item index="/entry/sale">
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

      <el-dropdown trigger="click" @command="handleCommand">
        <button type="button" class="user-menu">
          <el-avatar :size="30">{{ avatarText }}</el-avatar>
          <span class="user-name">{{ displayName }}</span>
          <i class="el-icon-arrow-down"></i>
        </button>
        <el-dropdown-menu slot="dropdown">
          <el-dropdown-item command="settings">
            <i class="el-icon-setting"></i>
            设置
          </el-dropdown-item>
          <el-dropdown-item command="logout" divided>
            <i class="el-icon-switch-button"></i>
            退出登录
          </el-dropdown-item>
        </el-dropdown-menu>
      </el-dropdown>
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
    async handleCommand(command) {
      if (command === "settings") {
        this.$message({
          message: "功能待开发，敬请期待",
          type: "info",
          duration: 2000,
        });
        return;
      }
      if (command !== "logout") {
        return;
      }
      await this.$store.dispatch("auth/logout");
      this.$router.push({ name: "Login" });
    },
  },
};
</script>
