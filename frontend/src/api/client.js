import axios from "axios";
import { Loading, Message } from "element-ui";

const TOKEN_KEY = "meiyile.access_token";
const CSRF_KEY = "meiyile.csrf_token";
const USER_KEY = "meiyile.current_user";
const baseURL = process.env.VUE_APP_API_BASE_URL || "/api";

export const http = axios.create({
  baseURL,
  timeout: 15000,
  withCredentials: true,
  headers: {
    Accept: "application/json",
  },
});

let activeRequests = 0;
let loadingInstance = null;

function readStorage(key) {
  try {
    const rawValue = window.localStorage.getItem(key);
    if (rawValue === null) {
      return null;
    }
    try {
      return JSON.parse(rawValue);
    } catch (error) {
      return rawValue;
    }
  } catch (error) {
    return null;
  }
}

function clearSession() {
  try {
    window.localStorage.removeItem(TOKEN_KEY);
    window.localStorage.removeItem(CSRF_KEY);
    window.localStorage.removeItem(USER_KEY);
  } catch (error) {
    // Storage can be unavailable in private browsing contexts.
  }
}

function loginPath() {
  const basePath = process.env.BASE_URL || "/";
  const normalizedBase = basePath.endsWith("/") ? basePath : `${basePath}/`;
  return `${normalizedBase}login`;
}

function redirectToLogin() {
  if (typeof window === "undefined") {
    return;
  }
  const target = loginPath();
  if (window.location.pathname !== target) {
    Message.warning("登录状态已失效，请重新登录");
    window.location.href = target;
  }
}

function isApplicationFailure(payload) {
  const code =
    payload && typeof payload.code === "number" ? payload.code : null;
  // Success codes live at 10000+ (10001 is ok); failures occupy 4000-9999.
  return code !== null && code >= 4000 && code < 10000;
}

function createApplicationError(response) {
  const error = new Error((response.data && response.data.msg) || "请求失败");
  error.response = response;
  error.isApiError = true;
  return error;
}

export function unwrapApiData(response) {
  const payload =
    response && Object.prototype.hasOwnProperty.call(response, "data")
      ? response.data
      : response;

  if (
    payload &&
    typeof payload === "object" &&
    Object.prototype.hasOwnProperty.call(payload, "code") &&
    Object.prototype.hasOwnProperty.call(payload, "data")
  ) {
    return payload.data;
  }

  return payload;
}

function startLoading() {
  activeRequests += 1;
  if (!loadingInstance) {
    loadingInstance = Loading.service({
      lock: true,
      text: "正在加载",
      background: "rgba(255, 255, 255, 0.72)",
    });
  }
}

function stopLoading() {
  activeRequests = Math.max(0, activeRequests - 1);
  if (activeRequests === 0 && loadingInstance) {
    loadingInstance.close();
    loadingInstance = null;
  }
}

http.interceptors.request.use(
  (config) => {
    config.headers = config.headers || {};
    const token = readStorage(TOKEN_KEY);
    const csrfToken =
      readStorage(CSRF_KEY) ||
      (typeof window !== "undefined" ? window.__CSRF__ : null);

    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
    if (csrfToken) {
      config.headers["X-CSRF-Token"] = csrfToken;
    }
    if (config.showLoading) {
      startLoading();
    }
    return config;
  },
  (error) => Promise.reject(error)
);

http.interceptors.response.use(
  (response) => {
    if (response.config.showLoading) {
      stopLoading();
    }
    if (isApplicationFailure(response.data)) {
      const error = createApplicationError(response);
      if (response.data.code === 5001) {
        clearSession();
        if (!response.config.skipAuthRedirect) {
          redirectToLogin();
        }
      }
      return Promise.reject(error);
    }
    return response;
  },
  (error) => {
    if (error.config && error.config.showLoading) {
      stopLoading();
    }

    const status = error.response && error.response.status;
    if (
      (status === 401 || status === 403) &&
      !(error.config && error.config.skipAuthRedirect)
    ) {
      clearSession();
      redirectToLogin();
    }
    return Promise.reject(error);
  }
);

export function request(config) {
  return http.request(config);
}

export function get(url, params, config = {}) {
  return request({ ...config, url, method: "get", params });
}

export function post(url, data, config = {}) {
  return request({ ...config, url, method: "post", data });
}

export function put(url, data, config = {}) {
  return request({ ...config, url, method: "put", data });
}

export function patch(url, data, config = {}) {
  return request({ ...config, url, method: "patch", data });
}

export function del(url, data, config = {}) {
  return request({ ...config, url, method: "delete", data });
}

export function upload(url, data, config = {}) {
  const formData = new FormData();
  Object.keys(data || {}).forEach((key) => {
    const value = data[key];
    if (Array.isArray(value)) {
      value.forEach((item) => formData.append(key, item));
      return;
    }
    formData.append(key, value);
  });
  return post(url, formData, config);
}

export { TOKEN_KEY, CSRF_KEY, USER_KEY, clearSession };

export default http;
