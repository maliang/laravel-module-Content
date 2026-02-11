<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $table = 'cms_banners';

    protected $fillable = [
        'title',
        'image',
        'url',
        'target',
        'position',
        'description',
        'sort',
        'is_active',
        'start_at',
        'end_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_at')->orWhere('start_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_at')->orWhere('end_at', '>=', now());
            });
    }

    public function scopePosition($query, string $position)
    {
        return $query->where('position', $position);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort');
    }
}
