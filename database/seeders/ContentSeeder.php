<?php

namespace Modules\Content\Database\Seeders;

use Illuminate\Database\Seeder;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;
use Modules\Content\Models\Category;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCategories();
        $this->seedPermissions();
        $this->seedMenus();
    }

    protected function seedCategories(): void
    {
        $categories = [
            ['name' => '公司新闻', 'slug' => 'company-news', 'sort' => 1],
            ['name' => '行业动态', 'slug' => 'industry-news', 'sort' => 2],
            ['name' => '技术分享', 'slug' => 'tech-share', 'sort' => 3],
            ['name' => '产品更新', 'slug' => 'product-update', 'sort' => 4],
        ];

        foreach ($categories as $category) {
            Category::firstOrCreate(
                ['slug' => $category['slug']],
                $category
            );
        }
    }

    protected function seedPermissions(): void
    {
        $guard = config('lartrix.guard', 'admin');

        $permissions = [
            // 文章管理
            ['name' => 'content.article', 'title' => '文章管理', 'module' => 'content', 'sort' => 1],
            ['name' => 'content.article.list', 'title' => '文章列表', 'module' => 'content', 'parent' => 'content.article', 'sort' => 1],
            ['name' => 'content.article.create', 'title' => '创建文章', 'module' => 'content', 'parent' => 'content.article', 'sort' => 2],
            ['name' => 'content.article.update', 'title' => '编辑文章', 'module' => 'content', 'parent' => 'content.article', 'sort' => 3],
            ['name' => 'content.article.delete', 'title' => '删除文章', 'module' => 'content', 'parent' => 'content.article', 'sort' => 4],
            ['name' => 'content.article.publish', 'title' => '发布文章', 'module' => 'content', 'parent' => 'content.article', 'sort' => 5],
            ['name' => 'content.article.audit', 'title' => '审核文章', 'module' => 'content', 'parent' => 'content.article', 'sort' => 6],

            // 分类管理
            ['name' => 'content.category', 'title' => '分类管理', 'module' => 'content', 'sort' => 2],
            ['name' => 'content.category.list', 'title' => '分类列表', 'module' => 'content', 'parent' => 'content.category', 'sort' => 1],
            ['name' => 'content.category.create', 'title' => '创建分类', 'module' => 'content', 'parent' => 'content.category', 'sort' => 2],
            ['name' => 'content.category.update', 'title' => '编辑分类', 'module' => 'content', 'parent' => 'content.category', 'sort' => 3],
            ['name' => 'content.category.delete', 'title' => '删除分类', 'module' => 'content', 'parent' => 'content.category', 'sort' => 4],

            // 标签管理
            ['name' => 'content.tag', 'title' => '标签管理', 'module' => 'content', 'sort' => 3],
            ['name' => 'content.tag.list', 'title' => '标签列表', 'module' => 'content', 'parent' => 'content.tag', 'sort' => 1],
            ['name' => 'content.tag.create', 'title' => '创建标签', 'module' => 'content', 'parent' => 'content.tag', 'sort' => 2],
            ['name' => 'content.tag.update', 'title' => '编辑标签', 'module' => 'content', 'parent' => 'content.tag', 'sort' => 3],
            ['name' => 'content.tag.delete', 'title' => '删除标签', 'module' => 'content', 'parent' => 'content.tag', 'sort' => 4],

            // 页面管理
            ['name' => 'content.page', 'title' => '页面管理', 'module' => 'content', 'sort' => 4],
            ['name' => 'content.page.list', 'title' => '页面列表', 'module' => 'content', 'parent' => 'content.page', 'sort' => 1],
            ['name' => 'content.page.create', 'title' => '创建页面', 'module' => 'content', 'parent' => 'content.page', 'sort' => 2],
            ['name' => 'content.page.update', 'title' => '编辑页面', 'module' => 'content', 'parent' => 'content.page', 'sort' => 3],
            ['name' => 'content.page.delete', 'title' => '删除页面', 'module' => 'content', 'parent' => 'content.page', 'sort' => 4],

            // 轮播图管理
            ['name' => 'content.banner', 'title' => '轮播图管理', 'module' => 'content', 'sort' => 5],
            ['name' => 'content.banner.list', 'title' => '轮播图列表', 'module' => 'content', 'parent' => 'content.banner', 'sort' => 1],
            ['name' => 'content.banner.create', 'title' => '创建轮播图', 'module' => 'content', 'parent' => 'content.banner', 'sort' => 2],
            ['name' => 'content.banner.update', 'title' => '编辑轮播图', 'module' => 'content', 'parent' => 'content.banner', 'sort' => 3],
            ['name' => 'content.banner.delete', 'title' => '删除轮播图', 'module' => 'content', 'parent' => 'content.banner', 'sort' => 4],

            // 友情链接管理
            ['name' => 'content.link', 'title' => '友情链接管理', 'module' => 'content', 'sort' => 6],
            ['name' => 'content.link.list', 'title' => '链接列表', 'module' => 'content', 'parent' => 'content.link', 'sort' => 1],
            ['name' => 'content.link.create', 'title' => '创建链接', 'module' => 'content', 'parent' => 'content.link', 'sort' => 2],
            ['name' => 'content.link.update', 'title' => '编辑链接', 'module' => 'content', 'parent' => 'content.link', 'sort' => 3],
            ['name' => 'content.link.delete', 'title' => '删除链接', 'module' => 'content', 'parent' => 'content.link', 'sort' => 4],

            // 广告管理
            ['name' => 'content.ad', 'title' => '广告管理', 'module' => 'content', 'sort' => 7],
            ['name' => 'content.ad.list', 'title' => '广告列表', 'module' => 'content', 'parent' => 'content.ad', 'sort' => 1],
            ['name' => 'content.ad.create', 'title' => '创建广告', 'module' => 'content', 'parent' => 'content.ad', 'sort' => 2],
            ['name' => 'content.ad.update', 'title' => '编辑广告', 'module' => 'content', 'parent' => 'content.ad', 'sort' => 3],
            ['name' => 'content.ad.delete', 'title' => '删除广告', 'module' => 'content', 'parent' => 'content.ad', 'sort' => 4],

            // 导航管理
            ['name' => 'content.nav', 'title' => '导航管理', 'module' => 'content', 'sort' => 8],
            ['name' => 'content.nav.list', 'title' => '导航列表', 'module' => 'content', 'parent' => 'content.nav', 'sort' => 1],
            ['name' => 'content.nav.create', 'title' => '创建导航', 'module' => 'content', 'parent' => 'content.nav', 'sort' => 2],
            ['name' => 'content.nav.update', 'title' => '编辑导航', 'module' => 'content', 'parent' => 'content.nav', 'sort' => 3],
            ['name' => 'content.nav.delete', 'title' => '删除导航', 'module' => 'content', 'parent' => 'content.nav', 'sort' => 4],
        ];

        $parentIds = [];

        foreach ($permissions as $permission) {
            $parentName = $permission['parent'] ?? null;
            unset($permission['parent']);

            $permission['guard_name'] = $guard;
            if ($parentName && isset($parentIds[$parentName])) {
                $permission['parent_id'] = $parentIds[$parentName];
            }

            $created = Permission::firstOrCreate(
                ['name' => $permission['name'], 'guard_name' => $guard],
                $permission
            );

            $parentIds[$permission['name']] = $created->id;
        }
    }

    protected function seedMenus(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $apiPrefix = '/' . ltrim(config('lartrix.api_prefix', 'api/admin'), '/');

        // Content 父菜单
        $contentMenu = Menu::firstOrCreate(
            ['name' => 'content', 'guard_name' => $guard],
            [
                'guard_name' => $guard,
                'parent_id' => null,
                'name' => 'content',
                'path' => '/content',
                'redirect' => '/content/article',
                'title' => '内容管理',
                'icon' => 'mdi:file-document-multiple',
                'order' => 30,
                'component' => null,
                'permissions' => null,
                'keep_alive' => true,
                'use_json_renderer' => false,
                'schema_source' => null,
            ]
        );

        $menus = [
            ['name' => 'content.article', 'path' => '/content/article', 'title' => '文章管理', 'icon' => 'mdi:file-document', 'order' => 1, 'schema_source' => $apiPrefix . '/content/schema/article'],
            ['name' => 'content.category', 'path' => '/content/category', 'title' => '分类管理', 'icon' => 'mdi:folder', 'order' => 2, 'schema_source' => $apiPrefix . '/content/schema/category'],
            ['name' => 'content.tag', 'path' => '/content/tag', 'title' => '标签管理', 'icon' => 'mdi:tag-multiple', 'order' => 3, 'schema_source' => $apiPrefix . '/content/schema/tag'],
            ['name' => 'content.page', 'path' => '/content/page', 'title' => '页面管理', 'icon' => 'mdi:file', 'order' => 4, 'schema_source' => $apiPrefix . '/content/schema/page'],
            ['name' => 'content.banner', 'path' => '/content/banner', 'title' => '轮播图', 'icon' => 'mdi:image-multiple', 'order' => 5, 'schema_source' => $apiPrefix . '/content/schema/banner'],
            ['name' => 'content.link', 'path' => '/content/link', 'title' => '友情链接', 'icon' => 'mdi:link', 'order' => 6, 'schema_source' => $apiPrefix . '/content/schema/link'],
            ['name' => 'content.ad', 'path' => '/content/ad', 'title' => '广告管理', 'icon' => 'mdi:advertisements', 'order' => 7, 'schema_source' => $apiPrefix . '/content/schema/ad'],
            ['name' => 'content.nav', 'path' => '/content/nav', 'title' => '导航管理', 'icon' => 'mdi:navigation', 'order' => 8, 'schema_source' => $apiPrefix . '/content/schema/nav'],
        ];

        foreach ($menus as $menu) {
            Menu::firstOrCreate(
                ['name' => $menu['name'], 'guard_name' => $guard],
                array_merge($menu, [
                    'guard_name' => $guard,
                    'parent_id' => $contentMenu->id,
                    'component' => null,
                    'permissions' => null,
                    'keep_alive' => true,
                    'use_json_renderer' => true,
                ])
            );
        }
    }
}
