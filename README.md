# Content 内容管理模块

## 模块简介

Content 模块提供完整的内容管理系统（CMS），支持文章、页面、分类、标签、广告和导航管理。

### 核心功能

- **文章管理**：文章发布、分类、标签
- **页面管理**：单页面内容
- **分类标签**：多级分类、标签系统
- **广告管理**：广告位、广告投放
- **导航管理**：导航菜单配置
- **会员投稿**：支持会员发布文章

## 安装

```bash
php artisan module:enable Content
php artisan content:install
```

## 核心模型

### Article（文章）
- 标题、内容、摘要
- 分类、标签
- 浏览量、点赞、收藏

### Category（分类）
- 多级分类
- 排序

### Tag（标签）
- 标签名称
- 使用次数

### Page（页面）
- 单页面内容
- 自定义模板

### Ad（广告）
- 广告内容
- 广告位
- 投放时间

## 使用示例

```php
use Modules\Content\Models\Article;
use Modules\Content\Models\Category;

// 创建分类
$category = Category::create([
    'name' => '技术文章',
    'slug' => 'tech',
    'sort' => 1,
]);

// 创建文章
$article = Article::create([
    'title' => 'Laravel 最佳实践',
    'content' => '...',
    'category_id' => $category->id,
    'author_id' => 1,
    'status' => 'published',
]);
```

## 依赖关系

- **Member 模块**：作者管理、会员投稿
- **Storage 模块**：图片、附件存储
