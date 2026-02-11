<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class NavItem extends Model
{
    protected $table = 'cms_nav_items';

    protected $fillable = [
        'nav_id',
        'parent_id',
        'title',
        'url',
        'target',
        'icon',
        'type',
        'linkable_id',
        'linkable_type',
        'sort',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function nav(): BelongsTo
    {
        return $this->belongsTo(Nav::class, 'nav_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(NavItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(NavItem::class, 'parent_id')->orderBy('sort');
    }

    public function linkable(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort');
    }

    public function getResolvedUrlAttribute(): ?string
    {
        if ($this->type === 'custom') {
            return $this->url;
        }

        if ($this->linkable) {
            if ($this->linkable instanceof Article) {
                return '/articles/' . $this->linkable->slug;
            }
            if ($this->linkable instanceof Page) {
                return '/pages/' . $this->linkable->slug;
            }
            if ($this->linkable instanceof Category) {
                return '/categories/' . $this->linkable->slug;
            }
        }

        return $this->url;
    }
}
