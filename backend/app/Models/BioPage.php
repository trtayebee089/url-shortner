<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BioPage extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['draft_document' => 'array', 'draft_version' => 'integer', 'draft_schema_version' => 'integer', 'suspended_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function revision(): BelongsTo
    {
        return $this->belongsTo(BioPageRevision::class, 'published_revision_id');
    }
}
