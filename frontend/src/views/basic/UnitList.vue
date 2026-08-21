<template>
  <section class="product-page">
    <div class="page-heading">
      <div>
        <span class="page-kicker">BASIC INFO</span>
        <h1>单位信息</h1>
        <p>
          维护客户/供应商档案。适用价格与商品信息的价格体系一一对应，销售时按单位取价。
        </p>
      </div>
      <el-button type="primary" icon="el-icon-plus" @click="openCreate">
        新增单位
      </el-button>
    </div>

    <div class="product-workspace">
      <el-card
        shadow="never"
        class="category-panel"
        :body-style="{ padding: 0 }"
      >
        <div class="category-panel-header">
          <strong>单位分类</strong>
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
                placeholder="单位编号 / 全名 / 简名 / 拼音码"
                clearable
                prefix-icon="el-icon-search"
                style="width: 240px"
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
            <el-table-column label="单位编号" width="110" fixed="left">
              <template slot-scope="scope">
                <span v-if="scope.row.__type === 'folder'" class="folder-row">
                  <i class="el-icon-folder"></i>
                </span>
                <span v-else>{{ scope.row.unit_no }}</span>
              </template>
            </el-table-column>
            <el-table-column label="单位全名" min-width="220" fixed="left">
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
            <el-table-column label="地区全名" width="140">
              <template slot-scope="scope">
                {{ scope.row.__type === "folder" ? "" : scope.row.region_name }}
              </template>
            </el-table-column>
            <el-table-column label="适用价格" width="120" align="center">
              <template slot-scope="scope">
                <el-tag
                  v-if="scope.row.__type !== 'folder'"
                  size="small"
                  effect="plain"
                  :type="priceTagType(scope.row.price_type)"
                >
                  {{ priceLabel(scope.row.price_type) }}
                </el-tag>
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
                <span v-if="scope.row.__type !== 'folder'">
                  {{ scope.row[col.key] || "—" }}
                </span>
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
            <span class="table-total">共 {{ total }} 条单位</span>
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
      :title="editingId ? '编辑单位' : '新增单位'"
      :visible.sync="dialogVisible"
      width="860px"
      top="4vh"
      :close-on-click-modal="false"
      @closed="resetForm"
    >
      <el-form ref="unitForm" :model="form" :rules="rules" label-position="top">
        <div class="form-section-title">主要信息</div>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="单位编号" prop="unit_no">
              <el-input
                v-model.trim="form.unit_no"
                placeholder="如 2021-C764"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="16">
            <el-form-item label="单位全名" prop="full_name">
              <el-input
                v-model.trim="form.full_name"
                placeholder="如 天凯乐冰淇淋--耒阳小资"
              ></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="单位简名">
              <el-input
                v-model.trim="form.short_name"
                placeholder="如 天凯乐冰"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="单位拼音码">
              <el-input
                v-model.trim="form.pinyin_code"
                placeholder="如 tklbql--lyxz"
              ></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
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
        </el-row>

        <div class="form-section-title">适用价格</div>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="适用价格" prop="price_type">
              <el-select v-model="form.price_type" class="full-width">
                <el-option label="无" value=""></el-option>
                <el-option
                  v-for="type in priceTypes"
                  :key="type.key"
                  :label="type.label"
                  :value="type.key"
                ></el-option>
              </el-select>
              <div class="form-help">
                取自商品信息的售价字段；销售单按此价格为该单位取商品价格。
              </div>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="状态">
              <el-select v-model="form.status" class="full-width">
                <el-option label="在用" value=""></el-option>
                <el-option label="停用" value="停用"></el-option>
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>

        <div class="form-section-title">联系信息</div>
        <el-row :gutter="16">
          <el-col :span="6">
            <el-form-item label="省">
              <el-input v-model.trim="form.province"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="市">
              <el-input v-model.trim="form.city"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="区">
              <el-input v-model.trim="form.district"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="地区全名">
              <el-input v-model.trim="form.region_name"></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="16">
            <el-form-item label="详细地址">
              <el-input v-model.trim="form.address"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="邮政编码">
              <el-input v-model.trim="form.zip_code"></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="单位电话">
              <el-input v-model.trim="form.phone"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="电子邮件">
              <el-input v-model.trim="form.email"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="默认经手人">
              <el-input v-model.trim="form.default_handler"></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="6">
            <el-form-item label="联系人一">
              <el-input v-model.trim="form.contact1"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="手机一">
              <el-input v-model.trim="form.mobile1"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="联系人二">
              <el-input v-model.trim="form.contact2"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="手机二">
              <el-input v-model.trim="form.mobile2"></el-input>
            </el-form-item>
          </el-col>
        </el-row>

        <div class="form-section-title">结算信息</div>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="开户银行">
              <el-input v-model.trim="form.bank_name"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="银行账号">
              <el-input v-model.trim="form.bank_account"></el-input>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="税号">
              <el-input v-model.trim="form.tax_no"></el-input>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="16">
          <el-col :span="8">
            <el-form-item label="换货期限(天)">
              <el-input-number
                v-model="form.exchange_days"
                :min="0"
                :max="9999"
                class="full-width"
              ></el-input-number>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="换货比例(%)">
              <el-input-number
                v-model="form.exchange_ratio"
                :min="0"
                :max="100"
                :precision="2"
                class="full-width"
              ></el-input-number>
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="备注">
          <el-input
            v-model.trim="form.remark"
            type="textarea"
            :rows="2"
            maxlength="500"
          ></el-input>
        </el-form-item>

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
            placeholder="可留空"
          ></el-input>
        </el-form-item>
        <el-form-item label="分类名称" prop="name">
          <el-input
            v-model.trim="categoryForm.name"
            placeholder="如 三级批发"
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
  createUnit,
  deleteUnit,
  fetchPriceTypes,
  fetchUnits,
  updateUnit,
} from "../../api/unit";
import {
  createUnitCategory,
  deleteUnitCategory,
  fetchUnitCategories,
  updateUnitCategory,
} from "../../api/unitCategory";

