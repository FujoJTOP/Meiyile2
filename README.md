# 美怡乐管理平台

这是美怡乐新项目的底层工程。它沿用第一版的技术栈，但不复制第一版已经停止开发的业务页面：

- 前端：Vue 2、Vue CLI 4、Element UI 2、Vue Router 3、Vuex 3、Axios
- 后端：PHP、ThinkPHP 5
- 本地联调：Vue CLI dev proxy + PHP/Apache API
- 数据库：MySQL（先保留配置边界，业务表按需求逐步建立）

## 目录

```text
frontend/     Vue 2 管理端应用
backend/      ThinkPHP 5 API 应用
docs/         架构和接口约定
docker/       本地后端与数据库容器配置
```

## 快速开始

### 1. 启动前端

```bash
cd frontend
npm install
npm run serve
```

默认地址：`http://localhost:8080/`

前端默认开启本地演示登录（`demo` / `demo`），因此不依赖后端即可先检查路由和布局。需要联调真实登录时，将 `frontend/.env.example` 复制为 `frontend/.env`，并设置：

```dotenv
VUE_APP_DEMO_AUTH=false
```

### 2. 启动后端

后端需要 PHP、Composer 和 ThinkPHP 5 依赖。进入 `backend/` 后执行：

```bash
composer install
php -S 127.0.0.1:8888 -t public public/router.php
```

如果使用 Docker，先复制根目录的 `.env.example` 为 `.env`，再执行：

```bash
docker compose up --build
```

注意两点：

- 后端容器固定使用 PHP 7.4（ThinkPHP 5.0 与 PHP 8 不兼容，不要升级基础镜像）。
- 如果本机无法直连 Docker Hub，可以先通过镜像源拉取并打标签：

```bash
docker pull docker.m.daocloud.io/library/composer:2.7
docker pull docker.m.daocloud.io/library/php:7.4-apache
docker pull docker.m.daocloud.io/library/mysql:8.4
docker tag docker.m.daocloud.io/library/composer:2.7 composer:2.7
docker tag docker.m.daocloud.io/library/php:7.4-apache php:7.4-apache
docker tag docker.m.daocloud.io/library/mysql:8.4 mysql:8.4
```

后端健康检查：

```text
http://127.0.0.1:8888/api/health
```

## 验证

```bash
cd frontend
npm run lint
npm run build
```

后端的接口约定、目录职责和新增业务模块方式见 `docs/architecture.md`。

## 设计边界

当前版本提供的可运行底座与第一批业务模块：

- 统一的 API 响应结构：`{ code, msg, data }`
- 登录、当前用户、退出登录和 CSRF 入口
- 顶部三菜单：业务录入、数据查询（占位）、基本信息
- 商品信息：文件管理器式分类树 + 商品 CRUD（字段与第一版《商品信息表》一致）
- 前端受保护路由和基础布局
- Axios 请求拦截、会话失效处理和加载状态
- 后续业务域可以按 `api / store / views` 独立扩展

数据库结构在 `docs/sql/` 下按序号维护；门店、进销存、统计等模块按需求确认后再建。
