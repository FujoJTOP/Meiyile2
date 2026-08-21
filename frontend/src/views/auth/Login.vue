<template>
  <main class="auth-page">
    <section class="auth-panel">
      <div class="auth-brand">
        <div class="brand-mark brand-mark-large">美</div>
        <div>
          <div class="auth-title">美怡乐</div>
          <div class="auth-subtitle">管理平台基础框架</div>
        </div>
      </div>

      <div class="auth-heading">
        <h1>欢迎回来</h1>
        <p>登录后进入工作台，业务模块将在此基础上逐步接入。</p>
      </div>

      <el-form
        ref="loginForm"
        :model="form"
        :rules="rules"
        label-position="top"
        @submit.native.prevent="handleSubmit"
      >
        <el-form-item label="账号" prop="username">
          <el-input
            v-model.trim="form.username"
            prefix-icon="el-icon-user"
            autocomplete="username"
            placeholder="请输入账号"
          ></el-input>
        </el-form-item>
        <el-form-item label="密码" prop="password">
          <el-input
            v-model="form.password"
            prefix-icon="el-icon-lock"
            type="password"
            autocomplete="current-password"
            show-password
            placeholder="请输入密码"
          ></el-input>
        </el-form-item>
        <el-button
          type="primary"
          native-type="submit"
          class="auth-submit"
          :loading="loading"
        >
          {{ demoEnabled ? "进入本地演示" : "登录" }}
        </el-button>
      </el-form>

      <p class="auth-hint">
        当前为基础框架阶段。演示入口不会请求后端，便于先确认导航、权限和布局骨架。
      </p>
    </section>

    <aside class="auth-aside">
      <div class="aside-eyebrow">FOUNDATION / 01</div>
      <h2>把复杂业务，放进一个稳定的工作台。</h2>
      <p>
        路由、状态、请求和权限入口已经分层，后续业务页面可以按模块独立演进。
      </p>
      <div class="aside-grid">
        <div>
          <strong>Vue 2</strong>
          <span>渐进式视图层</span>
        </div>
        <div>
          <strong>Element UI</strong>
          <span>一致的后台组件</span>
        </div>
        <div>
          <strong>Vuex</strong>
          <span>可追踪的状态</span>
        </div>
        <div>
          <strong>Axios</strong>
          <span>统一请求边界</span>
        </div>
      </div>
    </aside>
  </main>
</template>

<script>
import { landingRoute } from "../../router";

export default {
  name: "LoginView",
  data() {
    return {
      form: {
        username: "demo",
        password: "demo",
      },
      loading: false,
      rules: {
        username: [{ required: true, message: "请输入账号", trigger: "blur" }],
        password: [{ required: true, message: "请输入密码", trigger: "blur" }],
      },
    };
  },
  computed: {
    demoEnabled() {
      return process.env.VUE_APP_DEMO_AUTH !== "false";
    },
  },
  methods: {
    async handleSubmit() {
      const valid = await this.$refs.loginForm.validate().catch(() => false);
      if (!valid) {
        return;
      }

      this.loading = true;
      try {
        if (this.demoEnabled) {
          await this.$store.dispatch("auth/enterDemo", {
            username: this.form.username,
            name:
              this.form.username === "demo"
                ? "本地演示用户"
                : this.form.username,
          });
        } else {
          await this.$store.dispatch("auth/login", this.form);
        }
        const redirect = this.$route.query.redirect || landingRoute;
        this.$router.replace(redirect);
      } catch (error) {
        this.$message.error(
          (error.response &&
            error.response.data &&
            (error.response.data.message || error.response.data.msg)) ||
            "登录失败，请稍后重试"
        );
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>