const ALL_UNITS = 0;

function emptyUnit() {
  return {
    unit_no: "",
    full_name: "",
    short_name: "",
    pinyin_code: "",
    category_id: ALL_UNITS,
    price_type: "",
    status: "",
    province: "",
    city: "",
    district: "",
    address: "",
    phone: "",
    email: "",
    contact1: "",
    contact2: "",
    mobile1: "",
    mobile2: "",
    default_handler: "",
    zip_code: "",
    region_name: "",
    bank_name: "",
    bank_account: "",
    tax_no: "",
    exchange_days: 0,
    exchange_ratio: 100,
    remark: "",
    created_by: "",
    created_at: "",
    updated_by: "",
    updated_at: "",
  };
}

export default {
  name: "UnitList",
  data() {
    return {
      priceTypes: [],
      trailingColumns: [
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
      selectedCategoryId: ALL_UNITS,
      items: [],
      page: 1,
      pageSize: 20,
      total: 0,
      loading: false,
      dialogVisible: false,
      saving: false,
      editingId: null,
      form: emptyUnit(),
      rules: {
        unit_no: [
          { required: true, message: "请输入单位编号", trigger: "blur" },
        ],
        full_name: [
          { required: true, message: "请输入单位全名", trigger: "blur" },
        ],
      },
      categoryDialogVisible: false,
      categorySaving: false,
      categoryForm: {
        id: null,
        parent_id: ALL_UNITS,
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
          id: ALL_UNITS,
          name: "全部单位",
          children: build(ALL_UNITS),
        },
      ];
    },
    categoryPath() {
      const path = [{ id: ALL_UNITS, name: "全部单位" }];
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
      if (this.categoryForm.parent_id === ALL_UNITS) {
        return "全部单位（顶层）";
      }
      const parent = this.categoryMap[this.categoryForm.parent_id];
      return parent ? this.categoryPathLabel(parent) : "—";
    },
  },
  created() {
    this.fetchPriceTypes();
    this.fetchCategories();
    this.fetchList();
  },
  methods: {
    async fetchPriceTypes() {
      try {
        const data = await fetchPriceTypes({
          showLoading: false,
          skipAuthRedirect: true,
        });
        this.priceTypes = data || [];
      } catch (error) {
        this.$message.error(error.message || "获取适用价格类型失败");
      }
    },
    async fetchCategories() {
      try {
        const data = await fetchUnitCategories({
          showLoading: false,
          skipAuthRedirect: true,
        });
        this.categories = data || [];
      } catch (error) {
        this.$message.error(error.message || "获取单位分类失败");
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
        const data = await fetchUnits(params);
        this.items = data.items || [];
        this.total = data.total || 0;
      } catch (error) {
        this.$message.error(error.message || "获取单位列表失败");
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
    priceLabel(priceType) {
      if (!priceType) {
        return "无";
      }
      const found = this.priceTypes.find((type) => type.key === priceType);
      return found ? found.label : priceType;
    },
    priceTagType(priceType) {
      return priceType ? "primary" : "info";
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
      this.form = emptyUnit();
      if (this.selectedCategoryId > 0) {
        this.form.category_id = this.selectedCategoryId;
      }
      this.dialogVisible = true;
    },
    openEdit(row) {
      this.editingId = row.id;
      const form = emptyUnit();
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
      this.form = emptyUnit();
      if (this.$refs.unitForm) {
        this.$refs.unitForm.clearValidate();
      }
    },
    async handleSave() {
      const valid = await this.$refs.unitForm.validate().catch(() => false);
      if (!valid) {
        return;
      }

      this.saving = true;
      try {
        if (this.editingId) {
          await updateUnit(this.editingId, this.form);
          this.$message.success("已保存修改");
        } else {
          await createUnit(this.form);
          this.$message.success("已新增单位");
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
        `确定删除单位「${row.full_name}」吗？`,
        "删除确认",
        { type: "warning" }
      ).catch(() => false);
      if (!confirmed) {
        return;
      }

      try {
        await deleteUnit(row.id);
        this.$message.success("已删除单位");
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
          await updateUnitCategory(this.categoryForm.id, {
            name: this.categoryForm.name,
            code: this.categoryForm.code,
            parent_id: this.categoryForm.parent_id,
          });
          this.$message.success("已保存分类修改");
        } else {
          await createUnitCategory({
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
        `确定删除分类「${current.name}」吗？须先清空其子分类和单位。`,
        "删除确认",
        { type: "warning" }
      ).catch(() => false);
      if (!confirmed) {
        return;
      }

      try {
        await deleteUnitCategory(current.id);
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
