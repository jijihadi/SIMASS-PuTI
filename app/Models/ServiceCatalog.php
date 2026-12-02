<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceCatalog extends Model
{
    use HasFactory;

    protected $fillable = [
        'category',
        'name',
        'description',
        'icon',
        'authority',
        'sla_resolution_hours',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sla_resolution_hours' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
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
