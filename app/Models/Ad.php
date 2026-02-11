<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ad extends Model
{
    protected $table = 'cms_ads';

    protected $fillable = [
        'title',
        'position_id',
        'type',
        'content',
        'url',
        'target',
        'sort',
        'is_active',
        'start_at',
        'end_at',
        'view_count',
        'click_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    public function position(): BelongsTo
    {
        return $this->belongsTo(AdPosition::class, 'position_id');
    }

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

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort');
    }

    public function incrementViewCount(): void
    {
        $this->increment('view_count');
    }

    public function incrementClickCount(): void
    {
        $this->increment('click_count');
    }
}
