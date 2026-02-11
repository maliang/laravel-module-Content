<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $table = 'cms_tags';

    protected $fillable = [
        'name',
        'slug',
        'color',
        'sort',
    ];

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'cms_article_tag', 'tag_id', 'article_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort');
    }
}
