<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    protected $guarded = ['id'];

    protected $appends = ['tracking_limit_automatic'];

    public function getTrackingLimitAttribute($value): int
    {
        if ($value !== null) {
            return max(0, min(50, (int) $value));
        }

        return match (strtolower($this->attributes['slug'] ?? '')) {
            'free', 'starter' => 1,
            'lite' => 3,
            'pro' => 5,
            'premium' => 20,
            default => ! empty($this->attributes['is_default']) ? 1 : 0,
        };
    }

    public function getTrackingLimitAutomaticAttribute(): bool
    {
        return ($this->attributes['tracking_limit'] ?? null) === null;
    }

    protected function casts(): array
    {
        return ['comparison_features' => 'array', 'features' => 'array', 'monthly_price' => 'integer', 'yearly_price' => 'integer', 'link_limit' => 'integer', 'tracking_limit' => 'integer', 'is_active' => 'boolean', 'is_public' => 'boolean', 'is_default' => 'boolean'];
    }
}
