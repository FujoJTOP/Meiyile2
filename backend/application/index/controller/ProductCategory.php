<?php

namespace app\index\controller;

use app\common\ApiResponse;
use think\Db;

/**
 * 商品分类（基本信息 -> 商品信息 左侧的文件管理器式目录树）。
 */
class ProductCategory extends ApiController
{
    /**
     * GET /api/product-categories 返回平铺的分类列表，前端组装树。
     *
     * @return mixed
     */
    public function index()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        $rows = Db::name('product_category')
            ->field('id, parent_id, code, name, sort')
            ->order('sort', 'asc')
            ->order('id', 'asc')
            ->select();

        return $this->ok($rows);
    }

    /**
     * POST /api/product-categories 新增分类。
     *
     * @return mixed
     */
    public function save()
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $parentId = (int)$this->input('parent_id', 0);
        $code = trim((string)$this->input('code', ''));
        $name = trim((string)$this->input('name', ''));
        $sort = (int)$this->input('sort', 0);

        if ($name === '') {
            return $this->failure('请输入分类名称', 4001);
        }
        if (mb_strlen($name) > 64 || mb_strlen($code) > 32) {
            return $this->failure('分类名称或编号过长', 4001);
        }

        if ($parentId > 0) {
            $parent = Db::name('product_category')->where('id', $parentId)->find();
            if ($parent === null) {
                return $this->failure('父分类不存在', 4004);
            }
        }

        $now = date('Y-m-d H:i:s');
        $id = Db::name('product_category')->insertGetId(array(
            'parent_id' => $parentId,
            'code' => $code,
            'name' => $name,
            'sort' => $sort,
            'created_by' => $this->currentAdminName(),
            'created_at' => $now,
            'updated_by' => '',
            'updated_at' => null,
        ));

        $item = Db::name('product_category')
            ->field('id, parent_id, code, name, sort')
            ->where('id', $id)
            ->find();

        return $this->ok($item, '已新增分类');
    }

    /**
     * PUT /api/product-categories/:id 修改分类（重命名/换父级/排序）。
     *
     * @param int $id
     * @return mixed
     */
    public function update($id = 0)
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $id = (int)$id;
        $item = Db::name('product_category')->where('id', $id)->find();
        if ($item === null) {
            return $this->failure('分类不存在', 4004);
        }

        $name = trim((string)$this->input('name', $item['name']));
        $code = trim((string)$this->input('code', $item['code']));
        $sort = (int)$this->input('sort', $item['sort']);
        $parentId = (int)$this->input('parent_id', $item['parent_id']);

        if ($name === '') {
            return $this->failure('请输入分类名称', 4001);
        }
        if ($parentId === $id) {
            return $this->failure('分类不能作为自己的父级', 4001);
        }
        if ($parentId > 0) {
            $parent = Db::name('product_category')->where('id', $parentId)->find();
            if ($parent === null) {
                return $this->failure('父分类不存在', 4004);
            }
            // 不允许把自己移动到自己的子孙分类下
            $cursor = $parent;
            while ($cursor !== null && (int)$cursor['parent_id'] > 0) {
                if ((int)$cursor['parent_id'] === $id) {
                    return $this->failure('不能移动到自己的子分类下', 4001);
                }
                $cursor = Db::name('product_category')
                    ->where('id', (int)$cursor['parent_id'])
                    ->find();
            }
        }

        Db::name('product_category')->where('id', $id)->update(array(
            'parent_id' => $parentId,
            'code' => $code,
            'name' => $name,
            'sort' => $sort,
            'updated_by' => $this->currentAdminName(),
            'updated_at' => date('Y-m-d H:i:s'),
        ));

        $item = Db::name('product_category')
            ->field('id, parent_id, code, name, sort')
            ->where('id', $id)
            ->find();

        return $this->ok($item, '已保存修改');
    }

    /**
     * DELETE /api/product-categories/:id 删除分类（须无子分类且无商品）。
     *
     * @param int $id
     * @return mixed
     */
    public function delete($id = 0)
    {
        $guard = $this->guardMutation();
        if ($guard !== null) {
            return $guard;
        }

        $id = (int)$id;
        $item = Db::name('product_category')->where('id', $id)->find();
        if ($item === null) {
            return $this->failure('分类不存在', 4004);
        }

        $childCount = Db::name('product_category')->where('parent_id', $id)->count();
        if ($childCount > 0) {
            return $this->failure('请先删除或移走该分类下的子分类', 4001);
        }

        $productCount = Db::name('product')->where('category_id', $id)->count();
        if ($productCount > 0) {
            return $this->failure('该分类下还有商品，不能删除', 4001);
        }

        Db::name('product_category')->where('id', $id)->delete();

        return $this->ok(null, '已删除分类');
    }

    /**
     * Shared login + same-origin + CSRF guard for mutation endpoints.
     *
     * @return mixed|null
     */
    private function guardMutation()
    {
        $authError = $this->authFailure();
        if ($authError !== null) {
            return $authError;
        }

        return $this->securityFailure();
    }
}
