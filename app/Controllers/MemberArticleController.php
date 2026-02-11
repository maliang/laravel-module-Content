<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Content\Models\Article;
use Modules\Content\Models\ArticleFavorite;
use Modules\Content\Models\Category;
use Modules\Content\Models\Tag;

/**
 * 会员文章控制器
 * 用于会员中心发布和管理自己的文章
 */
class MemberArticleController extends Controller
{
    /**
     * 获取会员的文章列表
     */
    public function index(Request $request): JsonResponse
    {
        $member = auth()->user();

        $query = Article::where('author_id', $member->id)
            ->where('author_type', get_class($member))
            ->with(['category', 'tags']);

        // 状态筛选
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // 排序
        $sortField = $request->input('sort_field', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        $articles = $query->paginate($request->input('per_page', 15));

        return response()->json($articles);
    }

    /**
     * 发布新文章
     */
    public function store(Request $request): JsonResponse
    {
        $member = auth()->user();

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'nullable|string|max:255|unique:cms_articles,slug',
            'excerpt' => 'nullable|string|max:500',
            'content' => 'required|string',
            'cover' => 'nullable|string',
            'category_id' => 'nullable|exists:cms_categories,id',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:cms_tags,id',
            'meta' => 'nullable|array',
        ]);

        // 自动生成 slug
        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);
        }

        // 设置作者
        $validated['author_id'] = $member->id;
        $validated['author_type'] = get_class($member);

        // 根据配置决定初始状态
        $validated['status'] = config('content.article.moderation', false) ? 'pending' : 'draft';

        $tags = $validated['tags'] ?? [];
        unset($validated['tags']);

        // 自动生成摘要
        if (empty($validated['excerpt']) && !empty($validated['content'])) {
            $validated['excerpt'] = Str::limit(strip_tags($validated['content']), config('content.article.excerpt_length', 200));
        }

        $article = Article::create($validated);

        if (!empty($tags)) {
            $article->tags()->sync($tags);
        }

        $article->load(['category', 'tags']);

        return response()->json(['data' => $article], 201);
    }

    /**
     * 获取文章详情
     */
    public function show(Article $article): JsonResponse
    {
        $member = auth()->user();

        // 只能查看自己的文章
        if ($article->author_id !== $member->id || $article->author_type !== get_class($member)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $article->load(['category', 'tags']);

        return response()->json(['data' => $article]);
    }

    /**
     * 更新文章
     */
    public function update(Request $request, Article $article): JsonResponse
    {
        $member = auth()->user();

        // 只能编辑自己的文章
        if ($article->author_id !== $member->id || $article->author_type !== get_class($member)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // 已发布的文章不能编辑（或编辑后需要重新审核）
        if ($article->status === 'published' && config('content.article.moderation', false)) {
            return response()->json(['message' => '已发布的文章不能编辑'], 422);
        }

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:cms_articles,slug,' . $article->id,
            'excerpt' => 'nullable|string|max:500',
            'content' => 'sometimes|string',
            'cover' => 'nullable|string',
            'category_id' => 'nullable|exists:cms_categories,id',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:cms_tags,id',
            'meta' => 'nullable|array',
        ]);

        $tags = $validated['tags'] ?? null;
        unset($validated['tags']);

        // 如果启用审核，编辑后状态变为待审核
        if (config('content.article.moderation', false) && $article->status === 'published') {
            $validated['status'] = 'pending';
        }

        $article->update($validated);

        if ($tags !== null) {
            $article->tags()->sync($tags);
        }

        $article->load(['category', 'tags']);

        return response()->json(['data' => $article]);
    }

    /**
     * 删除文章
     */
    public function destroy(Article $article): JsonResponse
    {
        $member = auth()->user();

        // 只能删除自己的文章
        if ($article->author_id !== $member->id || $article->author_type !== get_class($member)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $article->delete();

        return response()->json(null, 204);
    }

    /**
     * 提交审核
     */
    public function submit(Article $article): JsonResponse
    {
        $member = auth()->user();

        if ($article->author_id !== $member->id || $article->author_type !== get_class($member)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($article->status !== 'draft') {
            return response()->json(['message' => '只有草稿状态的文章可以提交审核'], 422);
        }

        $article->update(['status' => 'pending']);

        return response()->json(['data' => $article]);
    }

    /**
     * 发布文章（无需审核时）
     */
    public function publish(Article $article): JsonResponse
    {
        $member = auth()->user();

        if ($article->author_id !== $member->id || $article->author_type !== get_class($member)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        // 如果启用审核，会员不能直接发布
        if (config('content.article.moderation', false)) {
            return response()->json(['message' => '文章需要审核后才能发布'], 422);
        }

        if (!in_array($article->status, ['draft', 'archived'])) {
            return response()->json(['message' => '当前状态不能发布'], 422);
        }

        $article->update([
            'status' => 'published',
            'published_at' => $article->published_at ?? now(),
        ]);

        return response()->json(['data' => $article]);
    }

    /**
     * 撤回文章（取消发布）
     */
    public function unpublish(Article $article): JsonResponse
    {
        $member = auth()->user();

        if ($article->author_id !== $member->id || $article->author_type !== get_class($member)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        if ($article->status !== 'published') {
            return response()->json(['message' => '只有已发布的文章可以撤回'], 422);
        }

        $article->update(['status' => 'draft']);

        return response()->json(['data' => $article]);
    }

    /**
     * 获取会员的收藏列表
     */
    public function favorites(Request $request): JsonResponse
    {
        $member = auth()->user();

        $favorites = ArticleFavorite::where('user_id', $member->id)
            ->where('user_type', get_class($member))
            ->with(['article' => function ($query) {
                $query->published()->with(['category', 'tags', 'author']);
            }])
            ->latest()
            ->paginate($request->input('per_page', 15));

        return response()->json($favorites);
    }

    /**
     * 获取可用分类
     */
    public function categories(): JsonResponse
    {
        $categories = Category::active()->ordered()->get();
        return response()->json(['data' => $categories]);
    }

    /**
     * 获取可用标签
     */
    public function tags(): JsonResponse
    {
        $tags = Tag::ordered()->get();
        return response()->json(['data' => $tags]);
    }

    /**
     * 获取文章统计
     */
    public function statistics(): JsonResponse
    {
        $member = auth()->user();
        $memberType = get_class($member);

        $stats = [
            'total' => Article::where('author_id', $member->id)->where('author_type', $memberType)->count(),
            'draft' => Article::where('author_id', $member->id)->where('author_type', $memberType)->where('status', 'draft')->count(),
            'pending' => Article::where('author_id', $member->id)->where('author_type', $memberType)->where('status', 'pending')->count(),
            'published' => Article::where('author_id', $member->id)->where('author_type', $memberType)->where('status', 'published')->count(),
            'total_views' => Article::where('author_id', $member->id)->where('author_type', $memberType)->sum('view_count'),
            'total_likes' => Article::where('author_id', $member->id)->where('author_type', $memberType)->sum('like_count'),
            'total_favorites' => ArticleFavorite::where('user_id', $member->id)->where('user_type', $memberType)->count(),
        ];

        return response()->json(['data' => $stats]);
    }
}
