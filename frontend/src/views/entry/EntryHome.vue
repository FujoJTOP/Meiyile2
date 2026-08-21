<template>
  <section class="module-pending-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BUSINESS ENTRY</span>
        <h1>业务录入</h1>
        <p>
          进货、销售、库存等单据录入功能将在需求确认后接入，当前模块尚未开放。
        </p>
      </div>
      <el-tag type="info" effect="plain">待开发</el-tag>
    </div>

    <el-card shadow="never" class="pending-card">
      <div class="pending-icon">
        <i class="el-icon-edit-outline"></i>
      </div>
      <h2>功能规划中</h2>
      <p>业务录入的具体单据类型和填写规则确定后，将在这里逐一开放。</p>
    </el-card>
  </section>
</template>

<script>
export default {
  name: "EntryHome",
};
</script>
