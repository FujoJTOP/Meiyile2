<template>
  <section class="product-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BASIC INFO</span>
        <h1>商品信息</h1>
        <p>维护商品档案与价格体系，字段与第一版《商品信息表》保持一致。</p>
      </div>
      <el-button type="primary" icon="el-icon-plus" @click="openCreate">
        新增商品
      </el-button>
    </div>

    <div class="product-workspace">
      <el-card
        shadow="never"
        class="category-panel"
        :body-style="{ padding: 0 }"
      >
        <div class="category-panel-header">
          <strong>商品分类</strong>
          <div class="category-actions">
            <el-button
              type="text"
              size="mini"
              icon="el-icon-folder-add"
              title="在当前分类下新增子分类"
              @click="openCategoryCreate"
            ></el-button>
            <el-button
              type="text"
              size="mini"
              icon="el-icon-edit"
              title="重命名当前分类"
              :disabled="selectedCategoryId <= 0"
              @click="openCategoryEdit"
            ></el-button>
            <el-button
              type="text"
              size="mini"
              icon="el-icon-delete"
              title="删除当前分类"
              :disabled="selectedCategoryId <= 0"
              class="danger-link"
              @click="handleCategoryDelete"
            ></el-button>
          </div>
        </div>
        <el-tree
          ref="categoryTree"
          :data="treeData"
          node-key="id"
          :props="treeProps"
          highlight-current
          default-expand-all
          :expand-on-click-node="false"
          @node-click="handleCategoryClick"
        >
          <span slot-scope="{ data }" class="category-tree-node">
            <i :class="data.id === 0 ? 'el-icon-menu' : 'el-icon-folder'"></i>
            <span>{{ data.name }}</span>
          </span>
        </el-tree>
      </el-card>

      <div class="product-main">
        <el-card shadow="never" class="filter-card">
          <el-form inline @submit.native.prevent="handleSearch">
            <el-form-item label="分类路径">
              <el-breadcrumb
                separator-class="el-icon-arrow-right"
                class="category-path"
              >
                <el-breadcrumb-item v-for="node in categoryPath" :key="node.id">
                  <a @click.prevent="handleCategoryClick({ id: node.id })">
                    {{ node.name }}
                  </a>
                </el-breadcrumb-item>
              </el-breadcrumb>
            </el-form-item>
            <el-form-item label="关键词">
              <el-input
                v-model="filters.keyword"
                placeholder="商品编号 / 全名 / 条码"
                clearable
                prefix-icon="el-icon-search"
                style="width: 220px"
                @clear="handleSearch"
                @keyup.enter.native="handleSearch"
              ></el-input>
            </el-form-item>
            <el-form-item label="状态">
              <el-select
                v-model="filters.status"
                style="width: 110px"
                @change="handleSearch"
              >
                <el-option label="全部" value=""></el-option>
                <el-option label="在用" value="active"></el-option>
                <el-option label="停用" value="停用"></el-option>
              </el-select>
            </el-form-item>
            <el-form-item>
              <el-button type="primary" @click="handleSearch">查询</el-button>
              <el-button @click="resetFilters">重置</el-button>
            </el-form-item>
          </el-form>
        </el-card>

        <el-card shadow="never" class="table-card">
          <el-table v-loading="loading" :data="tableRows" stripe>
            <el-table-column
              label="行号"
              width="64"
              align="center"
              fixed="left"
            >
              <template slot-scope="scope">
                {{
                  scope.row.__type === "folder" ? "" : rowIndex(scope.$index)
                }}
              </template>
            </el-table-column>
            <el-table-column label="商品编号" width="100" fixed="left">
              <template slot-scope="scope">
                <span v-if="scope.row.__type === 'folder'" class="folder-row">
                  <i class="el-icon-folder"></i>
                </span>
                <span v-else>{{ scope.row.code }}</span>
              </template>
            </el-table-column>
            <el-table-column label="商品全名" min-width="220" fixed="left">
              <template slot-scope="scope">
                <a
                  v-if="scope.row.__type === 'folder'"
                  class="folder-row folder-name"
                  @click.prevent="handleCategoryClick(scope.row)"
                >
                  {{ scope.row.name }}
                </a>
                <span v-else>{{ scope.row.full_name }}</span>
              </template>
            </el-table-column>
            <el-table-column
              v-for="col in priceColumns"
              :key="col.key"
              :label="col.label"
              :width="col.width"
              :align="col.align"
            >
              <template slot-scope="scope">
                {{
                  scope.row.__type === "folder"
                    ? ""
                    : formatNumber(scope.row[col.key])
                }}
              </template>
            </el-table-column>
            <el-table-column label="辅助单位" width="110">
              <template slot-scope="scope">
                {{ scope.row.__type === "folder" ? "" : scope.row.aux_unit }}
              </template>
            </el-table-column>
            <el-table-column label="基本条码" width="140">
              <template slot-scope="scope">
                {{ scope.row.__type === "folder" ? "" : scope.row.barcode }}
              </template>
            </el-table-column>
            <el-table-column label="状态" width="80" align="center">
              <template slot-scope="scope">
                <el-tag
                  v-if="scope.row.__type !== 'folder'"
                  :type="scope.row.status === '停用' ? 'danger' : 'success'"
                  size="small"
                  effect="plain"
                >
                  {{ scope.row.status === "停用" ? "停用" : "在用" }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column
              v-for="col in trailingColumns"
              :key="col.key"
              :label="col.label"
              :width="col.width"
              :align="col.align || 'left'"
            >
              <template slot-scope="scope">
                <template v-if="scope.row.__type !== 'folder'">
                  <span v-if="col.type === 'flag'">
                    {{ scope.row[col.key] ? col.truthy : col.falsy }}
                  </span>
                  <span v-else>{{ scope.row[col.key] }}</span>
                </template>
              </template>
            </el-table-column>
            <el-table-column label="操作" width="130" fixed="right">
              <template slot-scope="scope">
                <template v-if="scope.row.__type === 'folder'">
                  <el-button
                    type="text"
                    size="small"
                    @click="handleCategoryClick(scope.row)"
                  >
                    打开
                  </el-button>
                </template>
                <template v-else>
                  <el-button
                    type="text"
                    size="small"
                    @click="openEdit(scope.row)"
                  >
                    编辑
                  </el-button>
                  <el-button
                    type="text"
                    size="small"
                    class="danger-link"
                    @click="handleDelete(scope.row)"
                  >
                    删除
                  </el-button>
                </template>
              </template>
            </el-table-column>
          </el-table>

          <div class="table-footer">
            <span class="table-total">共 {{ total }} 条商品</span>
            <el-pagination
              background
              layout="prev, pager, next, sizes, total"
              :current-page.sync="page"
              :page-size.sync="pageSize"
              :page-sizes="[20, 50, 100]"
              :total="total"
              @current-change="fetchList"
              @size-change="handleSizeChange"
            >
            </el-pagination>
          </div>
        </el-card>
      </div>
    </div>

    <el-dialog
      :title="editingId ? '编辑商品' : '新增商品'"
      :visible.sync="dialogVisible"
      width="860px"
      top="4vh"
      :close-on-click-modal="false"
      @closed="resetForm"
    >
      <el-form
        ref="productForm"
        :model="form"
        :rules="rules"
        label-position="top"
      >
        <div class="form-section-title">基本信息</div>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="商品编号" prop="code">
              <el-input
                v-model.trim="form.code"
                placeholder="如 M3001"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="16">
            <el-form-item label="商品全名" prop="full_name">
              <el-input
                v-model.trim="form.full_name"
                placeholder="如 美怡乐75g榴莲冰淇淋"
              ></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="12">
            <el-form-item label="所属分类">
              <el-select
                v-model="form.category_id"
                filterable
                class="full-width"
              >
                <el-option label="未分类" :value="0"></el-option>
                <el-option
                  v-for="option in categoryOptions"
                  :key="option.id"
                  :label="option.label"
                  :value="option.id"
                ></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="单位关系">
              <el-input v-model.trim="form.unit_relation"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="辅助单位">
              <el-input
                v-model.trim="form.aux_unit"
                placeholder="如 1件=20支"
              ></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="6">
            <el-form-item label="基本条码">
              <el-input v-model.trim="form.barcode"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="状态">
              <el-select v-model="form.status" class="full-width">
                <el-option label="在用" value=""></el-option>
                <el-option label="停用" value="停用"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="计价方式">
              <el-input v-model.trim="form.pricing_mode"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="商品属性">
              <el-input v-model.trim="form.product_attr"></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="有无图片">
              <el-switch
                v-model="form.has_image"
                :active-value="1"
                :inactive-value="0"
              ></el-switch>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="批次管理">
              <el-switch
                v-model="form.batch_manage"
                :active-value="1"
                :inactive-value="0"
              ></el-switch>
            </el-form-item>
          </el-col>
        </el-row>

        <div class="form-section-title">价格信息</div>
        <el-row :gutter="16">
          <el-col v-for="field in priceFields" :key="field.key" :span="8">
            <el-form-item :label="field.label">
              <el-input v-model.trim="form[field.key]"></el-input>
            </el-form-item>
          </el-col>
        </el-row>

        <div v-if="editingId" class="form-section-title">档案记录</div>
        <el-row v-if="editingId" :gutter="16">
          <el-col :span="6">创建人：{{ form.created_by || "—" }}</el-col>
          <el-col :span="6">创建时间：{{ form.created_at || "—" }}</el-col>
          <el-col :span="6">修改人：{{ form.updated_by || "—" }}</el-col>
          <el-col :span="6">最后修改时间：{{ form.updated_at || "—" }}</el-col>
        </el-row>
      </el-form>

      <div slot="footer">
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="handleSave">
          保存
        </el-button>
      </div>
    </el-dialog>

    <el-dialog
      :title="categoryForm.id ? '修改分类' : '新增分类'"
      :visible.sync="categoryDialogVisible"
      width="460px"
      :close-on-click-modal="false"
    >
      <el-form
        ref="categoryForm"
        :model="categoryForm"
        :rules="categoryRules"
        label-position="top"
      >
        <el-form-item label="父分类">
          <el-input :value="categoryParentLabel" disabled></el-input>
        </el-form-item>
        <el-form-item label="分类编号">
          <el-input
            v-model.trim="categoryForm.code"
            placeholder="如 A01（可留空）"
          ></el-input>
        </el-form-item>
        <el-form-item label="分类名称" prop="name">
          <el-input
            v-model.trim="categoryForm.name"
            placeholder="如 1元产品"
          ></el-input>
        </el-form-item>
      </el-form>
      <div slot="footer">
        <el-button @click="categoryDialogVisible = false">取消</el-button>
        <el-button
          type="primary"
          :loading="categorySaving"
          @click="handleCategorySave"
        >
          保存
        </el-button>
      </div>
    </el-dialog>
  </section>
</template>

<script>
import {
  createProduct,
  deleteProduct,
  fetchProducts,
  updateProduct,
} from "../../api/product";
import {
  createProductCategory,
  deleteProductCategory,
  fetchProductCategories,
  updateProductCategory,
} from "../../api/productCategory";

const priceFields = [
  { key: "retail_price", label: "零售价" },
  { key: "transfer_price", label: "调拨价" },
  { key: "counter_price", label: "上柜价" },
  { key: "member_price", label: "会员价" },
  { key: "delivery_price", label: "配送价" },
  { key: "reference_cost", label: "参考成本" },
  { key: "recent_cost", label: "最近折后进价" },
  { key: "min_price", label: "最低售价" },
  { key: "factory_price_xd", label: "出厂价（雪帝）" },
  { key: "second_station_price_xd", label: "二级站价（雪帝）" },
  { key: "factory_price", label: "出厂价" },
  { key: "fresh_price", label: "鲜果价" },
];

const ALL_PRODUCTS = 0;

function emptyProduct() {
  const product = {
    code: "",
    full_name: "",
    category_id: ALL_PRODUCTS,
    unit_relation: 1,
    aux_unit: "",
    barcode: "",
    status: "",
    pricing_mode: "普通",
    product_attr: "库存商品",
    has_image: 0,
    batch_manage: 0,
    created_by: "",
    created_at: "",
    updated_by: "",
    updated_at: "",
  };
  priceFields.forEach((field) => {
    product[field.key] = 0;
  });
  return product;
}

export default {
  name: "ProductList",
  data() {
    return {
      priceFields,
      priceColumns: [
        { key: "unit_relation", label: "单位关系", width: 90, align: "center" },
      ].concat(
        priceFields.map((field) => ({
          key: field.key,
          label: field.label,
          width: Math.max(95, field.label.length * 14 + 28),
          align: "right",
        }))
      ),
      trailingColumns: [
        {
          key: "has_image",
          label: "有无图片",
          type: "flag",
          truthy: "有",
          falsy: "无",
          width: 80,
          align: "center",
        },
        { key: "pricing_mode", label: "计价方式", type: "text", width: 90 },
        { key: "product_attr", label: "商品属性", type: "text", width: 100 },
        {
          key: "batch_manage",
          label: "批次管理",
          type: "flag",
          truthy: "是",
          falsy: "否",
          width: 80,
          align: "center",
        },
        { key: "created_by", label: "创建人", type: "text", width: 90 },
        { key: "created_at", label: "创建时间", type: "text", width: 150 },
        { key: "updated_by", label: "修改人", type: "text", width: 90 },
        { key: "updated_at", label: "最后修改时间", type: "text", width: 150 },
      ],
      filters: {
        keyword: "",
        status: "",
      },
      categories: [],
      selectedCategoryId: ALL_PRODUCTS,
      items: [],
      page: 1,
      pageSize: 20,
      total: 0,
      loading: false,
      dialogVisible: false,
      saving: false,
      editingId: null,
      form: emptyProduct(),
      rules: {
        code: [{ required: true, message: "请输入商品编号", trigger: "blur" }],
        full_name: [
          { required: true, message: "请输入商品全名", trigger: "blur" },
        ],
      },
      categoryDialogVisible: false,
      categorySaving: false,
      categoryForm: {
        id: null,
        parent_id: ALL_PRODUCTS,
        code: "",
        name: "",
      },
      categoryRules: {
        name: [{ required: true, message: "请输入分类名称", trigger: "blur" }],
      },
      treeProps: {
        children: "children",
        label: "name",
      },
    };
  },
  computed: {
    categoryMap() {
      const map = {};
      this.categories.forEach((category) => {
        map[category.id] = category;
      });
      return map;
    },
    treeData() {
      const build = (parentId) =>
        this.categories
          .filter((category) => category.parent_id === parentId)
          .map((category) => ({
            id: category.id,
            name: category.name,
            children: build(category.id),
          }));
      return [
        {
          id: ALL_PRODUCTS,
          name: "全部商品",
          children: build(ALL_PRODUCTS),
        },
      ];
    },
    categoryPath() {
      const path = [{ id: ALL_PRODUCTS, name: "全部商品" }];
      let cursor = this.categoryMap[this.selectedCategoryId];
      const chain = [];
      while (cursor) {
        chain.unshift({ id: cursor.id, name: cursor.name });
        cursor = this.categoryMap[cursor.parent_id];
      }
      return path.concat(chain);
    },
    selectedChildren() {
      return this.categories
        .filter((category) => category.parent_id === this.selectedCategoryId)
        .map((category) => ({
          __type: "folder",
          id: category.id,
          code: category.code,
          name: category.name,
        }));
    },
    tableRows() {
      return this.selectedChildren.concat(this.items);
    },
    categoryOptions() {
      return this.categories.map((category) => ({
        id: category.id,
        label: this.categoryPathLabel(category),
      }));
    },
    categoryParentLabel() {
      if (this.categoryForm.parent_id === ALL_PRODUCTS) {
        return "全部商品（顶层）";
      }
      const parent = this.categoryMap[this.categoryForm.parent_id];
      return parent ? this.categoryPathLabel(parent) : "—";
    },
  },
  created() {
    this.fetchCategories();
    this.fetchList();
  },
  methods: {
    async fetchCategories() {
      try {
        const data = await fetchProductCategories({
          showLoading: false,
          skipAuthRedirect: true,
        });
        this.categories = data || [];
      } catch (error) {
        this.$message.error(error.message || "获取商品分类失败");
      }
    },
    async fetchList() {
      this.loading = true;
      try {
        const params = {
          page: this.page,
          pageSize: this.pageSize,
        };
        if (this.filters.keyword) {
          params.keyword = this.filters.keyword;
        }
        if (this.filters.status) {
          params.status = this.filters.status;
        }
        if (this.selectedCategoryId > 0) {
          params.categoryId = this.selectedCategoryId;
        }
        const data = await fetchProducts(params);
        this.items = data.items || [];
        this.total = data.total || 0;
      } catch (error) {
        this.$message.error(error.message || "获取商品列表失败");
      } finally {
        this.loading = false;
      }
    },
    handleSearch() {
      this.page = 1;
      this.fetchList();
    },
    resetFilters() {
      this.filters.keyword = "";
      this.filters.status = "";
      this.handleSearch();
    },
    handleSizeChange() {
      this.page = 1;
      this.fetchList();
    },
    rowIndex(tableIndex) {
      const folderCount = this.selectedChildren.length;
      return tableIndex - folderCount + 1 + (this.page - 1) * this.pageSize;
    },
    formatNumber(value) {
      if (value === null || value === undefined || value === "") {
        return "—";
      }
      return String(Number(value));
    },
    categoryPathLabel(category) {
      const names = [];
      let cursor = category;
      while (cursor) {
        names.unshift(cursor.name);
        cursor = this.categoryMap[cursor.parent_id];
      }
      return names.join(" \\ ");
    },
    handleCategoryClick(node) {
      this.selectCategory(node.id);
    },
    selectCategory(categoryId) {
      this.selectedCategoryId = categoryId;
      if (this.$refs.categoryTree) {
        this.$refs.categoryTree.setCurrentKey(categoryId);
      }
      this.page = 1;
      this.fetchList();
    },
    openCreate() {
      this.editingId = null;
      this.form = emptyProduct();
      if (this.selectedCategoryId > 0) {
        this.form.category_id = this.selectedCategoryId;
      }
      this.dialogVisible = true;
    },
    openEdit(row) {
      this.editingId = row.id;
      const form = emptyProduct();
      Object.keys(form).forEach((key) => {
        if (row[key] === null || row[key] === undefined) {
          return;
        }
        form[key] = row[key];
      });
      this.form = form;
      this.dialogVisible = true;
    },
    resetForm() {
      this.editingId = null;
      this.form = emptyProduct();
      if (this.$refs.productForm) {
        this.$refs.productForm.clearValidate();
      }
    },
    async handleSave() {
      const valid = await this.$refs.productForm.validate().catch(() => false);
      if (!valid) {
        return;
      }

      this.saving = true;
      try {
        if (this.editingId) {
          await updateProduct(this.editingId, this.form);
          this.$message.success("已保存修改");
        } else {
          await createProduct(this.form);
          this.$message.success("已新增商品");
        }
        this.dialogVisible = false;
        this.fetchList();
      } catch (error) {
        this.$message.error(error.message || "保存失败");
      } finally {
        this.saving = false;
      }
    },
    async handleDelete(row) {
      const confirmed = await this.$confirm(
        `确定删除商品「${row.full_name}」吗？`,
        "删除确认",
        { type: "warning" }
      ).catch(() => false);
      if (!confirmed) {
        return;
      }

      try {
        await deleteProduct(row.id);
        this.$message.success("已删除商品");
        if (this.items.length === 1 && this.page > 1) {
          this.page -= 1;
        }
        this.fetchList();
      } catch (error) {
        this.$message.error(error.message || "删除失败");
      }
    },
    openCategoryCreate() {
      this.categoryForm = {
        id: null,
        parent_id: this.selectedCategoryId,
        code: "",
        name: "",
      };
      this.categoryDialogVisible = true;
    },
    openCategoryEdit() {
      const current = this.categoryMap[this.selectedCategoryId];
      if (!current) {
        return;
      }
      this.categoryForm = {
        id: current.id,
        parent_id: current.parent_id,
        code: current.code,
        name: current.name,
      };
      this.categoryDialogVisible = true;
    },
    async handleCategorySave() {
      const valid = await this.$refs.categoryForm.validate().catch(() => false);
      if (!valid) {
        return;
      }

      this.categorySaving = true;
      try {
        if (this.categoryForm.id) {
          await updateProductCategory(this.categoryForm.id, {
            name: this.categoryForm.name,
            code: this.categoryForm.code,
            parent_id: this.categoryForm.parent_id,
          });
          this.$message.success("已保存分类修改");
        } else {
          await createProductCategory({
            name: this.categoryForm.name,
            code: this.categoryForm.code,
            parent_id: this.categoryForm.parent_id,
          });
          this.$message.success("已新增分类");
        }
        this.categoryDialogVisible = false;
        await this.fetchCategories();
        if (this.categoryForm.id) {
          this.selectCategory(this.categoryForm.id);
        }
      } catch (error) {
        this.$message.error(error.message || "保存分类失败");
      } finally {
        this.categorySaving = false;
      }
    },
    async handleCategoryDelete() {
      const current = this.categoryMap[this.selectedCategoryId];
      if (!current) {
        return;
      }
      const confirmed = await this.$confirm(
        `确定删除分类「${current.name}」吗？须先清空其子分类和商品。`,
        "删除确认",
        { type: "warning" }
      ).catch(() => false);
      if (!confirmed) {
        return;
      }

      try {
        await deleteProductCategory(current.id);
        this.$message.success("已删除分类");
        await this.fetchCategories();
        this.selectCategory(current.parent_id);
      } catch (error) {
        this.$message.error(error.message || "删除分类失败");
      }
    },
  },
};
</script>
