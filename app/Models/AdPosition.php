<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdPosition extends Model
{
    protected $table = 'cms_ad_positions';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'width',
        'height',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function ads(): HasMany
    {
        return $this->hasMany(Ad::class, 'position_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
