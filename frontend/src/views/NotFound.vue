<template>
  <main class="not-found-page">
    <div class="not-found-code">404</div>
    <h1>页面还没有接入</h1>
    <p>这个地址暂时没有对应的业务模块。</p>
    <el-button
      type="primary"
      icon="el-icon-back"
      @click="$router.push('/basic/product')"
    >
      返回商品信息
    </el-button>
  </main>
</template>

<script>
export default {
  name: "NotFoundView",
};
</script>
