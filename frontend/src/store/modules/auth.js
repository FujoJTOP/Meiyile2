import {
  clearSession,
  CSRF_KEY,
  fetchCurrentUser,
  fetchCsrfToken,
  login as loginRequest,
  logout as logoutRequest,
  TOKEN_KEY,
  unwrapApiData,
} from "../../api";
import { getStorage, removeStorage, setStorage } from "../../utils/storage";

const USER_KEY = "meiyile.current_user";
const DEMO_TOKEN = "demo-token";

const state = () => ({
  accessToken: getStorage(TOKEN_KEY, ""),
  user: getStorage(USER_KEY, null),
  initialized: false,
  loading: false,
});

const getters = {
  isAuthenticated: (moduleState) =>
    Boolean(moduleState.accessToken || moduleState.user),
  displayName: (moduleState) =>
    (moduleState.user &&
      (moduleState.user.name || moduleState.user.username)) ||
    "访客",
};

const mutations = {
  SET_TOKEN(moduleState, token) {
    moduleState.accessToken = token || "";
    if (token) {
      setStorage(TOKEN_KEY, token);
    } else {
      removeStorage(TOKEN_KEY);
    }
  },
  SET_USER(moduleState, user) {
    moduleState.user = user || null;
    if (user) {
      setStorage(USER_KEY, user);
    } else {
      removeStorage(USER_KEY);
    }
  },
  SET_INITIALIZED(moduleState, value) {
    moduleState.initialized = Boolean(value);
  },
  SET_LOADING(moduleState, value) {
    moduleState.loading = Boolean(value);
  },
};

const actions = {
  async login({ commit }, credentials) {
    commit("SET_LOADING", true);
    try {
      let csrfToken = getStorage(CSRF_KEY, "");
      if (!csrfToken) {
        const csrfResponse = await fetchCsrfToken({
          showLoading: false,
          skipAuthRedirect: true,
        });
        const csrfPayload = unwrapApiData(csrfResponse);
        csrfToken = csrfPayload && csrfPayload.token;
        if (csrfToken) {
          setStorage(CSRF_KEY, csrfToken);
          if (typeof window !== "undefined") {
            window.__CSRF__ = csrfToken;
          }
        }
      }
      const response = await loginRequest(credentials, {
        showLoading: true,
      });
      const payload = unwrapApiData(response);
      const token = payload && (payload.accessToken || payload.token);
      const user = payload && (payload.user || payload.account);
      const responseCsrfToken =
        payload && (payload.csrfToken || payload.csrf_token);
      if (token) {
        commit("SET_TOKEN", token);
      }
      if (user) {
        commit("SET_USER", user);
      }
      if (responseCsrfToken) {
        setStorage(CSRF_KEY, responseCsrfToken);
        if (typeof window !== "undefined") {
          window.__CSRF__ = responseCsrfToken;
        }
      }
      return payload;
    } finally {
      commit("SET_LOADING", false);
    }
  },
  async initialize({ state: moduleState, commit }) {
    if (moduleState.initialized) {
      return moduleState.user;
    }
    if (moduleState.accessToken === DEMO_TOKEN) {
      commit("SET_INITIALIZED", true);
      return moduleState.user;
    }
    if (moduleState.accessToken || moduleState.user) {
      try {
        const response = await fetchCurrentUser({
          showLoading: false,
          skipAuthRedirect: true,
        });
        const payload = unwrapApiData(response);
        commit("SET_USER", payload && (payload.user || payload));
      } catch (error) {
        commit("SET_TOKEN", "");
        commit("SET_USER", null);
      }
    }
    commit("SET_INITIALIZED", true);
    return moduleState.user;
  },
  async logout({ commit }) {
    try {
      await logoutRequest({ showLoading: false });
    } catch (error) {
      // A local logout should still complete when the API is unavailable.
    } finally {
      clearSession();
      commit("SET_TOKEN", "");
      commit("SET_USER", null);
      commit("SET_INITIALIZED", true);
    }
  },
  enterDemo({ commit }, user = {}) {
    const demoUser = {
      id: "demo",
      username: user.username || "demo",
      name: user.name || "本地演示用户",
      roleName: "平台管理员",
    };
    commit("SET_USER", demoUser);
    commit("SET_TOKEN", DEMO_TOKEN);
    commit("SET_INITIALIZED", true);
    return demoUser;
  },
  /**
   * 页面刷新（F5/地址栏回车）时强制重新登录：只清本地状态，不请求 API。
   * 店面共享电脑场景下，防止别人刷新后直接进入系统。
   */
  clearLocalSession({ commit }) {
    clearSession();
    commit("SET_TOKEN", "");
    commit("SET_USER", null);
    commit("SET_INITIALIZED", true);
  },
};

export default {
  namespaced: true,
  state,
  getters,
  mutations,
  actions,
};
