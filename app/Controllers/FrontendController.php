<?php

namespace Modules\Content\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Content\Models\Article;
use Modules\Content\Models\ArticleFavorite;
use Modules\Content\Models\ArticleLike;
use Modules\Content\Models\ArticleView;
use Modules\Content\Models\Banner;
use Modules\Content\Models\Category;
use Modules\Content\Models\Link;
use Modules\Content\Models\Nav;
use Modules\Content\Models\Page;
use Modules\Content\Models\Tag;
use Modules\Content\Models\Ad;
use Modules\Content\Models\AdPosition;

/**
 * 前端公开 API 控制器
 */
class FrontendController extends Controller
{
    /**
     * 获取文章列表
     */
    public function articles(Request $request): JsonResponse
    {
        $query = Article::published()->with(['category', 'tags']);

        // 分类筛选
        if ($request->has('category')) {
            $category = Category::where('slug', $request->input('category'))->first();
            if ($category) {
                $query->where('category_id', $category->id);
            }
        }

        // 标签筛选
        if ($request->has('tag')) {
            $tag = Tag::where('slug', $request->input('tag'))->first();
            if ($tag) {
                $query->withTag($tag->id);
            }
        }

        // 推荐文章
        if ($request->boolean('recommend')) {
            $query->recommend();
        }

        // 置顶文章
        if ($request->boolean('top')) {
            $query->top();
        }

        // 搜索
        if ($request->has('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('excerpt', 'like', "%{$keyword}%");
            });
        }

        // 排序
        $sortField = $request->input('sort', 'published_at');
        $sortOrder = $request->input('order', 'desc');

        if ($sortField === 'hot') {
            $query->orderByDesc('view_count');
        } else {
            $query->orderBy($sortField, $sortOrder);
        }

        $perPage = $request->input('per_page', config('content.article.per_page', 15));
        $articles = $query->paginate($perPage);

