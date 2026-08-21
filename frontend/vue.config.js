const apiTarget = process.env.VUE_APP_DEV_API_TARGET || "http://127.0.0.1:8888";

module.exports = {
  productionSourceMap: false,
  publicPath: process.env.VUE_APP_PUBLIC_PATH || "/",
  lintOnSave: process.env.NODE_ENV !== "production",
  devServer: {
    host: "0.0.0.0",
    port: Number(process.env.VUE_APP_DEV_PORT || 8080),
    proxy: {
      "/api": {
        target: apiTarget,
        secure: false,
        changeOrigin: false,
        pathRewrite: {
          "^/api": "",
        },
      },
    },
  },
  chainWebpack: (config) => {
    config.plugin("html").tap((args) => {
      args[0].title = process.env.VUE_APP_TITLE || "美怡乐管理平台";
      return args;
    });
  },
};
