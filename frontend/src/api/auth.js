import { get, post } from "./client";

export function login(credentials, config = {}) {
  return post("/login", credentials, config);
}

export function logout(config = {}) {
  return post("/logout", null, config);
}

export function fetchCurrentUser(config = {}) {
  return get("/me", null, config);
}

export function fetchCsrfToken(config = {}) {
  return get("/getCsrfToken", null, config);
}
