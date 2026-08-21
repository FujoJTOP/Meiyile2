<template>
  <main class="login-page">
    <section class="login-story">
      <div class="login-brand">
        <div class="login-brand-mark">美</div>
        <div class="login-brand-copy">
          <strong>美怡乐</strong>
          <span>MEIYILE MANAGEMENT</span>
        </div>
      </div>

      <div class="login-eyebrow">下一代智能管理系统集合</div>
      <h1 class="login-title">
        把冰淇淋生意，<br />
        放进一个系统。
      </h1>
      <p class="login-lead">
        商品、客户与价格统一管理，业务与数据模块持续接入。
      </p>

      <ul class="login-features">
        <li>
          <strong>商品档案</strong>
          <span>27 个字段完整维护，价格体系统一</span>
        </li>
        <li>
          <strong>客户价格</strong>
          <span>适用价格按单位联动，开单即取价</span>
        </li>
        <li>
          <strong>数据沉淀</strong>
          <span>业务与报表模块持续演进</span>
        </li>
      </ul>

      <div class="login-foot">美怡乐 · 冷鲜生意，清爽管理</div>
    </section>

    <section class="login-panel">
      <div class="login-card">
        <div class="login-card-head">
          <h2>欢迎回来</h2>
          <p>登录后进入工作台</p>
        </div>

        <el-form
          ref="loginForm"
          :model="form"
          :rules="rules"
          label-position="top"
          class="login-form"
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
            class="login-submit"
            :loading="loading"
          >
            {{ demoEnabled ? "进入本地演示" : "登录" }}
          </el-button>
        </el-form>

        <div class="login-card-foot">账号 Fujo · 环境账号模式</div>
      </div>
    </section>
  </main>
</template>

<script>
import { landingRoute } from "../../router";

export default {
  name: "LoginView",
  data() {
    return {
      form: {
        username: "Fujo",
        password: "",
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
