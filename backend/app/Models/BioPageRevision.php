<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class BioPageRevision extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['document' => 'array', 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Published revisions are immutable.'));
    }
}
