import Vue from "vue";
import Router from "vue-router";

import AppLayout from "../layouts/AppLayout.vue";
import HomeView from "../views/Home.vue";
import EntryHome from "../views/entry/EntryHome.vue";
import SaleOrderList from "../views/entry/SaleOrderList.vue";
import SaleOrderCreate from "../views/entry/SaleOrderCreate.vue";
import PurchaseOrderList from "../views/entry/PurchaseOrderList.vue";
import PurchaseOrderCreate from "../views/entry/PurchaseOrderCreate.vue";
import QueryHome from "../views/query/QueryHome.vue";
import ProductList from "../views/basic/ProductList.vue";
import UnitList from "../views/basic/UnitList.vue";
import Login from "../views/auth/Login.vue";
import NotFound from "../views/NotFound.vue";
import store from "../store";

Vue.use(Router);

export const landingRoute = "/home";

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
          path: "/home",
          name: "Home",
          component: HomeView,
          meta: {
            requiresAuth: true,
            title: "主页",
          },
        },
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
          path: "/entry/sale",
          name: "SaleOrderList",
          component: SaleOrderList,
          meta: {
            requiresAuth: true,
            title: "销售单",
          },
        },
        {
          path: "/entry/sale/new",
          name: "SaleOrderCreate",
          component: SaleOrderCreate,
          meta: {
            requiresAuth: true,
            title: "新增销售单",
          },
        },
        {
          path: "/entry/purchase",
          name: "PurchaseOrderList",
          component: PurchaseOrderList,
          meta: {
            requiresAuth: true,
            title: "进货单",
          },
        },
        {
          path: "/entry/purchase/new",
          name: "PurchaseOrderCreate",
          component: PurchaseOrderCreate,
          meta: {
            requiresAuth: true,
            title: "新增进货单",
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

/**
 * 判断当前页面是否为整页刷新（F5/地址栏回车），SPA 内部跳转不算。
 *
 * @return {boolean}
 */
function isPageReload() {
  try {
    const entries = performance.getEntriesByType("navigation");
    if (entries && entries.length) {
      return entries[0].type === "reload";
    }
  } catch (error) {
    // 忽略不支持的环境
  }
  try {
    return performance.navigation && performance.navigation.type === 1;
  } catch (error) {
    return false;
  }
}

router.beforeEach(async (to, from, next) => {
  // 整页刷新时强制重新登录：清掉本地会话并回到登录页（保留 redirect 参数）。
  // 只在页面加载后的首次导航判断（from.name 为空），避免 SPA 内部跳转被误判。
  if (!from.name && isPageReload()) {
    await store.dispatch("auth/clearLocalSession");
    if (to.name !== "Login") {
      next({
        name: "Login",
        query: {
          redirect: to.fullPath,
        },
      });
      return;
    }
  }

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
