<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;

class Link extends Model
{
    protected $table = 'cms_links';

    protected $fillable = [
        'name',
        'url',
        'logo',
        'description',
        'group',
        'sort',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort');
    }
}
