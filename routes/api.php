<?php

use Illuminate\Support\Facades\Route;
use Modules\Content\Controllers\AdController;
use Modules\Content\Controllers\ArticleController;
use Modules\Content\Controllers\AttachmentController;
use Modules\Content\Controllers\BannerController;
use Modules\Content\Controllers\CategoryController;
use Modules\Content\Controllers\FrontendController;
use Modules\Content\Controllers\LinkController;
use Modules\Content\Controllers\MemberArticleController;
use Modules\Content\Controllers\NavController;
use Modules\Content\Controllers\PageController;
use Modules\Content\Controllers\TagController;
use Modules\Content\Controllers\Admin\ArticleController as AdminArticleController;
use Modules\Content\Controllers\Admin\CategoryController as AdminCategoryController;
use Modules\Content\Controllers\Admin\TagController as AdminTagController;
use Modules\Content\Controllers\Admin\BannerController as AdminBannerController;
use Modules\Content\Controllers\Admin\LinkController as AdminLinkController;
use Modules\Content\Controllers\Admin\AdController as AdminAdController;
use Modules\Content\Controllers\Admin\NavController as AdminNavController;

/*
|--------------------------------------------------------------------------
| 后台管理 API（使用 Lartrix Schema 组件）
|--------------------------------------------------------------------------
*/
Route::prefix('api/admin/content')->middleware(['auth:admin', \Lartrix\Middleware\Authenticate::class])->group(function () {
    Route::resource('articles', AdminArticleController::class)->parameters(['articles' => 'id'])->except(['create', 'edit']);
    Route::resource('categories', AdminCategoryController::class)->parameters(['categories' => 'id'])->except(['create', 'edit']);
    Route::resource('tags', AdminTagController::class)->parameters(['tags' => 'id'])->except(['create', 'edit']);
    Route::resource('banners', AdminBannerController::class)->parameters(['banners' => 'id'])->except(['create', 'edit']);
    Route::resource('links', AdminLinkController::class)->parameters(['links' => 'id'])->except(['create', 'edit']);
    Route::resource('ads', AdminAdController::class)->parameters(['ads' => 'id'])->except(['create', 'edit']);
    Route::resource('navs', AdminNavController::class)->parameters(['navs' => 'id'])->except(['create', 'edit']);
});

/*
|--------------------------------------------------------------------------
| 后台管理 API（旧版）
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->middleware(['auth:sanctum'])->group(function () {
    // 分类
    Route::apiResource('categories', CategoryController::class);

    // 标签
    Route::apiResource('tags', TagController::class);

    // 文章
    Route::post('articles/{article}/publish', [ArticleController::class, 'publish']);
    Route::post('articles/{article}/unpublish', [ArticleController::class, 'unpublish']);
    Route::post('articles/{article}/approve', [ArticleController::class, 'approve']);
    Route::post('articles/{article}/reject', [ArticleController::class, 'reject']);
    Route::apiResource('articles', ArticleController::class);

    // 页面
    Route::post('pages/{page}/publish', [PageController::class, 'publish']);
    Route::post('pages/{page}/unpublish', [PageController::class, 'unpublish']);
    Route::apiResource('pages', PageController::class);

    // 附件
    Route::apiResource('attachments', AttachmentController::class)->only(['index', 'store', 'destroy']);

    // 轮播图
    Route::apiResource('banners', BannerController::class);

    // 友情链接
    Route::apiResource('links', LinkController::class);

    // 广告位
    Route::get('ad-positions', [AdController::class, 'positionIndex']);
    Route::post('ad-positions', [AdController::class, 'positionStore']);
    Route::get('ad-positions/{position}', [AdController::class, 'positionShow']);
    Route::put('ad-positions/{position}', [AdController::class, 'positionUpdate']);
    Route::delete('ad-positions/{position}', [AdController::class, 'positionDestroy']);

    // 广告
    Route::apiResource('ads', AdController::class);

    // 导航
    Route::apiResource('navs', NavController::class);
    Route::get('navs/{nav}/items', [NavController::class, 'itemIndex']);
    Route::post('navs/{nav}/items', [NavController::class, 'itemStore']);
    Route::post('navs/{nav}/items/sort', [NavController::class, 'itemSort']);
    Route::get('nav-items/{item}', [NavController::class, 'itemShow']);
    Route::put('nav-items/{item}', [NavController::class, 'itemUpdate']);
    Route::delete('nav-items/{item}', [NavController::class, 'itemDestroy']);
});

/*
|--------------------------------------------------------------------------
| 会员中心 API（需要 Member 模块支持）
|--------------------------------------------------------------------------
*/
Route::prefix('member')->middleware(['auth:member'])->group(function () {
    // 文章统计
    Route::get('statistics', [MemberArticleController::class, 'statistics']);

    // 可用分类和标签
    Route::get('categories', [MemberArticleController::class, 'categories']);
    Route::get('tags', [MemberArticleController::class, 'tags']);

    // 我的收藏
    Route::get('favorites', [MemberArticleController::class, 'favorites']);

    // 我的文章
    Route::post('articles/{article}/submit', [MemberArticleController::class, 'submit']);
    Route::post('articles/{article}/publish', [MemberArticleController::class, 'publish']);
    Route::post('articles/{article}/unpublish', [MemberArticleController::class, 'unpublish']);
    Route::apiResource('articles', MemberArticleController::class);
});

/*
|--------------------------------------------------------------------------
| 前端公开 API
|--------------------------------------------------------------------------
*/
Route::prefix('front')->group(function () {
    // 文章
    Route::get('articles', [FrontendController::class, 'articles']);
    Route::get('articles/{slug}', [FrontendController::class, 'article']);
    Route::get('search', [FrontendController::class, 'search']);

    // 分类
    Route::get('categories', [FrontendController::class, 'categories']);
    Route::get('categories/{slug}', [FrontendController::class, 'category']);

    // 标签
    Route::get('tags', [FrontendController::class, 'tags']);
    Route::get('tags/{slug}', [FrontendController::class, 'tag']);

    // 页面
    Route::get('pages/{slug}', [FrontendController::class, 'page']);

    // 轮播图
    Route::get('banners', [FrontendController::class, 'banners']);

    // 友情链接
    Route::get('links', [FrontendController::class, 'links']);

    // 导航
    Route::get('navs/{slug}', [FrontendController::class, 'nav']);

    // 广告
    Route::get('ads/{position}', [FrontendController::class, 'ads']);
    Route::post('ads/{ad}/click', [FrontendController::class, 'adClick']);

    // 归档
    Route::get('archives', [FrontendController::class, 'archives']);
    Route::get('archives/{year}/{month}', [FrontendController::class, 'archiveArticles']);

    // 需要登录的操作
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::post('articles/{article}/like', [FrontendController::class, 'likeArticle']);
        Route::delete('articles/{article}/like', [FrontendController::class, 'unlikeArticle']);
        Route::post('articles/{article}/favorite', [FrontendController::class, 'favoriteArticle']);
        Route::delete('articles/{article}/favorite', [FrontendController::class, 'unfavoriteArticle']);
        Route::get('my/favorites', [FrontendController::class, 'myFavorites']);
    });
});
