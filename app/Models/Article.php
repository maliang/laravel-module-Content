<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Article extends Model
{
    use SoftDeletes;

    protected $table = 'cms_articles';

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'content',
        'cover',
        'category_id',
        'author_id',
        'author_type',
        'status',
        'is_top',
        'is_recommend',
        'allow_comment',
        'view_count',
        'comment_count',
        'like_count',
        'favorite_count',
        'published_at',
        'meta',
    ];

    protected $casts = [
        'is_top' => 'boolean',
        'is_recommend' => 'boolean',
        'allow_comment' => 'boolean',
        'published_at' => 'datetime',
        'meta' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'cms_article_tag', 'article_id', 'tag_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ArticleLike::class, 'article_id');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(ArticleFavorite::class, 'article_id');
    }

    public function views(): HasMany
    {
        return $this->hasMany(ArticleView::class, 'article_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('published_at', '<=', now());
    }

    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    public function scopeTop($query)
    {
        return $query->where('is_top', true);
    }

    public function scopeRecommend($query)
    {
        return $query->where('is_recommend', true);
    }

    public function scopeInCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeWithTag($query, $tagId)
    {
        return $query->whereHas('tags', function ($q) use ($tagId) {
            $q->where('cms_tags.id', $tagId);
        });
    }

    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    public function isLikedBy($user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->likes()
            ->where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->exists();
    }

    public function isFavoritedBy($user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->favorites()
            ->where('user_id', $user->id)
            ->where('user_type', get_class($user))
            ->exists();
    }

    public function getRelatedArticles(int $limit = 5)
    {
        return static::published()
            ->where('id', '!=', $this->id)
            ->where(function ($query) {
                $query->where('category_id', $this->category_id)
                    ->orWhereHas('tags', function ($q) {
                        $q->whereIn('cms_tags.id', $this->tags->pluck('id'));
                    });
            })
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();
    }

    public function getPrevArticle()
    {
        return static::published()
            ->where('published_at', '<', $this->published_at)
            ->orderByDesc('published_at')
            ->first();
    }

    public function getNextArticle()
    {
        return static::published()
            ->where('published_at', '>', $this->published_at)
            ->orderBy('published_at')
            ->first();
    }
}
