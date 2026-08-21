# 架构约定

## 分层

```text
浏览器
  -> frontend/src/router       路由与页面访问控制
  -> frontend/src/views        页面
  -> frontend/src/api          API 边界
  -> backend/public             Web 入口
  -> backend/application        ThinkPHP 控制器、业务和公共能力
  -> MySQL                      业务数据（按需求建立）
```

## 前端职责

- `src/api/`：只放请求函数和 API 契约，不在页面里拼接 URL。
- `src/store/`：放跨页面共享状态；业务域使用独立 namespaced module。
- `src/views/`：页面和页面级交互。
- `src/layouts/`：应用壳层，不承载具体业务规则。
- `src/router/`：公开路由、鉴权路由和页面标题。
- `src/utils/`：无业务含义的浏览器辅助函数。

新增业务域时，建议保持这个形状：

```text
src/api/inventory.js
src/store/modules/inventory.js
src/views/inventory/InventoryList.vue
src/views/inventory/InventoryDetail.vue
```

## 业务模块

顶部菜单与第一版 ERP 对齐，只保留三组：

- 业务录入（`/entry`）：占位，单据类型确认后开放。
- 数据查询（`/query`）：占位，报表口径确认后开放。
- 基本信息（`/basic/product`）：商品信息。

商品信息页是文件管理器式的三层结构：

- 左侧 `myl_product_category` 分类树（文件夹层级，树顶部「全部商品」显示所有商品）；
- 表格先渲染当前分类的子分类文件夹行（点击进入），再渲染该分类下的商品；
- 顶部面包屑显示分类路径（全部商品 \ 商品 \ 美怡乐 \ 1元产品）；
- 商品通过编辑弹窗里的「所属分类」归类。

数据库结构变更统一放 `docs/sql/`，按序号执行；导入必须带
`--default-character-set=utf8mb4`。

## 后端职责

- `application/index/controller/`：HTTP 控制器，只处理输入、调用业务并返回响应。
- `application/index/business/`：跨模型的业务编排。
- `application/index/model/`：数据访问和模型规则。
- `application/common/`：响应格式、请求安全和跨模块公共能力。
- `application/route.php`：显式路由清单。
- `public/`：唯一 Web 根目录，框架源码和配置不直接暴露。

## API 响应

所有 JSON API 使用统一外层：

```json
{
  "code": 10001,
  "msg": "ok",
  "data": {}
}
```

约定：

- `10001`：成功。
- `4000`：请求参数或业务输入错误。
- `5001`：未登录、会话失效或无权限。
- `5000`：服务端错误。

后续如果需要分页，放在 `data` 内部，例如：

```json
{
  "code": 10001,
  "msg": "ok",
  "data": {
    "items": [],
    "page": 1,
    "pageSize": 20,
    "total": 0
  }
}
```

## 安全边界

- 变更请求使用 `X-CSRF-Token`。
- 会话使用 HttpOnly Cookie；如果未来切换为 Token，只在 `frontend/src/api/client.js` 和登录模块内处理。
- 生产环境不要开启演示登录。
- 数据库凭据只放在本地 `.env` 或 Docker secrets，不提交到 Git。
