<template>
  <main class="auth-page">
    <section class="auth-panel">
      <div class="auth-brand">
        <div class="brand-mark brand-mark-large">美</div>
        <div>
          <div class="auth-title">美怡乐</div>
          <div class="auth-subtitle">下一代智能管理系统集合</div>
        </div>
      </div>

      <div class="auth-heading">
        <h1>欢迎回来</h1>
        <p>
          登录后进入工作台。商品、客户、价格与数据报表，将在这套系统中持续接入、统一管理。
        </p>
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
        新一代智能管理平台：围绕商品与客户档案构建，业务与数据模块持续演进。
      </p>
    </section>

    <aside class="auth-aside">
      <div class="aside-eyebrow">NEXT-GEN / 01</div>
      <h2>一个入口，管理整个生意。</h2>
      <p>
        从商品价格到客户档案，从业务录入到数据查询——一切围绕一套统一的智能系统展开。
      </p>
      <div class="aside-grid">
        <div>
          <strong>智能商品档案</strong>
          <span>价格体系统一维护</span>
        </div>
        <div>
          <strong>客户价格策略</strong>
          <span>适用价格按单位联动</span>
        </div>
        <div>
          <strong>数据集中沉淀</strong>
          <span>为经营决策提供依据</span>
        </div>
        <div>
          <strong>模块持续演进</strong>
          <span>业务能力按需接入</span>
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
