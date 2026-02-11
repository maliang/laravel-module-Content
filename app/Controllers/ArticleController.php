<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Article;

class ArticleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Article::with(['category', 'tags', 'author']);

        // 状态筛选
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // 分类筛选
        if ($request->has('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        // 标签筛选
        if ($request->has('tag_id')) {
            $query->withTag($request->input('tag_id'));
        }

        // 作者类型筛选（admin/member）
        if ($request->has('author_type')) {
            $query->where('author_type', $request->input('author_type'));
        }

        // 关键词搜索
        if ($request->has('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('excerpt', 'like', "%{$keyword}%");
            });
        }

        // 排序
        $sortField = $request->input('sort_field', 'id');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortField, $sortOrder);

        $perPage = $request->input('per_page', config('content.article.per_page', 15));
        $articles = $query->paginate($perPage);

        return response()->json($articles);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'slug' => 'required|string|max:255|unique:cms_articles,slug',
            'excerpt' => 'nullable|string',
            'content' => 'nullable|string',
            'cover' => 'nullable|string',
            'category_id' => 'nullable|exists:cms_categories,id',
            'status' => 'nullable|string|in:draft,pending,published,archived',
            'is_top' => 'nullable|boolean',
            'is_recommend' => 'nullable|boolean',
            'allow_comment' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'meta' => 'nullable|array',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:cms_tags,id',
        ]);

        $tags = $validated['tags'] ?? [];
        unset($validated['tags']);

        // 设置作者
        if (auth()->check()) {
            $validated['author_id'] = auth()->id();
            $validated['author_type'] = get_class(auth()->user());
        }

        $article = Article::create($validated);

        if (!empty($tags)) {
            $article->tags()->sync($tags);
        }

        $article->load(['category', 'tags']);

        return response()->json(['data' => $article], 201);
    }

    public function show(Article $article): JsonResponse
    {
        $article->load(['category', 'tags']);
        return response()->json(['data' => $article]);
    }

    public function update(Request $request, Article $article): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'slug' => 'sometimes|string|max:255|unique:cms_articles,slug,' . $article->id,
            'excerpt' => 'nullable|string',
            'content' => 'nullable|string',
            'cover' => 'nullable|string',
            'category_id' => 'nullable|exists:cms_categories,id',
            'status' => 'nullable|string|in:draft,pending,published,archived',
            'is_top' => 'nullable|boolean',
            'is_recommend' => 'nullable|boolean',
            'allow_comment' => 'nullable|boolean',
            'published_at' => 'nullable|date',
            'meta' => 'nullable|array',
            'tags' => 'nullable|array',
            'tags.*' => 'exists:cms_tags,id',
        ]);

        $tags = $validated['tags'] ?? null;
        unset($validated['tags']);

        $article->update($validated);

        if ($tags !== null) {
            $article->tags()->sync($tags);
        }

        $article->load(['category', 'tags']);

        return response()->json(['data' => $article]);
    }

    public function destroy(Article $article): JsonResponse
    {
        $article->delete();
        return response()->json(null, 204);
    }

    public function publish(Article $article): JsonResponse
    {
        $article->update([
            'status' => 'published',
            'published_at' => $article->published_at ?? now(),
        ]);

        return response()->json(['data' => $article]);
    }

    public function unpublish(Article $article): JsonResponse
    {
        $article->update(['status' => 'draft']);
        return response()->json(['data' => $article]);
    }

    /**
     * 审核通过（发布会员投稿）
     */
    public function approve(Request $request, Article $article): JsonResponse
    {
        if ($article->status !== 'pending') {
            return response()->json(['message' => '只有待审核的文章可以审核'], 422);
        }

        $article->update([
            'status' => 'published',
            'published_at' => $article->published_at ?? now(),
        ]);

        // TODO: 发送通知给作者

        return response()->json(['data' => $article]);
    }

    /**
     * 审核拒绝
     */
    public function reject(Request $request, Article $article): JsonResponse
    {
        if ($article->status !== 'pending') {
            return response()->json(['message' => '只有待审核的文章可以拒绝'], 422);
        }

        $validated = $request->validate([
            'reason' => 'nullable|string|max:500',
        ]);

        $article->update([
            'status' => 'draft',
            'meta' => array_merge($article->meta ?? [], [
                'reject_reason' => $validated['reason'] ?? '',
                'rejected_at' => now()->toDateTimeString(),
            ]),
        ]);

        // TODO: 发送通知给作者

        return response()->json(['data' => $article]);
    }
}
