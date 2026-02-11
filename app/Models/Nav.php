<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nav extends Model
{
    protected $table = 'cms_navs';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function items(): HasMany
    {
        return $this->hasMany(NavItem::class, 'nav_id');
    }

    public function rootItems(): HasMany
    {
        return $this->hasMany(NavItem::class, 'nav_id')
            ->whereNull('parent_id')
            ->orderBy('sort');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
