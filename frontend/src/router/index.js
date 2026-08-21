import Vue from "vue";
import Router from "vue-router";

import AppLayout from "../layouts/AppLayout.vue";
import EntryHome from "../views/entry/EntryHome.vue";
import QueryHome from "../views/query/QueryHome.vue";
import ProductList from "../views/basic/ProductList.vue";
import UnitList from "../views/basic/UnitList.vue";
import Login from "../views/auth/Login.vue";
import NotFound from "../views/NotFound.vue";
import store from "../store";

Vue.use(Router);

export const landingRoute = "/basic/product";

const router = new Router({
  mode: "history",
  base: process.env.BASE_URL,
  routes: [
    {
      path: "/login",
      name: "Login",
      component: Login,
      meta: {
        public: true,
        title: "登录",
      },
    },
    {
      path: "/",
      component: AppLayout,
      redirect: landingRoute,
      children: [
        {
          path: "/entry",
          name: "EntryHome",
          component: EntryHome,
          meta: {
            requiresAuth: true,
            title: "业务录入",
          },
        },
        {
          path: "/query",
          name: "QueryHome",
          component: QueryHome,
          meta: {
            requiresAuth: true,
            title: "数据查询",
          },
        },
        {
          path: "/basic/product",
          name: "ProductList",
          component: ProductList,
          meta: {
            requiresAuth: true,
            title: "商品信息",
          },
        },
        {
          path: "/basic/unit",
          name: "UnitList",
          component: UnitList,
          meta: {
            requiresAuth: true,
            title: "单位信息",
          },
        },
      ],
    },
    {
      path: "*",
      name: "NotFound",
      component: NotFound,
      meta: {
        public: true,
        title: "页面不存在",
      },
    },
  ],
  scrollBehavior() {
    return { x: 0, y: 0 };
  },
});

router.beforeEach(async (to, from, next) => {
  await store.dispatch("auth/initialize");

  const requiresAuth = to.matched.some((route) => route.meta.requiresAuth);
  const isAuthenticated = store.getters["auth/isAuthenticated"];

  if (requiresAuth && !isAuthenticated) {
    next({
      name: "Login",
      query: {
        redirect: to.fullPath,
      },
    });
    return;
  }

  if (to.name === "Login" && isAuthenticated) {
    next(landingRoute);
    return;
  }

  next();
});

router.afterEach((to) => {
  const title = to.meta && to.meta.title;
  if (title) {
    document.title = `${title} - ${
      process.env.VUE_APP_TITLE || "美怡乐管理平台"
    }`;
  }
});

export default router;
