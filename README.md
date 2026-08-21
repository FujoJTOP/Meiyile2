# 美怡乐管理平台 v2

基于第一版 ERP（`C:\Users\hooya\Documents\ChatGPT\66`）重建的后台管理系统，保留核心业务逻辑、字段和数据，去掉已废弃的单据模块。

## 快速导航

- **本地开发**：`docker compose up -d --build` → `http://127.0.0.1:8888/Index/`（默认账号密码 `demo/demo`）
- **生产环境**：[阿里云](https://139.224.136.238) → `https://139.224.136.238/app/`（首次访问需信任自签证书）
  - 登录账号：`Fujo` / `fujo2026`（`/opt/meiyile-new/.env` 中 `DEMO_USERNAME`/`DEMO_PASSWORD`）
  - 生产环境密码已更换，不要使用本 README 中的示例值

## 设计边界

当前版本提供的可运行底座与第一批业务模块：

- 统一的 API 响应结构：`{ code, msg, data }`
- 登录、当前用户、退出登录和 CSRF 入口
- 顶部三菜单：业务录入、数据查询（占位）、基本信息
- 商品信息：文件管理器式分类树 + 商品 CRUD（字段与第一版《商品信息表》一致，27 个字段）
- 前端受保护路由和基础布局
- Axios 请求拦截、会话失效处理和加载状态
- 后续业务域可以按 `api / store / views` 独立扩展

数据库结构在 `docs/sql/` 下按序号维护；门店、进销存、统计等模块按需求确认后再建。

## API 端点

所有需要写操作的接口都要求 **登录 + 同源 + CSRF Token**（读操作只需登录）。
前端通过 Vue CLI 代理走 `/api/...`，也可直接调用后端原始路径（去掉 `/api` 前缀）。

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/health` | 健康检查 |
| POST | `/api/login` | 登录 |
| GET | `/api/getCsrfToken` | 获取 CSRF Token |
| GET | `/api/products` | 商品列表（支持分页、关键词、状态、`categoryId` 过滤） |
| POST | `/api/products` | 新增商品 |
| PUT | `/api/products/:id` | 修改商品 |
| DELETE | `/api/products/:id` | 删除商品 |
| GET | `/api/product-categories` | 商品分类平铺列表（前端组装树） |
| POST | `/api/product-categories` | 新增分类 |
| PUT | `/api/product-categories/:id` | 修改分类（名称/编号/父级/排序） |
| DELETE | `/api/product-categories/:id` | 删除分类（须无子分类且无商品） |

## 目录结构

```text
docker-compose.yml               本地开发编排（PHP 7.4 + MySQL 8.4）
docker-compose.prod.yml          生产编排（复用阿里云 TLS 证书卷）
backend/
  application/index/controller/
    Product.php                  商品 CRUD
    ProductCategory.php          分类 CRUD
    Session.php                  登录 / CSRF / 用户
  docs/sql/
    001_create_product.sql       商品表 + 93 条种子数据
    002_create_product_category.sql  分类表 + 价格段归类
frontend/
  src/views/basic/ProductList.vue   左侧分类树 + 右侧表格
  src/api/productCategory.js        分类 API 封装
  .env.production                  VUE_APP_PUBLIC_PATH=/app（生产基础路径）
```

## 环境变量

### 本地开发（`.env` / `.env.example`）

```bash
# 容器编排
COMPOSE_PROJECT_NAME=meiyile

# PHP 环境
APP_DEBUG=1
SESSION_SECURE=0

# MySQL
MYSQL_ROOT_PASSWORD=change-root-password
MYSQL_DATABASE=meiyile
MYSQL_USER=meiyile
MYSQL_PASSWORD=change-me

# 演示账号（开发环境允许，生产关闭）
ALLOW_DEMO_LOGIN=1
DEMO_USERNAME=demo
DEMO_PASSWORD=demo
```

### 生产环境（`.env.prod.example` / 服务器 `/opt/meiyile-new/.env`）

```bash
# MySQL 凭据（从 .env.prod.example 复制后修改）
MYSQL_ROOT_PASSWORD=<strong-random>
MYSQL_PASSWORD=<strong-random>

# 平台演示账号（生产建议改为真实账号体系）
DEMO_USERNAME=demo
DEMO_PASSWORD=<strong-random>
ALLOW_DEMO_LOGIN=1   # 生产建议设为 0，或替换为真实认证
```

> `.env` 文件已加入 `.gitignore`，不会被提交。生产凭据只存在于服务器 `/opt/meiyile-new/.env`。

## 数据库状态

- **数据库**：`meiyile`（MySQL 8.4）
- **商品表**：`myl_product`（93 条种子数据，完整 27 字段）
- **分类表**：`myl_product_category`（17 条，根节点"商品" + 品牌分类）
- **商品归类**：自动按零售价分入「1元产品 / 2至3.5元产品 / 4元及以上产品」
- **备份**：每日凌晨 03:00 执行 `mysqldump`，保留最近 14 份（`/opt/meiyile-new/backups/`）

## 部署步骤

### 本地开发

```bash
docker compose up -d --build
# 首次访问需信任自签名证书：https://127.0.0.1:8888/Index/
```

### 生产部署（阿里云 139.224.136.238）

```bash
# 1. 上传项目包到服务器
scp -r . root@139.224.136.238:/opt/meiyile-new

# 2. 生成 .env（服务器端）
cd /opt/meiyile-new
openssl rand -hex 16 > /tmp/r && cat .env.prod.example | sed "s/change-root-password/$(cat /tmp/r)/" | sed "s/change-me/$(cat /tmp/r)/" > .env
chmod 600 .env

# 3. 启动服务（复用旧项目的 TLS 证书卷 meiyile-tls）
docker compose -f docker-compose.prod.yml up -d --build

# 4. 验证
curl -sk https://127.0.0.1/api/health
curl -sk https://127.0.0.1/app/
```

## 安全加固

- MySQL 用户已限制为 `localhost` 连接（`meiyile@localhost`、`root@localhost`）
- 数据库端口仅绑定 `127.0.0.1:3306`，不对外暴露
- 容器资源限制：web 384MB/1核、db 768MB/1核
- Apache 安全头：CSP、HSTS、X-Frame-Options、Referrer-Policy 等均已配置
- ThinkPHP 攻击特征拦截规则已从旧项目迁移

## 维护

| 命令 | 说明 |
| --- | --- |
| `docker exec meiyile2-db mysqladmin ping` | 数据库健康检查 |
| `tail -f /var/log/apache2/meiyile-error.log` | 查看服务器错误日志 |
| `docker logs -f meiyile2-web` | 查看 Web 容器日志 |
| `crontab -l` | 查看定时任务 |
| `ls -lh /opt/meiyile-new/backups/` | 查看备份文件 |

