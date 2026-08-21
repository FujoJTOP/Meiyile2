<?php

namespace app\index\controller;

use think\Db;

/**
 * 更新公告（登录页展示）。只有发布新版本号时才写入新公告；
 * git 上传不触发公告。前端按已读版本号判断是否高亮 NEW。
 */
class Notice extends ApiController
{
    /**
     * GET /api/notice/latest 返回最新一条公告。
     *
     * @return mixed
     */
    public function latest()
    {
        $row = Db::name('notice')
            ->order('released_at', 'desc')
            ->order('id', 'desc')
            ->find();

        if ($row === null) {
            return $this->ok(null);
        }

        $items = array();
        $content = json_decode((string)$row['content'], true);
        if (is_array($content)) {
            $items = array_values($content);
        } elseif ($row['content'] !== '' && $row['content'] !== null) {
            $items = array($row['content']);
        }

        return $this->ok(
            array(
                'version' => $row['version'],
                'title' => $row['title'],
                'items' => $items,
                'released_at' => $row['released_at'],
            )
        );
    }

    /**
     * GET /api/notice/history 返回全部版本历史（新 -> 旧）。
     *
     * @return mixed
     */
    public function history()
    {
        $rows = Db::name('notice')
            ->order('released_at', 'desc')
            ->order('id', 'desc')
            ->select();

        $list = array();
        foreach ($rows as $row) {
            $items = array();
            $content = json_decode((string)$row['content'], true);
            if (is_array($content)) {
                $items = array_values($content);
            } elseif ($row['content'] !== '' && $row['content'] !== null) {
                $items = array($row['content']);
            }

            $list[] = array(
                'version' => $row['version'],
                'title' => $row['title'],
                'items' => $items,
                'released_at' => $row['released_at'],
            );
        }

        return $this->ok($list);
    }
}
