const state = () => ({
  sidebarCollapsed: false,
  mobileMenuVisible: false,
  pageTitle: "工作台",
});

const getters = {
  sidebarCollapsed: (moduleState) => moduleState.sidebarCollapsed,
  mobileMenuVisible: (moduleState) => moduleState.mobileMenuVisible,
  pageTitle: (moduleState) => moduleState.pageTitle,
};

const mutations = {
  TOGGLE_SIDEBAR(moduleState) {
    moduleState.sidebarCollapsed = !moduleState.sidebarCollapsed;
  },
  SET_SIDEBAR(moduleState, value) {
    moduleState.sidebarCollapsed = Boolean(value);
  },
  SET_MOBILE_MENU(moduleState, value) {
    moduleState.mobileMenuVisible = Boolean(value);
  },
  SET_PAGE_TITLE(moduleState, title) {
    moduleState.pageTitle = title || "工作台";
  },
};

const actions = {
  toggleSidebar({ commit }) {
    commit("TOGGLE_SIDEBAR");
  },
  closeMobileMenu({ commit }) {
    commit("SET_MOBILE_MENU", false);
  },
  setPageTitle({ commit }, title) {
    commit("SET_PAGE_TITLE", title);
  },
};

export default {
  namespaced: true,
  state,
  getters,
  mutations,
  actions,
};
