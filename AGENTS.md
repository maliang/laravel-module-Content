# Content 模块 - AI 代理开发指南

## 模块概述

**模块名称**: Content  
**模块类型**: Business（业务模块）  
**优先级**: 0  
**描述**: 内容管理系统，提供文章、页面、分类、标签管理

## 数据模型

### Article（文章）
**表名**: `content_articles`
- `title`: 标题
- `content`: 内容
- `category_id`: 分类 ID
- `author_id`: 作者 ID
- `views`: 浏览量
- `status`: 状态（draft/published/archived）

### Category（分类）
**表名**: `content_categories`
- `parent_id`: 父分类 ID
- `name`: 分类名称
- `slug`: URL 别名
- `sort`: 排序

### Tag（标签）
**表名**: `content_tags`
- `name`: 标签名称
- `slug`: URL 别名
- `count`: 使用次数

### Page（页面）
**表名**: `content_pages`
- `title`: 页面标题
- `content`: 页面内容
- `slug`: URL 别名
- `template`: 模板名称

### Ad（广告）
**表名**: `content_ads`
- `position_id`: 广告位 ID
- `title`: 广告标题
- `image`: 广告图片
- `link`: 链接地址
- `start_time`: 开始时间
- `end_time`: 结束时间

## 开发规范

### 1. 文章状态管理

```php
// 发布文章
public function publish(): bool
{
    return $this->update([
        'status' => 'published',
        'published_at' => now(),
    ]);
}

// 归档文章
public function archive(): bool
{
    return $this->update(['status' => 'archived']);
}
```

### 2. 浏览量统计

```php
// 增加浏览量（防止重复统计）
public function incrementViews(): void
{
    $key = "article_view_{$this->id}_" . request()->ip();
    
    if (!Cache::has($key)) {
        $this->increment('views');
        Cache::put($key, true, now()->addHours(1));
    }
}
```

### 3. 标签关联

```php
// 同步标签
public function syncTags(array $tagNames): void
{
    $tagIds = [];
    
    foreach ($tagNames as $name) {
        $tag = Tag::firstOrCreate(['name' => $name]);
        $tagIds[] = $tag->id;
    }
    
    $this->tags()->sync($tagIds);
}
```

## 依赖关系

- **Member 模块**：作者管理
- **Storage 模块**：文件存储
