# Content 模块 - Claude 开发指令

## 工作流偏好

```bash
cat Modules/Content/module.json
cat Modules/Content/AGENTS.md
cat Modules/Content/app/Models/Article.php
```

## 特定约束

### 1. 文章状态验证

```php
// ✅ 正确：只显示已发布的文章
Article::where('status', 'published')
    ->where('published_at', '<=', now())
    ->get();

// ❌ 错误：显示所有文章（包括草稿）
Article::all();
```

### 2. 浏览量防刷

```php
// ✅ 正确：使用缓存防止重复统计
$key = "article_view_{$id}_" . request()->ip();
if (!Cache::has($key)) {
    $article->increment('views');
    Cache::put($key, true, 3600);
}
```

### 3. XSS 防护

```php
// ✅ 正确：过滤用户输入
$content = clean($request->input('content'));

// 在视图中
{!! $article->content !!} // 仅对可信内容使用
{{ $article->title }} // 默认转义
```

## 常用命令

```bash
php artisan content:install
php artisan migrate --path=Modules/Content/database/migrations

# 调试
php artisan tinker
>>> $article = \Modules\Content\Models\Article::first();
>>> $article->category;
>>> $article->tags;
```

## 故障排查

1. **文章不显示** - 检查状态和发布时间
2. **浏览量异常** - 检查缓存配置
3. **标签不同步** - 检查多对多关联
