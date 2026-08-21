<template>
  <el-container class="app-layout">
    <el-header class="topbar" height="64px">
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
        background-color="transparent"
        text-color="#b9c8c2"
        active-text-color="#ffffff"
      >
        <el-menu-item index="/entry">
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
    </el-header>

    <el-main class="app-content">
      <router-view />
    </el-main>
  </el-container>
</template>

<script>
import { mapGetters } from "vuex";

export default {
  name: "AppLayout",
  computed: {
    ...mapGetters("auth", ["displayName"]),
    avatarText() {
      return this.displayName.slice(0, 1);
    },
    activeMenu() {
      return this.$route.path;
    },
  },
  methods: {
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