        return response()->json($articles);
    }

    /**
     * 获取文章详情
     */
    public function article(string $slug, Request $request): JsonResponse
    {
        $article = Article::published()
            ->where('slug', $slug)
            ->with(['category', 'tags', 'author'])
            ->firstOrFail();

        // 记录浏览
        $this->recordView($article, $request);

        // 增加浏览量
        $article->incrementViewCount();

        // 获取上一篇/下一篇
        $article->prev = $article->getPrevArticle();
        $article->next = $article->getNextArticle();

        // 获取相关文章
        $article->related = $article->getRelatedArticles(5);

        // 检查当前用户是否点赞/收藏
        if (auth()->check()) {
            $article->is_liked = $article->isLikedBy(auth()->user());
            $article->is_favorited = $article->isFavoritedBy(auth()->user());
        }

        return response()->json(['data' => $article]);
    }

    /**
     * 点赞文章
     */
    public function likeArticle(Article $article): JsonResponse
    {
        $user = auth()->user();

        $exists = ArticleLike::where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Already liked'], 422);
        }

        ArticleLike::create([
            'article_id' => $article->id,
            'user_id' => $user->id,
            'user_type' => get_class($user),
        ]);

        $article->increment('like_count');

        return response()->json(['message' => 'success', 'like_count' => $article->fresh()->like_count]);
    }

    /**
     * 取消点赞
     */
    public function unlikeArticle(Article $article): JsonResponse
    {
        $user = auth()->user();

        $deleted = ArticleLike::where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->delete();

        if ($deleted) {
            $article->decrement('like_count');
        }

        return response()->json(['message' => 'success', 'like_count' => $article->fresh()->like_count]);
    }

    /**
     * 收藏文章
     */
    public function favoriteArticle(Article $article): JsonResponse
    {
        $user = auth()->user();

        $exists = ArticleFavorite::where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Already favorited'], 422);
        }

        ArticleFavorite::create([
            'article_id' => $article->id,
            'user_id' => $user->id,
            'user_type' => get_class($user),
        ]);

        return response()->json(['message' => 'success']);
    }

    /**
     * 取消收藏
     */
    public function unfavoriteArticle(Article $article): JsonResponse
    {
        $user = auth()->user();

        ArticleFavorite::where('article_id', $article->id)
            ->where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->delete();

        return response()->json(['message' => 'success']);
    }

    /**
     * 获取用户收藏列表
     */
    public function myFavorites(Request $request): JsonResponse
    {
        $user = auth()->user();

        $favorites = ArticleFavorite::where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->with(['article' => function ($query) {
                $query->with(['category', 'tags']);
            }])
            ->latest()
            ->paginate($request->input('per_page', 15));

        return response()->json($favorites);
    }

    /**
     * 获取分类列表
     */
    public function categories(Request $request): JsonResponse
    {
        $query = Category::active();

        if ($request->boolean('tree')) {
            $categories = $query->root()->ordered()->with('children')->get();
        } else {
            $categories = $query->ordered()->get();
        }

        return response()->json(['data' => $categories]);
    }

    /**
     * 获取分类详情及文章
     */
    public function category(string $slug, Request $request): JsonResponse
    {
        $category = Category::active()->where('slug', $slug)->firstOrFail();

        $articles = Article::published()
            ->where('category_id', $category->id)
            ->with(['tags'])
            ->orderByDesc('published_at')
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'category' => $category,
            'articles' => $articles,
        ]);
    }

    /**
     * 获取标签列表
     */
    public function tags(): JsonResponse
    {
        $tags = Tag::withCount(['articles' => function ($query) {
            $query->published();
        }])->ordered()->get();

        return response()->json(['data' => $tags]);
    }

    /**
     * 获取标签详情及文章
     */
    public function tag(string $slug, Request $request): JsonResponse
    {
        $tag = Tag::where('slug', $slug)->firstOrFail();

        $articles = Article::published()
            ->withTag($tag->id)
            ->with(['category', 'tags'])
            ->orderByDesc('published_at')
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'tag' => $tag,
            'articles' => $articles,
        ]);
    }

    /**
     * 获取页面详情
     */
    public function page(string $slug): JsonResponse
    {
        $page = Page::published()->where('slug', $slug)->firstOrFail();
        return response()->json(['data' => $page]);
    }

    /**
     * 获取轮播图
     */
    public function banners(Request $request): JsonResponse
    {
        $position = $request->input('position', 'home');

        $banners = Banner::active()
            ->position($position)
            ->ordered()
            ->get();

        return response()->json(['data' => $banners]);
    }

    /**
     * 获取友情链接
     */
    public function links(Request $request): JsonResponse
    {
        $group = $request->input('group', 'default');

        $links = Link::active()
            ->group($group)
            ->ordered()
            ->get();

        return response()->json(['data' => $links]);
    }

    /**
     * 获取导航
     */
    public function nav(string $slug): JsonResponse
    {
        $nav = Nav::active()
            ->where('slug', $slug)
            ->with(['rootItems' => function ($query) {
                $query->active()->ordered()->with(['children' => function ($q) {
                    $q->active()->ordered();
                }]);
            }])
            ->firstOrFail();

        return response()->json(['data' => $nav]);
    }

    /**
     * 获取广告
     */
    public function ads(string $position): JsonResponse
    {
        $adPosition = AdPosition::active()->where('slug', $position)->first();

        if (!$adPosition) {
            return response()->json(['data' => []]);
        }

        $ads = Ad::where('position_id', $adPosition->id)
            ->active()
            ->ordered()
            ->get();

        // 记录展示次数
        foreach ($ads as $ad) {
            $ad->incrementViewCount();
        }

        return response()->json(['data' => $ads]);
    }

    /**
     * 广告点击统计
     */
    public function adClick(Ad $ad): JsonResponse
    {
        $ad->incrementClickCount();
        return response()->json(['url' => $ad->url]);
    }

    /**
     * 搜索
     */
    public function search(Request $request): JsonResponse
    {
        $keyword = $request->input('keyword', '');

        if (empty($keyword)) {
            return response()->json(['data' => []]);
        }

        $articles = Article::published()
            ->where(function ($query) use ($keyword) {
                $query->where('title', 'like', "%{$keyword}%")
                    ->orWhere('excerpt', 'like', "%{$keyword}%")
                    ->orWhere('content', 'like', "%{$keyword}%");
            })
            ->with(['category', 'tags'])
            ->orderByDesc('published_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($articles);
    }

    /**
     * 归档
     */
    public function archives(): JsonResponse
    {
        $archives = Article::published()
            ->selectRaw('YEAR(published_at) as year, MONTH(published_at) as month, COUNT(*) as count')
            ->groupBy('year', 'month')
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return response()->json(['data' => $archives]);
    }

    /**
     * 按月份获取文章
     */
    public function archiveArticles(int $year, int $month, Request $request): JsonResponse
    {
        $articles = Article::published()
            ->whereYear('published_at', $year)
            ->whereMonth('published_at', $month)
            ->with(['category', 'tags'])
            ->orderByDesc('published_at')
            ->paginate($request->input('per_page', 15));

        return response()->json($articles);
    }

    /**
     * 记录浏览
     */
    protected function recordView(Article $article, Request $request): void
    {
        ArticleView::create([
            'article_id' => $article->id,
            'user_id' => auth()->id(),
            'user_type' => auth()->check() ? get_class(auth()->user()) : null,
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'referer' => $request->header('referer'),
        ]);
    }
}
