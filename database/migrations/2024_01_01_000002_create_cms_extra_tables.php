<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 轮播图/Banner 表
        Schema::create('cms_banners', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('image');
            $table->string('url')->nullable();
            $table->string('target')->default('_self');
            $table->string('position')->default('home');
            $table->text('description')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->timestamps();

            $table->index(['position', 'is_active', 'sort']);
        });

        // 友情链接表
        Schema::create('cms_links', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url');
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->string('group')->default('default');
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['group', 'is_active', 'sort']);
        });

        // 广告位表
        Schema::create('cms_ad_positions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 广告表
        Schema::create('cms_ads', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->unsignedBigInteger('position_id');
            $table->string('type')->default('image');
            $table->text('content');
            $table->string('url')->nullable();
            $table->string('target')->default('_blank');
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('click_count')->default(0);
            $table->timestamps();

            $table->foreign('position_id')->references('id')->on('cms_ad_positions')->onDelete('cascade');
            $table->index(['position_id', 'is_active', 'sort']);
        });

        // 文章点赞表
        Schema::create('cms_article_likes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('user_id');
            $table->string('user_type');
            $table->timestamps();

            $table->foreign('article_id')->references('id')->on('cms_articles')->onDelete('cascade');
            $table->unique(['article_id', 'user_id', 'user_type']);
        });

        // 文章收藏表
        Schema::create('cms_article_favorites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('user_id');
            $table->string('user_type');
            $table->timestamps();

            $table->foreign('article_id')->references('id')->on('cms_articles')->onDelete('cascade');
            $table->unique(['article_id', 'user_id', 'user_type']);
            $table->index(['user_id', 'user_type']);
        });

        // 文章浏览历史表
        Schema::create('cms_article_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('article_id');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_type')->nullable();
            $table->string('ip')->nullable();
            $table->string('user_agent')->nullable();
            $table->string('referer')->nullable();
            $table->timestamps();

            $table->foreign('article_id')->references('id')->on('cms_articles')->onDelete('cascade');
            $table->index(['article_id', 'created_at']);
            $table->index(['user_id', 'user_type']);
        });

        // 导航菜单表
        Schema::create('cms_navs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 导航菜单项表
        Schema::create('cms_nav_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nav_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('title');
            $table->string('url')->nullable();
            $table->string('target')->default('_self');
            $table->string('icon')->nullable();
            $table->string('type')->default('custom');
            $table->unsignedBigInteger('linkable_id')->nullable();
            $table->string('linkable_type')->nullable();
            $table->integer('sort')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('nav_id')->references('id')->on('cms_navs')->onDelete('cascade');
            $table->foreign('parent_id')->references('id')->on('cms_nav_items')->onDelete('cascade');
            $table->index(['nav_id', 'parent_id', 'sort']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_nav_items');
        Schema::dropIfExists('cms_navs');
        Schema::dropIfExists('cms_article_views');
        Schema::dropIfExists('cms_article_favorites');
        Schema::dropIfExists('cms_article_likes');
        Schema::dropIfExists('cms_ads');
        Schema::dropIfExists('cms_ad_positions');
        Schema::dropIfExists('cms_links');
        Schema::dropIfExists('cms_banners');
    }
};
