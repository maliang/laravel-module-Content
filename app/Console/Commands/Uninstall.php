<?php

namespace Modules\Content\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Lartrix\Models\Menu;
use Lartrix\Models\Permission;

class Uninstall extends Command
{
    protected $signature = 'content:uninstall {--force : 强制执行}';
    protected $description = '卸载 Content 模块';

    protected array $tables = [
        'cms_attachments',
        'cms_pages',
        'cms_article_tag',
        'cms_articles',
        'cms_tags',
        'cms_categories',
    ];

    protected array $permissionNames = [
        'content.article',
        'content.article.list',
        'content.article.create',
        'content.article.update',
        'content.article.delete',
        'content.article.publish',
        'content.article.audit',
        'content.category',
        'content.category.list',
        'content.category.create',
        'content.category.update',
        'content.category.delete',
        'content.tag',
        'content.tag.list',
        'content.tag.create',
        'content.tag.update',
        'content.tag.delete',
        'content.page',
        'content.page.list',
        'content.page.create',
        'content.page.update',
        'content.page.delete',
        'content.banner',
        'content.banner.list',
        'content.banner.create',
        'content.banner.update',
        'content.banner.delete',
        'content.link',
        'content.link.list',
        'content.link.create',
        'content.link.update',
        'content.link.delete',
        'content.ad',
        'content.ad.list',
        'content.ad.create',
        'content.ad.update',
        'content.ad.delete',
        'content.nav',
        'content.nav.list',
        'content.nav.create',
        'content.nav.update',
        'content.nav.delete',
    ];

    protected array $menuNames = [
        'content.nav',
        'content.ad',
        'content.link',
        'content.banner',
        'content.page',
        'content.tag',
        'content.category',
        'content.article',
        'content',
    ];

    public function handle(): int
    {
        $this->warn('Uninstalling Content module...');
        $this->line('');

        if (!$this->option('force') && !$this->confirm('This will delete all content data, permissions and menus. Continue?')) {
            return self::SUCCESS;
        }

        // 1. 删除数据库表
        $this->info('Step 1: Dropping tables...');
        Schema::disableForeignKeyConstraints();
        foreach ($this->tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::drop($table);
                $this->line("  Dropped: {$table}");
            }
        }
        Schema::enableForeignKeyConstraints();

        // 2. 删除权限
        $this->info('Step 2: Removing permissions...');
        $this->removePermissions();

        // 3. 删除菜单
        $this->info('Step 3: Removing menus...');
        $this->removeMenus();

        $this->line('');
        $this->info('Content module uninstalled successfully!');
        return self::SUCCESS;
    }

    protected function removePermissions(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $count = Permission::where('guard_name', $guard)
            ->whereIn('name', $this->permissionNames)
            ->delete();
        $this->line("  Removed {$count} permissions.");
    }

    protected function removeMenus(): void
    {
        $guard = config('lartrix.guard', 'admin');
        $count = Menu::where('guard_name', $guard)
            ->whereIn('name', $this->menuNames)
            ->delete();
        $this->line("  Removed {$count} menus.");
    }
}
