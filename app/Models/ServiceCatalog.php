<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceCatalog extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'name',
        'description',
        'icon',
        'authority',
        'default_unit_id',
        'preferred_pic_id',
        'default_team_size',
        'sla_resolution_hours',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'default_unit_id' => 'integer',
            'preferred_pic_id' => 'integer',
            'default_team_size' => 'integer',
            'sla_resolution_hours' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function defaultUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'default_unit_id');
    }

    public function preferredPic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'preferred_pic_id');
    }

    /**
     * @param  Builder<ServiceCatalog>  $query
     * @return Builder<ServiceCatalog>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<ServiceCatalog>  $query
     * @return Builder<ServiceCatalog>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('category')->orderBy('name');
    }
}
