# Meiyile Frontend Foundation

This directory is a clean Vue 2 foundation for the next Meiyile management
platform. It keeps the legacy stack used by `meiyile-master` without bringing
over any of the old business pages.

## Stack

- Vue 2
- Vue CLI 4
- Element UI 2
- Vue Router 3
- Vuex 3
- Axios

## Local development

```bash
npm install
npm run serve
```

The default dev server is available at `http://localhost:8080/`. It proxies
`/api` to `http://127.0.0.1:8888` by default. Copy `.env.example` to `.env`
when the API target or deployment path needs to be changed.

The default local demo login uses `demo` / `demo` and does not call the
backend. Set `VUE_APP_DEMO_AUTH=false` to use the real `/login` API.

## Verification

```bash
npm run lint
npm run build
```

## Directory map

```text
src/
  api/       Axios client and API service boundaries
  layouts/   Authenticated application shell
  router/    Public and protected routes
  store/     Namespaced Vuex modules
  styles/    Global design tokens and component overrides
  utils/     Small browser-side helpers
  views/     Placeholder auth, workspace, and fallback pages
```
